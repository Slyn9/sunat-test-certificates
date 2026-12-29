<?php

declare(strict_types=1);

namespace Slyn9\SunatTestCertificates\Infrastructure;

use DateTimeImmutable;
use OpenSSLCertificate;
use Slyn9\SunatTestCertificates\Contracts\CertificateInterface;
use Slyn9\SunatTestCertificates\Contracts\CertificateValidatorInterface;
use Slyn9\SunatTestCertificates\Exceptions\CertificateValidationException;

final class OpenSslCertificateValidator implements CertificateValidatorInterface
{
    public function validate(CertificateInterface $certificate): void
    {
        if (!$this->isValid($certificate)) {
            throw new CertificateValidationException('El certificado no es válido o no está vigente.');
        }

        if (!$this->matchesPrivateKey($certificate)) {
            throw new CertificateValidationException('La clave privada no corresponde al certificado público.');
        }
    }

    public function isValid(CertificateInterface $certificate): bool
    {
        if (!$certificate instanceof GeneratedCertificate) {
            return false;
        }

        $x509 = openssl_x509_read($certificate->publicCertificatePem());
        if (!$x509 instanceof OpenSSLCertificate) {
            return false;
        }

        $parsed = openssl_x509_parse($x509);
        if (!is_array($parsed)) {
            return false;
        }

        $now = time();
        return (int) ($parsed['validFrom_time_t'] ?? PHP_INT_MAX) <= $now
            && (int) ($parsed['validTo_time_t'] ?? 0) >= $now;
    }

    public function matchesPrivateKey(CertificateInterface $certificate): bool
    {
        if (!$certificate instanceof GeneratedCertificate) {
            return false;
        }

        $x509 = openssl_x509_read($certificate->publicCertificatePem());
        $privateKey = openssl_pkey_get_private($certificate->pem(), $certificate->password());
        if (!$x509 instanceof OpenSSLCertificate || $privateKey === false) {
            return false;
        }

        $publicKey = openssl_pkey_get_public($x509);
        if ($publicKey === false) {
            return false;
        }

        $privateDetails = openssl_pkey_get_details($privateKey);
        $publicDetails = openssl_pkey_get_details($publicKey);
        if (!is_array($privateDetails) || !is_array($publicDetails)) {
            return false;
        }

        return hash_equals(
            (string) ($privateDetails['key'] ?? ''),
            (string) ($publicDetails['key'] ?? ''),
        );
    }
}
