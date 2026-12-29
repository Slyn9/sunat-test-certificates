<?php

declare(strict_types=1);

namespace Slyn9\SunatTestCertificates\Tests\Unit\Infrastructure;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use Slyn9\SunatTestCertificates\Configuration\CertificateConfig;
use Slyn9\SunatTestCertificates\Configuration\ExportFormat;
use Slyn9\SunatTestCertificates\Configuration\ExportOptions;
use Slyn9\SunatTestCertificates\Contracts\CertificateInterface;
use Slyn9\SunatTestCertificates\Infrastructure\OpenSslCertificateExporter;
use Slyn9\SunatTestCertificates\Infrastructure\OpenSslCertificateGenerator;
use Slyn9\SunatTestCertificates\Infrastructure\OpenSslCertificateValidator;
use Slyn9\SunatTestCertificates\Integration\GreenterCertificateAdapter;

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

    public function testItAppliesTheExactValidityAndKeepsAValidSelfSignature(): void
    {
        foreach ([['2020-01-15 10:20:30', '2049-12-31 23:59:59'], ['2026-01-01 00:00:00', '2055-06-01 12:00:00']] as [$from, $until]) {
            $from = new DateTimeImmutable($from, new DateTimeZone('America/Lima'));
            $until = new DateTimeImmutable($until, new DateTimeZone('UTC'));
            $certificate = $this->generate($from, $until);

            self::assertSame($from->getTimestamp(), $certificate->metadata()->validFrom->getTimestamp());
            self::assertSame($until->getTimestamp(), $certificate->metadata()->validUntil->getTimestamp());

            $publicPem = $certificate->publicCertificatePem();
            self::assertSame(1, openssl_x509_verify($publicPem, $publicPem));
        }
    }

    public function testCertificatesOutsideTheirValidityAreNotValid(): void
    {
        $validator = new OpenSslCertificateValidator();

        self::assertFalse($validator->isValid($this->generate(new DateTimeImmutable('+1 day'), new DateTimeImmutable('+2 days'))));
        self::assertFalse($validator->isValid($this->generate(new DateTimeImmutable('-2 days'), new DateTimeImmutable('-1 day'))));
    }

    public function testTheGreenterPemCanSignWithoutAPassword(): void
    {
        $certificate = $this->generate(new DateTimeImmutable('-1 day'), new DateTimeImmutable('+30 days'));
        $pem = (new GreenterCertificateAdapter())->certificatePem($certificate);

        self::assertStringNotContainsString('ENCRYPTED', $pem);
        self::assertTrue(openssl_sign('xml', $signature, $pem, OPENSSL_ALGO_SHA256));
        self::assertSame(1, openssl_verify('xml', $signature, $certificate->publicCertificatePem(), OPENSSL_ALGO_SHA256));
    }

    private function generate(DateTimeImmutable $from, DateTimeImmutable $until): CertificateInterface
    {
        return (new OpenSslCertificateGenerator())->generate(
            CertificateConfig::builder()
                ->ruc('20000000001')
                ->legalName('EMPRESA DE PRUEBA S.A.C.')
                ->commonName('SUNAT TEST CERTIFICATE')
                ->validFrom($from)
                ->validUntil($until)
                ->password('test-only-password')
                ->build(),
        );
    }
}
