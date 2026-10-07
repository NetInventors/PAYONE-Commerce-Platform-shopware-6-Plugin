<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Integration\Payment;

use NetInventors\PayoneCommercePlatform\Integration\Serialization\ArrayData;

final readonly class BnplInputValidator
{
    public function __construct(
        private PaymentInputValidator $inputValidator,
    ) {
    }

    /**
     * @param array<string, string> $input
     * @param array<array-key, mixed> $extra
     */
    public function validate(array $input, array $extra): void
    {
        $deviceToken = $this->inputValidator->required($input, 'deviceToken', 512);
        $dateOfBirth = \DateTimeImmutable::createFromFormat('!Y-m-d', $input['dateOfBirth'] ?? '');

        if (!$dateOfBirth
            || $dateOfBirth->format('Y-m-d') !== ($input['dateOfBirth'] ?? '')
            || $dateOfBirth > new \DateTimeImmutable('-18 years')
            || $dateOfBirth < new \DateTimeImmutable('-120 years')) {
            throw new \InvalidArgumentException('A valid date of birth is required.');
        }

        if ('1' !== ($input['bnplConsent'] ?? '')) {
            throw new \InvalidArgumentException('BNPL consent is required.');
        }

        if (!preg_match('/^[a-zA-Z0-9_-]{1,100}$/', (string) ($extra['paylaPartnerId'] ?? ''))
            || !preg_match('/^[a-zA-Z0-9_-]{1,100}$/', (string) ($extra['paylaMerchantId'] ?? ''))) {
            throw new \InvalidArgumentException('BNPL device fingerprinting is not configured.');
        }

        foreach (['bnplTermsUrl', 'bnplPrivacyUrl'] as $key) {
            if (!preg_match('#^https://[^\s/]+/#i', (string) ($extra[$key] ?? ''))) {
                throw new \InvalidArgumentException('BNPL terms and privacy URLs must be configured.');
            }
        }

        $prefix = ArrayData::string($extra, 'paylaPartnerId') . '_' . ArrayData::string($extra, 'paylaMerchantId') . '_';

        if (!str_starts_with($deviceToken, $prefix) || strlen($deviceToken) <= strlen($prefix)) {
            throw new \InvalidArgumentException('Invalid fingerprinting token.');
        }
    }
}
