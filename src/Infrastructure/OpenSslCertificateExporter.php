<?php

declare(strict_types=1);

namespace Slyn9\SunatTestCertificates\Infrastructure;

use OpenSSLCertificate;
use Slyn9\SunatTestCertificates\Configuration\ExportFormat;
use Slyn9\SunatTestCertificates\Configuration\ExportOptions;
use Slyn9\SunatTestCertificates\Contracts\CertificateExporterInterface;
use Slyn9\SunatTestCertificates\Contracts\CertificateInterface;
use Slyn9\SunatTestCertificates\Exceptions\CertificateExportException;

final class OpenSslCertificateExporter implements CertificateExporterInterface
{
    public function export(CertificateInterface $certificate, ExportFormat $format, ?ExportOptions $options = null): string
    {
        $options ??= new ExportOptions();

        return match ($format) {
            ExportFormat::PEM => $certificate->pem(),
            ExportFormat::CER => $certificate->publicCertificatePem(),
            ExportFormat::PFX => $this->exportPfx($certificate, $options),
        };
    }

    public function exportToFile(CertificateInterface $certificate, ExportFormat $format, string $path, ?ExportOptions $options = null): void
    {
        $options ??= new ExportOptions();
        if (is_file($path) && !$options->overwrite) {
            throw new CertificateExportException('El archivo de destino ya existe.');
        }

        $bytes = $this->export($certificate, $format, $options);
        if (file_put_contents($path, $bytes, LOCK_EX) === false) {
            throw new CertificateExportException('No se pudo escribir el archivo de destino.');
        }

        @chmod($path, 0600);
    }

    private function exportPfx(CertificateInterface $certificate, ExportOptions $options): string
    {
        if (!$certificate instanceof GeneratedCertificate) {
            throw new CertificateExportException('El exportador OpenSSL requiere un certificado generado por OpenSSL.');
        }

        $password = $options->password ?? $certificate->password();
        if ($password === '') {
            throw new CertificateExportException('La contraseña del PFX es obligatoria.');
        }

        $x509 = openssl_x509_read($certificate->publicCertificatePem());
        $privateKey = openssl_pkey_get_private($certificate->pem(), $certificate->password());
        if (!$x509 instanceof OpenSSLCertificate || $privateKey === false) {
            throw new CertificateExportException('No se pudo abrir el material criptográfico para crear el PFX.');
        }

        $output = '';
        $exported = openssl_pkcs12_export($x509, $output, $privateKey, $password, array_filter([
            'friendly_name' => $options->friendlyName,
        ]));

        if (!$exported) {
            throw new CertificateExportException('No se pudo exportar el certificado a PFX.');
        }

        return $output;
    }
}
