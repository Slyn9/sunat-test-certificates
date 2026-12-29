<?php

declare(strict_types=1);

namespace Slyn9\SunatTestCertificates\Tests\Unit\Infrastructure;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Slyn9\SunatTestCertificates\Configuration\CertificateConfig;
use Slyn9\SunatTestCertificates\Configuration\ExportFormat;
use Slyn9\SunatTestCertificates\Configuration\ExportOptions;
use Slyn9\SunatTestCertificates\Infrastructure\OpenSslCertificateExporter;
use Slyn9\SunatTestCertificates\Infrastructure\OpenSslCertificateGenerator;
use Slyn9\SunatTestCertificates\Infrastructure\OpenSslCertificateValidator;

final class OpenSslCertificateTest extends TestCase
{
    public function testItGeneratesValidPemAndPfxMaterial(): void
    {
        $config = CertificateConfig::builder()
            ->ruc('20000000001')
            ->legalName('EMPRESA DE PRUEBA S.A.C.')
            ->commonName('SUNAT TEST CERTIFICATE')
            ->validFrom(new DateTimeImmutable('-1 day'))
            ->validUntil(new DateTimeImmutable('+30 days'))
            ->password('test-only-password')
            ->build();

        $certificate = (new OpenSslCertificateGenerator())->generate($config);
        $validator = new OpenSslCertificateValidator();
        $exporter = new OpenSslCertificateExporter();

        self::assertTrue($validator->isValid($certificate));
        self::assertTrue($validator->matchesPrivateKey($certificate));
        self::assertStringContainsString('BEGIN ENCRYPTED PRIVATE KEY', $certificate->pem());
        self::assertStringContainsString('BEGIN CERTIFICATE', $certificate->publicCertificatePem());
        self::assertNotSame('', $exporter->export($certificate, ExportFormat::PFX, new ExportOptions('pfx-password')));
        self::assertSame($certificate->publicCertificatePem(), $exporter->export($certificate, ExportFormat::CER));
    }
}
