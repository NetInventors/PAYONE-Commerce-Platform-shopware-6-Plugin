<?php

declare(strict_types=1);

namespace PayoneCommercePlatform\Shopware6\Provider\Payone;

use PayoneCommercePlatform\Shopware6\Integration\Payment\PaymentInputException;
use PayoneCommercePlatform\Shopware6\Integration\Payment\PaymentInputValidator;
use PayoneCommercePlatform\Shopware6\Provider\Payone\Struct\BnplExtraConfig;

/**
 * What both secured (BNPL) payment methods share: the Payla device fingerprint, date of birth and consent.
 */
final readonly class BnplInputValidator
{
    /** Storefront form fields of the BNPL part. */
    public const INPUT_FIELDS = ['deviceToken', 'dateOfBirth', 'bnplConsent'];

    public function __construct(
        private PaymentInputValidator $inputValidator,
    ) {
    }

    /**
     * @param array<string, string> $input
     */
    public function validate(array $input, BnplExtraConfig $config): void
    {
        $deviceToken = $this->inputValidator->required($input, 'deviceToken', 512);
        $dateOfBirth = \DateTimeImmutable::createFromFormat('!Y-m-d', $input['dateOfBirth'] ?? '');

        if (!$dateOfBirth
            || $dateOfBirth->format('Y-m-d') !== ($input['dateOfBirth'] ?? '')
            || $dateOfBirth > new \DateTimeImmutable('-18 years')
            || $dateOfBirth < new \DateTimeImmutable('-120 years')) {
            throw new PaymentInputException('A valid date of birth is required.');
        }

        if ('1' !== ($input['bnplConsent'] ?? '')) {
            throw new PaymentInputException('BNPL consent is required.');
        }

        if (!preg_match('/^[a-zA-Z0-9_-]{1,100}$/', $config->paylaPartnerId)
            || !preg_match('/^[a-zA-Z0-9_-]{1,100}$/', $config->paylaMerchantId)) {
            throw new \InvalidArgumentException('BNPL device fingerprinting is not configured.');
        }

        if (!self::httpsUrl($config->bnplTermsUrl) || !self::httpsUrl($config->bnplPrivacyUrl)) {
            throw new \InvalidArgumentException('BNPL terms and privacy URLs must be configured.');
        }

        $prefix = $config->paylaPartnerId . '_' . $config->paylaMerchantId . '_';

        if (!str_starts_with($deviceToken, $prefix) || strlen($deviceToken) <= strlen($prefix)) {
            throw new PaymentInputException('Invalid fingerprinting token.');
        }
    }

    /**
     * The Payla ids for the fingerprinting script and the legal links; links that are no HTTPS URL are left out.
     *
     * @return array{extra: array<string, string>}
     */
    public function storefrontOptions(BnplExtraConfig $config): array
    {
        $extra = [
            'paylaPartnerId'  => $config->paylaPartnerId,
            'paylaMerchantId' => $config->paylaMerchantId,
        ];

        foreach (['bnplTermsUrl' => $config->bnplTermsUrl, 'bnplPrivacyUrl' => $config->bnplPrivacyUrl] as $key => $url) {
            if (self::httpsUrl($url)) {
                $extra[$key] = $url;
            }
        }

        return ['extra' => $extra];
    }

    private static function httpsUrl(string $url): bool
    {
        return 1 === preg_match('#^https://[^\s/]+/#i', $url);
    }
}
