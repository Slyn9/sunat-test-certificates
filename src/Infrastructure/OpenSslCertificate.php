<?php

declare(strict_types=1);

namespace Slyn9\SunatTestCertificates\Infrastructure;

use DateTimeImmutable;
use OpenSSLCertificate;
use Slyn9\SunatTestCertificates\Contracts\CertificateInterface;
use Slyn9\SunatTestCertificates\Exceptions\CertificateValidationException;
use Slyn9\SunatTestCertificates\ValueObjects\CertificateMetadata;

final class GeneratedCertificate implements CertificateInterface
{
    private readonly CertificateMetadata $metadata;

    public function __construct(
        private readonly string $pem,
        private readonly string $publicCertificatePem,
        private readonly string $password,
    ) {
        $certificate = openssl_x509_read($this->publicCertificatePem);
        if (!$certificate instanceof OpenSSLCertificate) {
            throw new CertificateValidationException('El certificado generado no es legible.');
        }

        $parsed = openssl_x509_parse($certificate);
        $publicKey = openssl_pkey_get_public($certificate);
        $details = $publicKey === false ? false : openssl_pkey_get_details($publicKey);

        if (!is_array($parsed) || !is_array($details)) {
            throw new CertificateValidationException('No se pudo leer la información del certificado generado.');
        }

        $this->metadata = new CertificateMetadata(
            subject: $this->formatName($parsed['subject'] ?? []),
            issuer: $this->formatName($parsed['issuer'] ?? []),
            serialNumber: (string) ($parsed['serialNumber'] ?? ''),
            validFrom: (new DateTimeImmutable())->setTimestamp((int) ($parsed['validFrom_time_t'] ?? 0)),
            validUntil: (new DateTimeImmutable())->setTimestamp((int) ($parsed['validTo_time_t'] ?? 0)),
            publicKeyAlgorithm: (string) ($details['type'] ?? 'unknown'),
            publicKeyBits: (int) ($details['bits'] ?? 0),
            fingerprint: openssl_x509_fingerprint($certificate, 'sha256'),
        );
    }

    public function pem(): string { return $this->pem; }

    public function publicCertificatePem(): string { return $this->publicCertificatePem; }

    public function password(): string { return $this->password; }

    public function metadata(): CertificateMetadata { return $this->metadata; }

    private function formatName(array $name): string
    {
        return implode(', ', array_map(
            static fn (string $key, mixed $value): string => $key . '=' . (string) $value,
            array_keys($name),
            array_values($name),
        ));
    }
}
