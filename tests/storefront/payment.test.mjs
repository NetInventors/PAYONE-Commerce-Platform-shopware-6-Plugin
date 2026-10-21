import assert from 'node:assert/strict';
import { test } from 'node:test';
import { readFile } from 'node:fs/promises';
import { compileFunction } from 'node:vm';
import { Window } from 'happy-dom';

const source = (await readFile(new URL('../../src/Resources/app/storefront/src/pcp-payment.plugin.js', import.meta.url), 'utf8'))
    .replace(/^import [^;]*;\n/gm, '').replace('export default class', 'class');

async function fixture(t, method = 'pcp_card', overrides = {}) {
    const window = new Window({ url: 'https://shop.example/checkout/confirm' });
    t.after(() => window.happyDOM.close());
    const document = window.document;
    document.body.innerHTML = '<form id="confirmOrderForm"><button type="submit">Order</button></form><div data-pcp-payment><div data-pcp-error hidden></div><div id="pcp-card"></div></div>';
    const el = document.querySelector('[data-pcp-payment]');
    el.dataset.pcpPaymentOptions = JSON.stringify({ method, csrf: 'session-token', mode: 'test', tokenUrl: '/pcp/token', amount: 1198, currency: 'EUR', countryCode: 'DE', extra: {}, ...overrides });
    const form = document.querySelector('form');
    let submissions = 0, tokenizations = 0, config;
    form.reportValidity = () => true;
    form.requestSubmit = () => {
        if (form.reportValidity() && form.dispatchEvent(new window.Event('submit', { bubbles: true, cancelable: true }))) submissions++;
    };
    const fetch = overrides.fetch || (async (url, options) => {
        assert.equal(url, '/pcp/token');
        assert.equal(options.credentials, 'same-origin');
        assert.equal(options.headers['X-Pcp-Csrf'], 'session-token');
        return { ok: true, json: async () => ({ token: 'ephemeral-jwt' }) };
    });
    const cardSdk = { create: async (options) => {
        config = options;
        options.submitButton.element.onclick = () => { tokenizations++; };
        return {};
    } };
    const Base = class { constructor(element) { this.el = element; } };
    const Factory = compileFunction(source + '\nreturn PcpPaymentPlugin;', ['Plugin', 'PCPCreditCardTokenizer', 'PCPFingerprintingTokenizer', 'window', 'document', 'fetch', 'AbortController']);
    const Plugin = Factory(Base, cardSdk, {}, window, document, fetch, AbortController);
    const instance = new Plugin(el);
    instance.init();
    // Flush the SDK/JWT startup promises without waiting for real payment providers.
    await new Promise((resolve) => setImmediate(resolve));
    return { window, document, el, form, instance, get config() { return config; }, get submissions() { return submissions; }, get tokenizations() { return tokenizations; },
        submit: () => form.dispatchEvent(new window.Event('submit', { bubbles: true, cancelable: true })) };
}

test('card tokenizer uses a separate button and submits the checkout exactly once', async (t) => {
    const f = await fixture(t);
    assert.equal(f.instance.ready, true);
    assert.notEqual(f.config.submitButton.element, f.instance.button);
    assert.equal(f.submit(), false);
    assert.equal(f.submit(), false);
    assert.equal(f.tokenizations, 1);
    const details = { cardType: 'Visa', cardNumber: '4111111111111111', expiryDate: '1230', cardholderName: 'Do not persist' };
    f.config.tokenizationSuccessCallback(200, 'processing-token', details);
    f.config.tokenizationSuccessCallback(200, 'processing-token', details);
    assert.equal(f.submissions, 1);
    assert.equal(f.submit(), false);
    assert.equal(f.el.querySelector('[name="pcpPayment[paymentProcessingToken]"]').value, 'processing-token');
    assert.equal(f.el.querySelector('[name="pcpPayment[cardScheme]"]').value, 'visa');
    assert.equal(f.el.innerHTML.includes(details.cardNumber), false);
    assert.equal(f.el.innerHTML.includes(details.cardholderName), false);
});

test('invalid legal fields stop tokenization', async (t) => {
    const f = await fixture(t);
    f.form.reportValidity = () => false;
    assert.equal(f.submit(), false);
    assert.equal(f.tokenizations, 0);
    assert.equal(f.submissions, 0);
});

test('changing legal fields while tokenizing cannot submit the order', async (t) => {
    const f = await fixture(t);
    f.submit();
    f.form.reportValidity = () => false;
    f.config.tokenizationSuccessCallback(200, 'processing-token', { cardType: 'Visa' });
    assert.equal(f.submissions, 0);
    assert.equal(f.el.querySelector('[name="pcpPayment[paymentProcessingToken]"]').value, '');
    assert.equal(f.instance.busy, false);
});

test('SDK failure clears transient payment fields and restores the submit button', async (t) => {
    const f = await fixture(t);
    f.instance.hidden('paymentProcessingToken', 'stale-token');
    f.instance.hidden('walletToken', 'stale-wallet');
    f.submit();
    f.config.tokenizationFailureCallback(400, {});
    assert.equal(f.instance.button.disabled, false);
    assert.equal(f.el.querySelector('[data-pcp-error]').hidden, false);
    assert.equal(f.el.querySelector('[name="pcpPayment[walletToken]"]').value, '');
    assert.equal(f.submissions, 0);
});

test('failed token endpoint keeps the payment form unavailable', async (t) => {
    const f = await fixture(t, 'pcp_card', { fetch: async () => ({ ok: false }) });
    assert.equal(f.instance.ready, false);
    assert.equal(f.instance.button.disabled, true);
    assert.equal(f.submit(), false);
    assert.equal(f.submissions, 0);
});

test('an Apple Pay constructor error is handled without leaving checkout busy', async (t) => {
    const f = await fixture(t, 'pcp_debit');
    f.instance.config.method = 'pcp_apple_pay';
    f.window.ApplePaySession = class { constructor() { throw new Error('Unavailable device'); } };
    assert.equal(f.submit(), false);
    assert.equal(f.instance.busy, false);
    assert.equal(f.instance.button.disabled, false);
    assert.equal(f.el.querySelector('[data-pcp-error]').hidden, false);
});

test('ordinary SEPA submissions are protected against repeated submits', async (t) => {
    const f = await fixture(t, 'pcp_debit');
    assert.equal(f.submit(), true);
    assert.equal(f.submit(), false);
});

test('Apple Pay fails when legal fields change before authorization', async (t) => {
    const f = await fixture(t, 'pcp_debit');
    let session;
    f.instance.config.method = 'pcp_apple_pay';
    f.window.ApplePaySession = class {
        static STATUS_FAILURE = 0;
        static STATUS_SUCCESS = 1;
        constructor() { session = this; }
        begin() {}
        completePayment(result) { this.result = result; }
    };
    f.submit();
    f.form.reportValidity = () => false;
    session.onpaymentauthorized({ payment: { token: { paymentData: {}, paymentMethod: { network: 'Visa' } } } });
    assert.equal(session.result, f.window.ApplePaySession.STATUS_FAILURE);
    assert.equal(f.submissions, 0);
    assert.equal(f.instance.busy, false);
    assert.equal(f.el.querySelector('[name="pcpPayment[walletToken]"]'), null);
});

test('Click to Pay receives the server amount and the configured presentation', async (t) => {
    const f = await fixture(t, 'pcp_card', { extra: { enableCTP: true, merchantPresentationName: 'Test shop' }, cardText: { de: { labels: { cardNumber: 'Kartennummer' } } } });
    assert.equal(f.config.CTPConfig.transactionAmount.amount, '1198');
    assert.equal(f.config.CTPConfig.transactionAmount.currencyCode, 'EUR');
    assert.equal(f.config.CTPConfig.schemeConfig.merchantPresentationName, 'Test shop');
    assert.equal(f.config.CTPConfig.uiConfig, undefined);
    assert.equal(f.config.customTextConfig.de.labels.cardNumber, 'Kartennummer');
});

test('Apple Pay replaces the submit button with Apple\'s button once it is ready', async (t) => {
    const f = await fixture(t, 'pcp_debit');
    let begun = 0;
    f.form.insertAdjacentHTML('beforeend', '<apple-pay-button data-pcp-apple-pay-button hidden></apple-pay-button>');
    const appleButton = f.document.querySelector('[data-pcp-apple-pay-button]');
    f.instance.config.method = 'pcp_apple_pay';
    f.window.ApplePaySession = class {
        static canMakePayments() { return true; }
        begin() { begun++; }
    };
    f.instance.ready = false;
    f.instance.button.disabled = true;
    // Clicks before the plugin is ready must not start a session.
    appleButton.click();
    await f.instance.start();
    assert.equal(f.instance.button.hidden, true);
    assert.equal(appleButton.hidden, false);
    appleButton.click();
    assert.equal(begun, 1);
    assert.equal(f.instance.busy, true);
    assert.equal(f.submissions, 0);
});

test('Apple\'s button stays hidden when Apple Pay is unavailable', async (t) => {
    const f = await fixture(t, 'pcp_apple_pay');
    f.form.insertAdjacentHTML('beforeend', '<apple-pay-button data-pcp-apple-pay-button hidden></apple-pay-button>');
    assert.equal(f.document.querySelector('[data-pcp-apple-pay-button]').hidden, true);
    assert.equal(f.instance.button.hidden, false);
    assert.equal(f.el.querySelector('[data-pcp-error]').hidden, false);
});
