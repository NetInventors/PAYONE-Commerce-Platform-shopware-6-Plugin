<?php

declare(strict_types=1);

namespace PayoneCommercePlatform\Shopware6\Provider\ApplePay;

use League\Flysystem\FilesystemOperator;
use Symfony\Component\Filesystem\Exception\IOException;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;

/**
 * Keeps the Apple Pay merchant identity certificate and its private key per payment profile in Shopware's private
 * filesystem. Nothing here hands the key or certificate back to a caller: the admin only gets the status, and
 * the merchant validation gets short-lived local copies for the TLS handshake.
 */
final readonly class ApplePayCertificateStore
{
    private const MAX_SIZE = 65536;

    private const BASE_DIRECTORY = 'payone-commerce-platform/apple-pay';

    private const LOCAL_FILE_PREFIX = 'pcp-apple-';

    public function __construct(
        private FilesystemOperator $privateFilesystem,
        private Filesystem $localFilesystem,
    ) {
    }

    /**
     * Accepts the certificate as downloaded from Apple (DER, .cer) or converted to PEM.
     *
     * @throws ApplePayCertificateException
     */
    public function saveCertificate(string $profileId, string $content): void
    {
        $this->assertSize($content);
        $pem         = $this->pemBlock($content, 'CERTIFICATE') ?? $this->derToPem($content);
        $certificate = @openssl_x509_read($pem);

        if (false === $certificate || false === openssl_x509_export($certificate, $pem)) {
            throw new ApplePayCertificateException('invalidCertificate');
        }

        if ($this->expired($certificate)) {
            throw new ApplePayCertificateException('certificateExpired');
        }
        $this->privateFilesystem->write($this->path($profileId, 'certificate'), $pem);
    }

    /**
     * Stores the key without its passphrase, so the passphrase is needed only once and is never kept.
     *
     * @throws ApplePayCertificateException
     */
    public function savePrivateKey(string $profileId, string $content, string $passphrase): void
    {
        $this->assertSize($content);
        $block = $this->pemBlock($content, '(?:ENCRYPTED |RSA |EC )?PRIVATE KEY');

        if (null === $block) {
            throw new ApplePayCertificateException('invalidPrivateKey');
        }
        $key = @openssl_pkey_get_private($block, $passphrase);

        if (false === $key) {
            throw new ApplePayCertificateException('' === $passphrase ? 'invalidPrivateKey' : 'invalidPassphrase');
        }

        if (false === openssl_pkey_export($key, $pem)) {
            throw new ApplePayCertificateException('invalidPrivateKey');
        }
        $this->privateFilesystem->write($this->path($profileId, 'privateKey'), $pem);
    }

    /** @param 'certificate'|'privateKey' $type */
    public function delete(string $profileId, string $type): void
    {
        $this->privateFilesystem->delete($this->path($profileId, $type));
    }

    public function deleteAll(string $profileId): void
    {
        $this->privateFilesystem->deleteDirectory($this->directory($profileId));
    }

    /**
     * Removes the files of profiles that no longer exist, e.g. deleted by the database together with their sales
     * channel or payment method, which fires no DAL event for the profile.
     *
     * @param list<string> $existingProfileIds
     */
    public function deleteOrphans(array $existingProfileIds): void
    {
        foreach ($this->privateFilesystem->listContents(self::BASE_DIRECTORY, false) as $item) {
            $profileId = basename($item->path());

            if ($item->isDir() && preg_match('/^[0-9a-f]{32}\z/', $profileId) && !in_array($profileId, $existingProfileIds, true)) {
                $this->privateFilesystem->deleteDirectory($item->path());
            }
        }
    }

    /**
     * @return array{
     *     certificate: array{merchantIdentifier: string|null, validTo: string, expired: bool}|null,
     *     privateKey: bool,
     *     matching: bool|null,
     * }
     */
    public function status(string $profileId): array
    {
        $certificate = $this->certificate($profileId);
        $key         = $this->privateKey($profileId);
        $info        = null;

        if (null !== $certificate) {
            /** @var array{subject?: array<string, string|list<string>>, validTo_time_t?: int}|false $parsed */
            $parsed = openssl_x509_parse($certificate);
            $parsed = false === $parsed ? [] : $parsed;
            $info   = [
                'merchantIdentifier' => $this->merchantIdentifier($parsed['subject'] ?? []),
                'validTo'            => (new \DateTimeImmutable('@' . ($parsed['validTo_time_t'] ?? 0)))->format(\DATE_ATOM),
                'expired'            => $this->expired($certificate),
            ];
        }

        return [
            'certificate' => $info,
            'privateKey'  => null !== $key,
            'matching'    => null !== $certificate && null !== $key
                ? openssl_x509_check_private_key($certificate, $key)
                : null,
        ];
    }

    /** Whether a merchant validation can use the stored files. */
    public function isUsable(string $profileId): bool
    {
        $status = $this->status($profileId);

        return null !== $status['certificate'] && !$status['certificate']['expired'] && true === $status['matching'];
    }

    /**
     * Runs $callback with local, owner-only copies of certificate and key and removes them right after.
     *
     * @template T
     *
     * @param callable(string $certificatePath, string $privateKeyPath): T $callback
     *
     * @return T
     */
    public function withLocalFiles(string $profileId, callable $callback): mixed
    {
        if (!$this->isUsable($profileId)) {
            throw new ApplePayCertificateException('notConfigured');
        }
        $files = [];

        $this->removeStaleLocalFiles();

        try {
            foreach ([ 'certificate', 'privateKey' ] as $type) {
                // Not dumpFile(): it writes the content to a file with umask permissions before restricting them.
                $files[] = $file = $this->localFilesystem->tempnam(sys_get_temp_dir(), self::LOCAL_FILE_PREFIX);
                $this->localFilesystem->chmod($file, 0o600);
                $this->localFilesystem->appendToFile($file, $this->privateFilesystem->read($this->path($profileId, $type)));
            }

            return $callback($files[0], $files[1]);
        } finally {
            try {
                $this->localFilesystem->remove($files);
            } catch (IOException) {
                // Keep the result or error of the callback; a left-over copy is owner-only.
            }
        }
    }

    /**
     * Copies are removed right after use, but a killed process (fatal timeout, worker restart) leaves them behind.
     */
    private function removeStaleLocalFiles(): void
    {
        $stale = Finder::create()
            ->files()
            ->in(sys_get_temp_dir())
            ->depth(0)
            ->ignoreUnreadableDirs()
            ->name(self::LOCAL_FILE_PREFIX . '*')
            ->date('< now - 5 minutes');

        try {
            $this->localFilesystem->remove($stale);
        } catch (IOException) {
            // Another process's copies or a race with their own cleanup; the next validation tries again.
        }
    }

    private function certificate(string $profileId): \OpenSSLCertificate|null
    {
        $path = $this->path($profileId, 'certificate');

        if (!$this->privateFilesystem->fileExists($path)) {
            return null;
        }

        return @openssl_x509_read($this->privateFilesystem->read($path)) ?: null;
    }

    private function privateKey(string $profileId): \OpenSSLAsymmetricKey|null
    {
        $path = $this->path($profileId, 'privateKey');

        if (!$this->privateFilesystem->fileExists($path)) {
            return null;
        }

        return @openssl_pkey_get_private($this->privateFilesystem->read($path)) ?: null;
    }

    private function expired(\OpenSSLCertificate $certificate): bool
    {
        /** @var array{validTo_time_t?: int}|false $parsed */
        $parsed = openssl_x509_parse($certificate);
        $parsed = false === $parsed ? [] : $parsed;

        return ($parsed['validTo_time_t'] ?? 0) <= time();
    }

    /**
     * Apple puts the merchant identifier into the subject's UID, and as "Merchant ID: …" into the CN.
     *
     * @param array<string, string|list<string>> $subject
     */
    private function merchantIdentifier(array $subject): string|null
    {
        $uid = $subject['UID'] ?? $subject['userId'] ?? null;

        if (is_string($uid) && '' !== $uid) {
            return $uid;
        }
        $commonName = $subject['CN'] ?? null;

        if (is_string($commonName) && preg_match('/^Merchant ID:\s*(\S+)\z/', $commonName, $match)) {
            return $match[1];
        }

        return null;
    }

    /**
     * Only the PEM block goes to OpenSSL: it reads content starting with "file://" as a path on the server.
     * Text around the block, like the bag attributes of an `openssl pkcs12` export, is dropped.
     */
    private function pemBlock(string $content, string $label): string|null
    {
        return preg_match('/-----BEGIN (' . $label . ')-----.+?-----END \\1-----/s', $content, $match) ? $match[0] : null;
    }

    private function derToPem(string $der): string
    {
        return "-----BEGIN CERTIFICATE-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END CERTIFICATE-----\n";
    }

    private function assertSize(string $content): void
    {
        if ('' === $content || strlen($content) > self::MAX_SIZE) {
            throw new ApplePayCertificateException('invalidFile');
        }
    }

    /** @param 'certificate'|'privateKey' $type */
    private function path(string $profileId, string $type): string
    {
        return $this->directory($profileId) . ('certificate' === $type ? '/merchant_id.pem' : '/merchant_id.key');
    }

    private function directory(string $profileId): string
    {
        // The profile ID ends up in a path, so only accept what Shopware generates.
        if (!preg_match('/^[0-9a-f]{32}\z/', $profileId)) {
            throw new \InvalidArgumentException('Invalid payment profile ID.');
        }

        return self::BASE_DIRECTORY . '/' . $profileId;
    }
}
