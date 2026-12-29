<?php

declare(strict_types=1);

namespace Slyn9\SunatTestCertificates\Contracts;

use Slyn9\SunatTestCertificates\Configuration\ExportOptions;
use Slyn9\SunatTestCertificates\Configuration\ExportFormat;

interface CertificateExporterInterface
{
    public function export(
        CertificateInterface $certificate,
        ExportFormat $format,
        ?ExportOptions $options = null
    ): string;

    public function exportToFile(
        CertificateInterface $certificate,
        ExportFormat $format,
        string $path,
        ?ExportOptions $options = null
    ): void;
}
