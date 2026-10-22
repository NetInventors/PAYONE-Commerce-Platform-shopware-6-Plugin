import Plugin from 'src/plugin-system/plugin.class';
import {
    PCPCreditCardTokenizer,
    PCPFingerprintingTokenizer
} from 'pcp-client-javascript-sdk';

export default class PcpPaymentPlugin extends Plugin {
    init() {
        this.config = JSON.parse(this.el.dataset.pcpPaymentOptions || '{}');
        this.form = document.getElementById(this.el.dataset.pcpForm || 'confirmOrderForm');
        this.button = this.form?.querySelector('[type="submit"]');
        this.error = this.el.querySelector('[data-pcp-error]');
        this.ready = false;
        this.busy = false;
        this.approved = false;
        this.submitted = false;

        if (!this.form || !this.button) {
            return;
        }

        this.originalDisabled = this.button.disabled;
        this.button.disabled = true;
        this.form.addEventListener('submit', event => this.onSubmit(event), true);

        window.addEventListener('pageshow', event => {
            if (event.persisted) {
                window.location.reload();
            }
        });

        if (this.config.unavailable) {
            this.fail();
            return;
        }

        this.start().catch(() => this.fail());
    }

    async start() {
        if (this.config.method === 'pcp_card') {
            await this.withTimeout(this.card());
        }

        if (['pcp_secured_invoice', 'pcp_secured_direct_debit'].includes(this.config.method)) {
            const extra = this.config.extra;

            if (!extra.paylaPartnerId || !extra.paylaMerchantId) {
                throw new Error('Fingerprinting not configured');
            }

            const tokenizer = await this.withTimeout(
                PCPFingerprintingTokenizer.create(
                    '#pcp-fingerprint',
                    this.config.mode === 'test' ? 't' : 'p',
                    extra.paylaPartnerId,
                    extra.paylaMerchantId,
                ),
            );

            this.hidden('deviceToken', tokenizer.getSnippetToken());
        }

        if (
            this.config.method === 'pcp_apple_pay'
            && (!window.ApplePaySession || !window.ApplePaySession.canMakePayments())
        ) {
            throw new Error('Apple Pay unavailable');
        }

        if (this.config.method === 'pcp_google_pay') {
            await this.withTimeout(this.google());
        }

        this.ready = true;
        this.button.disabled = this.originalDisabled;

        if (this.config.method === 'pcp_apple_pay') {
            this.showAppleButton();
        }
    }

    showAppleButton() {
        const appleButton = document.querySelector('[data-pcp-apple-pay-button]');

        if (!appleButton) {
            return;
        }

        // The hidden submit button keeps its disabled state, so the Apple button follows the usual checkout rules.
        this.button.hidden = true;
        appleButton.hidden = false;
        appleButton.addEventListener('click', () => {
            if (!this.button.disabled) {
                this.form.requestSubmit(this.button);
            }
        });
    }

    async post(url, payload = {}) {
        const controller = new AbortController();
        const timeout = window.setTimeout(() => controller.abort(), 25000);

        try {
            const response = await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                signal: controller.signal,
                headers: {
                    'Content-Type': 'application/json',
                    'X-Pcp-Csrf': this.config.csrf,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(payload)
            });

            if (!response.ok) {
                throw new Error('Payment request failed');
            }

            return await response.json();
        } finally {
            window.clearTimeout(timeout);
        }
    }

    async card() {
        const { token } = await this.post(this.config.tokenUrl);
        const extra = this.config.extra;

        // SDK owns a separate button. The checkout form owns legal validation and order submission.
        this.tokenizeButton = document.createElement('button');
        this.tokenizeButton.type = 'button';
        this.tokenizeButton.hidden = true;
        this.el.appendChild(this.tokenizeButton);

        const config = {
            iframe: {
                iframeWrapperId: 'pcp-card',
                width: '100%',
                height: 'auto'
            },
            token,
            mode: this.config.mode,
            locale: this.config.locale,
            email: this.config.email,
            uiConfig: this.config.cardUi,
            showCardholderName: extra.showCardholderName !== false,
            customTextConfig: this.config.cardText,
            customIconsConfig: this.config.cardIcons,
            allowedCardSchemes: extra.allowedCardSchemes,
            submitButton: {
                element: this.tokenizeButton
            },
            tokenizationSuccessCallback: (status, processingToken, details) => {
                if (!this.busy || this.approved || this.submitted || typeof processingToken !== 'string') {
                    return;
                }

                // Do not retain PAN, expiry date or cardholder details returned by the tokenizer.
                this.hidden('paymentProcessingToken', processingToken);
                this.hidden('cardScheme', this.scheme(details?.cardType));
                this.submitApproved();
            },
            tokenizationFailureCallback: () => this.fail()
        };

        if (extra.enableCTP) {
            config.CTPConfig = {
                enableCTP: true,
                enableCustomerOnboarding: extra.enableCustomerOnboarding === true,
                schemeConfig: {
                    merchantPresentationName: extra.merchantPresentationName,
                    visaConfig: {
                        srcInitiatorId: extra.visaSrcInitiatorId,
                        srcDpaId: extra.visaSrcDpaId,
                        encryptionKey: extra.visaEncryptionKey,
                        nModulus: extra.visaNModulus
                    },
                    mastercardConfig: {
                        srcInitiatorId: extra.mastercardSrcInitiatorId,
                        srcDpaId: extra.mastercardSrcDpaId
                    }
                },
                transactionAmount: {
                    amount: String(this.config.amount),
                    currencyCode: this.config.currency
                }
            };
        }

        await PCPCreditCardTokenizer.create(config);
    }

    onSubmit(event) {
        if (this.submitted) {
            event.preventDefault();
            event.stopImmediatePropagation();
            return;
        }

        if (this.approved) {
            this.submitted = true;
            window.clearTimeout(this.submitTimeout);
            return;
        }

        if (!this.ready || this.busy) {
            event.preventDefault();
            event.stopImmediatePropagation();
            return;
        }

        if (!this.form.reportValidity()) {
            event.preventDefault();
            event.stopImmediatePropagation();
            return;
        }

        if (!['pcp_card', 'pcp_apple_pay', 'pcp_google_pay'].includes(this.config.method)) {
            this.submitted = true;
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();

        this.busy = true;
        this.button.disabled = true;
        this.error.hidden = true;
        this.submitTimeout = window.setTimeout(
            () => this.fail(),
            this.config.method === 'pcp_card' ? 30000 : 120000,
        );

        if (this.config.method === 'pcp_card') {
            this.tokenizeButton.click();
        }

        if (this.config.method === 'pcp_apple_pay') {
            try {
                this.apple();
            } catch {
                this.fail();
            }
        }

        if (this.config.method === 'pcp_google_pay') {
            this.googleClient.loadPaymentData(this.googleRequest)
                .then(data => {
                    if (!this.busy || this.submitted) {
                        return;
                    }

                    this.hidden('walletToken', data.paymentMethodData.tokenizationData.token);
                    this.submitApproved();
                })
                .catch(() => this.fail());
        }
    }

    apple() {
        const session = new window.ApplePaySession(3, {
            countryCode: this.config.countryCode,
            currencyCode: this.config.currency,
            supportedNetworks: this.config.extra.supportedNetworks || ['visa', 'masterCard', 'amex'],
            merchantCapabilities: ['supports3DS'],
            total: {
                label: this.config.extra.displayName || document.title,
                amount: (this.config.amount / 100).toFixed(2)
            }
        });

        session.onvalidatemerchant = event => this.post(this.config.appleMerchantUrl, {
            validationUrl: event.validationURL
        })
            .then(merchantSession => session.completeMerchantValidation(merchantSession))
            .catch(() => {
                session.abort();
                this.fail();
            });

        session.onpaymentauthorized = event => {
            if (!this.busy || this.submitted) {
                session.completePayment(window.ApplePaySession.STATUS_FAILURE);
                return;
            }

            if (!this.form.reportValidity()) {
                session.completePayment(window.ApplePaySession.STATUS_FAILURE);
                this.fail();
                return;
            }

            this.hidden('walletToken', JSON.stringify(event.payment.token.paymentData));
            this.hidden('walletNetwork', event.payment.token.paymentMethod?.network || '');

            session.completePayment(window.ApplePaySession.STATUS_SUCCESS);
            this.submitApproved();
        };

        session.oncancel = () => this.fail();

        try {
            session.begin();
        } catch {
            this.fail();
        }
    }

    async google() {
        if (!window.google?.payments?.api) {
            await this.loadScript('https://pay.google.com/gp/p/js/pay.js');
        }

        this.googleClient = new window.google.payments.api.PaymentsClient({
            environment: this.config.mode === 'test' ? 'TEST' : 'PRODUCTION'
        });

        const method = {
            type: 'CARD',
            parameters: {
                allowedAuthMethods: ['PAN_ONLY', 'CRYPTOGRAM_3DS'],
                allowedCardNetworks: ['VISA', 'MASTERCARD']
            },
            tokenizationSpecification: {
                type: 'PAYMENT_GATEWAY',
                parameters: {
                    gateway: 'payonegmbh',
                    gatewayMerchantId: this.config.merchantId
                }
            }
        };

        this.googleRequest = {
            apiVersion: 2,
            apiVersionMinor: 0,
            allowedPaymentMethods: [method],
            // Google only needs its merchant ID in production, so an empty one is left out.
            merchantInfo: {
                ...(this.config.extra.merchantId ? { merchantId: this.config.extra.merchantId } : {}),
                ...(this.config.extra.merchantName ? { merchantName: this.config.extra.merchantName } : {})
            },
            transactionInfo: {
                totalPriceStatus: 'FINAL',
                totalPrice: (this.config.amount / 100).toFixed(2),
                currencyCode: this.config.currency,
                countryCode: this.config.countryCode
            }
        };

        const available = await this.googleClient.isReadyToPay({
            apiVersion: 2,
            apiVersionMinor: 0,
            allowedPaymentMethods: [method]
        });

        if (!available.result) {
            throw new Error('Google Pay unavailable');
        }
    }

    loadScript(src) {
        return new Promise((resolve, reject) => {
            const script = document.createElement('script');
            const timeout = window.setTimeout(() => {
                script.remove();
                reject(new Error('Payment script timed out'));
            }, 30000);

            script.src = src;

            script.onload = () => {
                window.clearTimeout(timeout);
                resolve();
            };

            script.onerror = () => {
                window.clearTimeout(timeout);
                reject(new Error('Payment script failed'));
            };

            document.head.appendChild(script);
        });
    }

    async withTimeout(promise) {
        let timer;

        try {
            return await Promise.race([
                promise,
                new Promise((resolve, reject) => {
                    timer = window.setTimeout(
                        () => reject(new Error('Payment form timed out')),
                        30000,
                    );
                })
            ]);
        } finally {
            window.clearTimeout(timer);
        }
    }

    hidden(key, value) {
        let input = this.el.querySelector(`[name="pcpPayment[${key}]"]`);

        if (!input) {
            input = document.createElement('input');
            input.type = 'hidden';
            input.name = `pcpPayment[${key}]`;
            input.setAttribute('form', this.form.id);
            this.el.appendChild(input);
        }

        input.value = value;
    }

    scheme(value) {
        const normalized = String(value || '').toLowerCase().replace(/[^a-z]/g, '');

        return {
            americanexpress: 'amex',
            mastercard: 'mastercard',
            dinersclub: 'diners'
        }[normalized] || normalized;
    }

    submitApproved() {
        if (!this.busy || this.submitted) {
            return;
        }

        window.clearTimeout(this.submitTimeout);

        if (!this.form.reportValidity()) {
            this.fail();
            return;
        }

        this.approved = true;
        this.button.disabled = this.originalDisabled;
        this.form.requestSubmit(this.button);
    }

    fail() {
        if (this.submitted) {
            return;
        }

        window.clearTimeout(this.submitTimeout);

        this.busy = false;
        this.approved = false;

        if (this.button) {
            this.button.disabled = !this.ready || this.originalDisabled;
        }

        if (this.error) {
            this.error.hidden = false;
        }

        ['paymentProcessingToken', 'walletToken', 'cardScheme', 'walletNetwork'].forEach(key => {
            const field = this.el.querySelector(`[name="pcpPayment[${key}]"]`);

            if (field) {
                field.value = '';
            }
        });
    }
}