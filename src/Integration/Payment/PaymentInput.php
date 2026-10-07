<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Integration\Payment;

final class PaymentInput
{
    /**
     * @param array<array-key, mixed> $data
     * @return array<string, string>
     */
    public static function fromArray(array $data): array
    {
        $result = [];

        foreach ([
            'csrf',
            'paymentProcessingToken',
            'cardScheme',
            'walletToken',
            'walletNetwork',
            'deviceToken',
            'iban',
            'accountHolder',
            'mandateAccepted',
            'dateOfBirth',
            'bnplConsent',
        ] as $key) {
            if (!array_key_exists($key, $data)) {
                continue;
            }

            if (!is_string($data[$key]) || strlen($data[$key]) > 32768) {
                throw new \InvalidArgumentException('Invalid payment input.');
            }
            $result[$key] = $data[$key];
        }

        return $result;
    }
}
