<?php

declare(strict_types=1);

namespace Slyn9\SunatTestCertificates\Infrastructure;

use DateTimeImmutable;
use OpenSSLAsymmetricKey;
use Slyn9\SunatTestCertificates\Configuration\CertificateConfig;
use Slyn9\SunatTestCertificates\Contracts\CertificateGeneratorInterface;
use Slyn9\SunatTestCertificates\Contracts\CertificateInterface;
use Slyn9\SunatTestCertificates\Exceptions\CertificateGenerationException;

final class OpenSslCertificateGenerator implements CertificateGeneratorInterface
{
    public function generate(CertificateConfig $config): CertificateInterface
    {
        if ($config->validFrom > new DateTimeImmutable()) {
            throw new CertificateGenerationException('La fecha de inicio no puede estar en el futuro con la API OpenSSL de PHP.');
        }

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

        if ($csr === false) {
            throw new CertificateGenerationException('No se pudo generar la solicitud del certificado.');
        }

        $days = max(1, (int) ceil((($config->validUntil->getTimestamp() - time()) / 86400)));
        $certificate = openssl_csr_sign($csr, null, $key, $days, [
            'digest_alg' => 'sha256',
        ], random_int(1, PHP_INT_MAX));

        if ($certificate === false) {
            throw new CertificateGenerationException('No se pudo firmar el certificado autofirmado.');
        }

        $privateKeyPem = '';
        if (!openssl_pkey_export($key, $privateKeyPem, $config->password, [
            'cipher_algo' => 'aes-256-cbc',
        ])) {
            throw new CertificateGenerationException('No se pudo proteger la clave privada.');
        }

        $certificatePem = '';
        if (!openssl_x509_export($certificate, $certificatePem)) {
            throw new CertificateGenerationException('No se pudo exportar el certificado público.');
        }

        return new GeneratedCertificate($privateKeyPem . $certificatePem, $certificatePem, $config->password);
    }

    /** @return array<string, int|string> */
    private function opensslOptions(CertificateConfig $config): array
    {
        $options = [
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
            'private_key_bits' => $config->keySize,
            'digest_alg' => 'sha256',
        ];

        $configuredPath = getenv('OPENSSL_CONF');
        $candidates = array_filter([
            $configuredPath !== false ? $configuredPath : null,
            dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'openssl.cnf',
            dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'openssl.cnf',
        ]);

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                $options['config'] = $candidate;
                break;
            }
        }

        return $options;
    }
}
