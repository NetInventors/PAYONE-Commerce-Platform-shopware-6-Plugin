<?php

declare(strict_types=1);

namespace PayoneCommercePlatform\Shopware6\Integration\Security;

final class SensitiveDataSanitizer
{
    /**
     * Technical fields whose names happen to match a sensitive pattern, e.g. "authorizationMode" contains
     * "authorization". Product names (line item labels, invoice descriptions) are not personal data either.
     */
    private const TECHNICAL_KEYS = [
        'authorizationmode',
        'dateofsignature',
    ];

    /** @return array<array-key, mixed>|scalar|null */
    public function sanitize(mixed $value, int $depth = 0): array|string|int|float|bool|null
    {
        // Logged API responses start a few levels deep in the log context.
        if ($depth > 16) {
            return '[truncated]';
        }

        if ($value instanceof \BackedEnum) {
            return $value->value;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format(\DATE_ATOM);
        }

        if ($value instanceof \Throwable) {
            return ['class' => $value::class, 'code' => $value->getCode()];
        }

        if (\is_object($value)) {
            $value = get_object_vars($value);
        }

        if (\is_array($value)) {
            $result = [];

            /** @var mixed $item */
            foreach (\array_slice(
                $value,
                0,
                150,
                true,
            ) as $key => $item) {
                $normalized = strtolower(
                    preg_replace(
                        '/[^a-z0-9]/i',
                        '',
                        (string) $key,
                    )
                        ?? '',
                );
                $sensitive = !in_array($normalized, self::TECHNICAL_KEYS, true) && (preg_match(
                    '/token|secret|password|authorization|apikey|signature|iban|bic|bankaccount|accountnumber|accountholder|cardnumber|cardholder|expiry|cvv|cvc|cryptogram|encrypted|ephemeral|publickeyhash|email|phone|ipaddress|useragent|billingaddress|shippingaddress|dateofbirth|fiscalnumber|firstname|surname|lastname|personalname|personalinformation|contactdetails|companyname|returnreason|narrative|paymentinstructions|payee|payerid|additionalinfo|paymentaccountreference/i',
                    $normalized,
                )
                    || in_array(
                        $normalized,
                        [
                        'name',
                        'street',
                        'housenumber',
                        'city',
                        'zip',
                        'zipcode',
                    ],
                        true,
                    ));
                $identifier = in_array(
                    $normalized,
                    [
                        'orderid',
                        'orderversionid',
                        'paymentmethodid',
                        'saleschannelid',
                        'transactionid',
                        'operationid',
                        'correlationid',
                    ],
                    true,
                )
                    && is_string($item)
                    && preg_match('/^[a-f0-9]{32}$/i', $item);
                $result[$key] = $sensitive ? '[redacted]' : ($identifier ? $item : $this->sanitize($item, $depth + 1));
            }

            return $result;
        }

        if (\is_string($value)) {
            // Error strings can embed credentials or payment data even when their key looks harmless.
            $value = preg_replace(
                '/\b[A-Z]{2}\d{2}[A-Z0-9]{10,30}\b/i',
                '[redacted-iban]',
                $value,
            )
                ?? '';
            $value = preg_replace(
                '/\b(?:\d[ -]?){13,19}\b/',
                '[redacted-number]',
                $value,
            )
                ?? '';
            $value = preg_replace(
                '/\beyJ[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\b/',
                '[redacted-jwt]',
                $value,
            )
                ?? '';
            // PAYONE echoes input in free-text error messages, e.g. "invalid email address x@y.de".
            $value = preg_replace(
                '/[A-Z0-9._%+-]+@[A-Z0-9-]+(?:\.[A-Z0-9-]+)*\.[A-Z]{2,}/i',
                '[redacted-email]',
                $value,
            )
                ?? '';
            // The return token in the path is a bearer link to the customer's payment finalization.
            $value = preg_replace(
                '#/pcp/return/[a-f0-9]{32}#i',
                '/pcp/return/[redacted]',
                $value,
            )
                ?? '';
            $value = preg_replace(
                '/(https?:\/\/[^\s?#]+)[?#][^\s]*/i',
                '$1?[redacted]',
                $value,
            )
                ?? '';

            return mb_substr(
                $value,
                0,
                2000,
            );
        }

        return \is_scalar($value) || null === $value ? $value : '[resource]';
    }

    /**
     * @param array<array-key, mixed> $value
     * @return array<array-key, mixed>
     */
    public function sanitizeArray(array $value): array
    {
        $result = $this->sanitize($value);

        if (!is_array($result)) {
            throw new \LogicException('An array must remain an array after sanitization.');
        }

        return $result;
    }

    public function sanitizeString(string $value): string
    {
        $result = $this->sanitize($value);

        if (!is_string($result)) {
            throw new \LogicException('A string must remain a string after sanitization.');
        }

        return $result;
    }
}
