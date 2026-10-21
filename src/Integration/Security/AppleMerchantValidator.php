<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Integration\Security;

use NetInventors\PayoneCommercePlatform\Integration\Payment\PaymentSettings;
use NetInventors\PayoneCommercePlatform\Integration\Serialization\ArrayData;
use NetInventors\PayoneCommercePlatform\Integration\Serialization\JsonSerializer;
use NetInventors\PayoneCommercePlatform\Provider\ApplePay\Struct\ApplePayExtraConfig;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class AppleMerchantValidator
{
    private const DOMAIN_PATTERN = '/^(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$/i';

    public function __construct(
        private PaymentSettings $settings,
        private string $projectDir,
        private HttpClientInterface $httpClient,
        private JsonSerializer $json,
    ) {
    }

    /** @return array<array-key, mixed> */
    public function validate(string $url, SalesChannelContext $context): array
    {
        if (!self::allowedUrl($url)) {
            throw new \InvalidArgumentException('Invalid Apple merchant validation URL.');
        }
        $extra = $this->settings->extra(
            $context->getPaymentMethod()->getId(),
            $context->getSalesChannelId(),
            $context->getContext(),
        );
        $cert        = $this->privateFile(ArrayData::string($extra, 'merchantCertificatePath'));
        $key         = $this->privateFile(ArrayData::string($extra, 'merchantPrivateKeyPath'));
        $domain      = ArrayData::string($extra, 'domainName');
        $merchant    = ArrayData::string($extra, 'merchantIdentifier');
        $displayName = ArrayData::string($extra, 'displayName');
        $passphrase  = ArrayData::string($extra, 'merchantPrivateKeyPassphrase');

        if (!preg_match(self::DOMAIN_PATTERN, $domain) || '' === $merchant
            || '' === $displayName) {
            throw new \InvalidArgumentException('Apple Pay merchant configuration is incomplete.');
        }
        $response = $this->httpClient->request(
            'POST',
            $url,
            [
                'local_cert'    => $cert,
                'local_pk'      => $key,
                'passphrase'    => $passphrase,
                'timeout'       => 5.0,
                'max_duration'  => 15.0,
                'max_redirects' => 0,
                'verify_peer'   => true,
                'verify_host'   => true,
                'buffer'        => false,
                'headers'       => ['Content-Type' => 'application/json', 'Accept' => 'application/json'],
                'body'          => $this->json->encode(
                    [
                        'merchantIdentifier' => $merchant,
                        'displayName'        => $displayName,
                        'initiative'         => 'web',
                        'initiativeContext'  => $domain,
                    ],
                ),
            ],
        );
        $body = '';

        try {
            if (200 !== $response->getStatusCode()) {
                throw new \RuntimeException('Apple merchant validation failed.');
            }

            foreach ($this->httpClient->stream($response) as $chunk) {
                $body .= $chunk->getContent();

                if (strlen($body) > 65536) {
                    throw new \RuntimeException('Apple response too large.');
                }
            }
        } catch (\Throwable $error) {
            $response->cancel();

            throw $error;
        }

        return $this->json->decodeArray($body, 16);
    }

    /**
     * Whether validate() can start a session with this configuration. PCP offers no session validation for mass
     * enablement, so only the merchant's own certificate counts.
     */
    public function isConfigured(ApplePayExtraConfig $config): bool
    {
        if ('MERCHANT_CERTIFICATE' !== $config->integrationType || '' === $config->merchantIdentifier
            || '' === $config->displayName || !preg_match(self::DOMAIN_PATTERN, $config->domainName)) {
            return false;
        }

        try {
            $this->privateFile($config->merchantCertificatePath);
            $this->privateFile($config->merchantPrivateKeyPath);
        } catch (\InvalidArgumentException) {
            return false;
        }

        return true;
    }

    public static function allowedUrl(string $url): bool
    {
        $parts = parse_url($url);

        return is_array($parts) && 'https' === ($parts['scheme'] ?? '')
            && in_array(
                $parts['host'] ?? '',
                ['apple-pay-gateway.apple.com', 'apple-pay-gateway-cert.apple.com'],
                true,
            )
            && (!isset($parts['port']) || 443 === $parts['port'])
            && !isset($parts['user'])
            && !isset($parts['pass'])
            && !isset($parts['query'])
            && !isset($parts['fragment'])
            && '/paymentservices/startSession' === ($parts['path'] ?? '')
            && !preg_match('/[\x00-\x20\x7f]/', $url);
    }

    private function privateFile(string $path): string
    {
        $real   = realpath($path);
        $public = realpath($this->projectDir . '/public');

        if (false === $real || !is_file($real) || !is_readable($real)
            || false !== $public && ($real === $public || str_starts_with($real, $public . DIRECTORY_SEPARATOR))) {
            throw new \InvalidArgumentException(
                'Apple merchant certificate/key must be a readable private file outside the public directory.',
            );
        }

        return $real;
    }
}
