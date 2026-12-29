<?php

declare(strict_types=1);

namespace Slyn9\SunatTestCertificates\Infrastructure;

use OpenSSLAsymmetricKey;
use OpenSSLCertificateSigningRequest;
use Slyn9\SunatTestCertificates\Configuration\CertificateConfig;
use Slyn9\SunatTestCertificates\Contracts\CertificateGeneratorInterface;
use Slyn9\SunatTestCertificates\Contracts\CertificateInterface;
use Slyn9\SunatTestCertificates\Exceptions\CertificateGenerationException;

final class OpenSslCertificateGenerator implements CertificateGeneratorInterface
{
    public function generate(CertificateConfig $config): CertificateInterface
    {
        $opensslOptions = $this->opensslOptions($config);
        $key = openssl_pkey_new($opensslOptions);

        if (!$key instanceof OpenSSLAsymmetricKey) {
            throw new CertificateGenerationException('No se pudo generar la clave privada.');
        }

        $subject = [
            'countryName' => 'PE',
            'stateOrProvinceName' => 'LIMA',
            'localityName' => 'LIMA',
            'organizationName' => $config->legalName,
            'organizationalUnitName' => 'DESARROLLO Y PRUEBAS - NO PRODUCCION',
            'commonName' => $config->commonName,
            'serialNumber' => $config->ruc,
        ];

        $csr = openssl_csr_new($subject, $key, $opensslOptions);

        if (!$csr instanceof OpenSSLCertificateSigningRequest) {
            throw new CertificateGenerationException('No se pudo generar la solicitud del certificado.');
        }

        // The validity set here is provisional: the exact dates are applied below.
        $certificate = openssl_csr_sign($csr, null, $key, 1, $opensslOptions, random_int(1, PHP_INT_MAX));

        if ($certificate === false) {
            throw new CertificateGenerationException('No se pudo firmar el certificado autofirmado.');
        }

        $privateKeyPem = '';
        if (!openssl_pkey_export($key, $privateKeyPem, $config->password, [
            'encrypt_key_cipher' => OPENSSL_CIPHER_AES_256_CBC,
        ] + OpenSslConfig::options())) {
            throw new CertificateGenerationException('No se pudo proteger la clave privada.');
        }

        $certificatePem = '';
        if (!openssl_x509_export($certificate, $certificatePem)) {
            throw new CertificateGenerationException('No se pudo exportar el certificado público.');
        }

        $certificatePem = (new CertificateValidityRewriter())->rewrite(
            $certificatePem,
            $config->validFrom,
            $config->validUntil,
            $key,
        );

        return new GeneratedCertificate($privateKeyPem . $certificatePem, $certificatePem, $config->password);
    }

    /** @return array<string, int|string> */
    private function opensslOptions(CertificateConfig $config): array
    {
        return [
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
            'private_key_bits' => $config->keySize,
            'digest_alg' => 'sha256',
        ] + OpenSslConfig::options();
    }
}
