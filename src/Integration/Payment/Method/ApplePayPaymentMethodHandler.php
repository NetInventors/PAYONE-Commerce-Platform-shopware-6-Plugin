<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Integration\Payment\Method;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod\ApplePayTokenDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod\MobilePaymentMethodDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod\PaymentMethodDto;
use NetInventors\PayoneCommercePlatform\Integration\Payment\AppleWalletToken;
use NetInventors\PayoneCommercePlatform\Integration\Payment\PaymentInputException;
use NetInventors\PayoneCommercePlatform\Integration\Payment\PaymentInputValidator;
use NetInventors\PayoneCommercePlatform\Integration\Payment\PaymentMethodContext;
use NetInventors\PayoneCommercePlatform\Integration\Serialization\ArrayData;
use NetInventors\PayoneCommercePlatform\Integration\Serialization\JsonSerializer;

final readonly class ApplePayPaymentMethodHandler extends AbstractPaymentMethodHandler
{
    private const NETWORKS = [
        'visa',
        'mastercard',
        'amex',
        'girocard',
        'discover',
        'jcb',
    ];

    public function __construct(
        private PaymentInputValidator $inputValidator,
        private JsonSerializer $json,
    ) {
        parent::__construct(['pcp_apple_pay']);
    }

    #[\Override]
    public function validate(array $input, array $extra): void
    {
        $this->token($input, $extra);
    }

    #[\Override]
    public function build(PaymentMethodContext $context): PaymentMethodDto
    {
        $token   = $this->token($context->input, $context->extra);
        $type    = ArrayData::nullableString($context->extra, 'integrationType') ?? 'MERCHANT_CERTIFICATE';
        $network = strtoupper($this->network($context->input));

        return new MobilePaymentMethodDto(
            302,
            $context->authorizationMode(),
            $token->data,
            $token->header->publicKeyHash,
            $token->header->ephemeralPublicKey,
            $context->customerDevice(),
            returnUrl: $context->returnUrl,
            applePayToken: new ApplePayTokenDto(
                $token->version,
                $token->signature,
                $token->header->transactionId,
                $token->header->applicationData,
                $type,
                $network,
                'MASS_ENABLEMENT' === $type ? ArrayData::nullableString($context->extra, 'domainName') : null,
                'MASS_ENABLEMENT' === $type ? ArrayData::nullableString($context->extra, 'displayName') : null,
            ),
        );
    }

    /**
     * @param array<string, string> $input
     * @param array<array-key, mixed> $extra
     */
    private function token(array $input, array $extra): AppleWalletToken
    {
        $rawToken = $this->inputValidator->required($input, 'walletToken', 32768);
        $token    = $this->json->deserialize($rawToken, AppleWalletToken::class, 12);

        if ('EC_v1' !== $token->version) {
            throw new PaymentInputException('Incomplete Apple Pay header.');
        }

        foreach ([
            $token->data,
            $token->signature,
            $token->header->ephemeralPublicKey,
            $token->header->publicKeyHash,
        ] as $encoded) {
            if ('' === $encoded || false === base64_decode($encoded, true)) {
                throw new PaymentInputException('Invalid Apple Pay token encoding.');
            }
        }

        if (!preg_match('/^[a-f0-9]{64}$/i', $token->header->transactionId)) {
            throw new PaymentInputException('Invalid Apple Pay transaction identifier.');
        }

        if (!in_array(
            $extra['integrationType'] ?? 'MERCHANT_CERTIFICATE',
            ['MERCHANT_CERTIFICATE', 'MASS_ENABLEMENT'],
            true,
        )) {
            throw new \InvalidArgumentException('Invalid Apple Pay integration type.');
        }

        $network = $this->network($input);

        if (!in_array($network, self::NETWORKS, true)) {
            throw new PaymentInputException('Invalid Apple Pay network.');
        }

        $supportedNetworks = isset($extra['supportedNetworks'])
            ? ArrayData::strings($extra, 'supportedNetworks')
            : ['visa', 'masterCard', 'amex'];

        if (!in_array($network, array_map('strtolower', $supportedNetworks), true)) {
            throw new \InvalidArgumentException('Apple Pay network is not enabled.');
        }

        return $token;
    }

    /** @param array<string, string> $input */
    private function network(array $input): string
    {
        return strtolower(preg_replace('/[^a-z]/i', '', $input['walletNetwork'] ?? '') ?? '');
    }
}
