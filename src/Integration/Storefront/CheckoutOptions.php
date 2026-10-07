<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Integration\Storefront;

use NetInventors\PayoneCommercePlatform\Integration\Payment\MinorUnits;
use NetInventors\PayoneCommercePlatform\Integration\Payment\PaymentSettings;
use NetInventors\PayoneCommercePlatform\Integration\Security\StorefrontGuard;
use NetInventors\PayoneCommercePlatform\Integration\Serialization\ArrayData;
use NetInventors\PayoneCommercePlatform\Integration\Serialization\JsonSerializer;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\RouterInterface;

final readonly class CheckoutOptions
{
    public function __construct(
        private PaymentSettings $settings,
        private StorefrontGuard $guard,
        private RouterInterface $router,
        private JsonSerializer $json,
    ) {
    }

    /** @return array<string, mixed>|null */
    public function build(
        Request $request,
        SalesChannelContext $context,
        float $amount,
        OrderEntity|null $order = null,
    ): array|null {
        $method = $context->getPaymentMethod();

        if (!str_starts_with($method->getTechnicalName(), 'pcp_')) {
            return null;
        }

        if ($order && !$order->getCurrency()) {
            throw new \RuntimeException('The original order currency must be loaded.');
        }
        $profile = $this->settings->profile(
            $method->getId(),
            $context->getSalesChannelId(),
            $context->getContext(),
        );
        $environment = $this->settings->environment($context->getSalesChannelId());
        $this->settings->credentials($profile, $environment);
        $extra = $this->settings->extra(
            $method->getId(),
            $context->getSalesChannelId(),
            $context->getContext(),
        );
        $options = [
            'method'           => $profile->getTechnicalName(),
            'csrf'             => $this->guard->token(
                $request,
                $context->getSalesChannelId(),
                $method->getId(),
            ),
            'mode'             => $environment->value,
            'amount'           => MinorUnits::fromFloat($amount),
            'currency'         => ($order?->getCurrency() ?? $context->getCurrency())->getIsoCode(),
            'locale'           => str_replace(
                '-',
                '_',
                $context->getLanguageInfo()->localeCode,
            ),
            'tokenUrl'         => $this->router->generate('frontend.pcp.token'),
            'appleMerchantUrl' => $this->router->generate('frontend.pcp.apple_merchant'),
            'merchantId'       => $profile->getMerchantId(),
            'countryCode'      => $order?->getBillingAddress()?->getCountry()?->getIso()
                ?? $context->getCustomer()?->getActiveBillingAddress()?->getCountry()?->getIso() ?? 'DE',
            'email'            => $context->getCustomer()?->getEmail(),
            'orderId'          => $order?->getId(),
        ];
        // Profile fields sent to the browser are public presentation/SDK identifiers, never API credentials.
        $allow = [
            'creditorId',
            'merchantIdentifier',
            'displayName',
            'supportedNetworks',
            'merchantId',
            'merchantName',
            'buttonColor',
            'buttonType',
            'allowedCardSchemes',
            'showCardholderName',
            'enableCTP',
            'enableCustomerOnboarding',
            'merchantPresentationName',
            'visaSrcInitiatorId',
            'visaSrcDpaId',
            'visaEncryptionKey',
            'visaNModulus',
            'mastercardSrcInitiatorId',
            'mastercardSrcDpaId',
            'paylaPartnerId',
            'paylaMerchantId',
            'bnplTermsUrl',
            'bnplPrivacyUrl',
        ];
        $options['extra'] = array_intersect_key($extra, array_flip($allow));

        foreach (['bnplTermsUrl', 'bnplPrivacyUrl'] as $key) {
            if (isset($options['extra'][$key])
                && (!is_string($options['extra'][$key])
                || !preg_match('#^https://[^\s/]+/#i', $options['extra'][$key]))) {
                unset($options['extra'][$key]);
            }
        }
        $options['cardUi'] = array_filter(
            array_intersect_key(
                $extra,
                array_flip(
                    [
                        'formBgColor',
                        'formMarginLeft',
                        'formMarginRight',
                        'fieldBgColor',
                        'fieldBorder',
                        'fieldOutline',
                        'fieldLabelColor',
                        'fieldPlaceholderColor',
                        'fieldTextColor',
                        'fieldErrorCodeColor',
                        'fontFamily',
                        'fontUrl',
                        'btnBgColor',
                        'btnTextColor',
                        'btnBorderColor',
                        'separatorColor',
                        'separatorTextColor',
                        'inputBorderRadius',
                        'inputBorderColorDefault',
                        'inputBorderColorSuccess',
                        'inputBorderColorError',
                        'inputFocusOutline',
                        'inputPadding',
                        'iconWidth',
                        'iconPaddingRight',
                        'fieldSpacingVertical',
                        'labelMarginBottom',
                        'inputMarginBottom',
                        'errorMarginBottom',
                        'buttonMarginBottom',
                    ],
                ),
            ),
            static fn (mixed $value): bool => is_string($value) && '' !== $value && strlen($value) <= 256,
        );

        foreach ([
            'labelStyle',
            'inputStyle',
            'errorValidationStyle',
            'manualEntryFormLabelStyle',
            'checkboxLabelStyle',
            'termsTextStyle',
        ] as $group) {
            $groupStyle = [];

            foreach ([
                'fontSize',
                'fontWeight',
                'fontSizeMobile',
            ] as $field) {
                /** @var mixed $value */
                $value = $extra[$group . ucfirst($field)] ?? '';

                if (is_string($value) && '' !== $value && strlen($value) <= 256) {
                    $groupStyle[$field] = $value;
                }
            }

            if ([] !== $groupStyle) {
                $options['cardUi'][$group] = $groupStyle;
            }
        }
        $options['ctpUi'] = [];

        foreach ([
            'buttonStyle',
            'buttonTextCase',
            'buttonAndBadgeColor',
            'buttonAndBadgeTextColor',
            'fontFamily',
            'buttonAndInputRadius',
            'cardItemRadius',
        ] as $field) {
            /** @var mixed $value */
            $value = $extra['ctp' . ucfirst($field)] ?? '';

            if (is_string($value) && '' !== $value && strlen($value) <= 256) {
                $options['ctpUi'][$field] = $value;
            }
        }

        if (isset($extra['customTextConfig']) && '' !== $extra['customTextConfig']) {
            if (!is_string($extra['customTextConfig']) || strlen($extra['customTextConfig']) > 32768) {
                throw new \InvalidArgumentException('Invalid card text configuration.');
            }
            $options['cardText'] = $this->json->decodeArray($extra['customTextConfig'], 16);
        }
        $options['cardIcons'] = [
            'useCustomValidationIcons' => true === ($extra['useCustomValidationIcons'] ?? false),
            'showCardBrandIcons'       => true === ($extra['showCardBrandIcons'] ?? false),
        ];

        foreach (['successIcon', 'errorIcon'] as $field) {
            /** @var mixed $value */
            $value = $extra[$field] ?? '';

            if (is_string($value) && strlen($value) <= 2048
                && (str_starts_with($value, 'https://')
                || str_starts_with($value, '/') && !str_starts_with($value, '//'))) {
                $options['cardIcons'][$field] = $value;
            }
        }

        if ('pcp_card' === $options['method']) {
            $options['extra']['allowedCardSchemes'] = array_values(
                array_intersect(
                    isset($extra['allowedCardSchemes']) ? ArrayData::strings($extra, 'allowedCardSchemes') : array_keys(
                        \NetInventors\PayoneCommercePlatform\Integration\Payment\PaymentMethodBuilder::CARD_PRODUCTS,
                    ),
                    array_keys(
                        \NetInventors\PayoneCommercePlatform\Integration\Payment\PaymentMethodBuilder::CARD_PRODUCTS,
                    ),
                ),
            );

            if ([] === $options['extra']['allowedCardSchemes']) {
                throw new \InvalidArgumentException('No supported card scheme configured.');
            }
        }
        $options['serialized'] = $this->json->encode($options);

        return $options;
    }
}
