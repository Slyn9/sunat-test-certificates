<?php

declare(strict_types=1);

namespace Slyn9\SunatTestCertificates\Tests\Unit\Configuration;

use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Slyn9\SunatTestCertificates\Configuration\CertificateConfig;
use Slyn9\SunatTestCertificates\Configuration\KeyType;

final class CertificateConfigTest extends TestCase
{
    public function testItBuildsAnImmutableConfiguration(): void
    {
        $config = CertificateConfig::builder()
            ->ruc('20000000001')
            ->legalName('EMPRESA DE PRUEBA S.A.C.')
            ->commonName('SUNAT TEST CERTIFICATE')
            ->validFrom(new DateTimeImmutable('2026-01-01'))
            ->validUntil(new DateTimeImmutable('2027-01-01'))
            ->keyType(KeyType::RSA)
            ->keySize(2048)
            ->password('local-only-password')
            ->build();

        self::assertSame('20000000001', $config->ruc);
        self::assertSame(2048, $config->keySize);
        self::assertSame(KeyType::RSA, $config->keyType);
    }

    public function testItRejectsAnInvalidRuc(): void
    {
        $this->expectException(InvalidArgumentException::class);

        CertificateConfig::builder()
            ->ruc('123')
            ->legalName('Test')
            ->commonName('Test')
            ->password('secret')
            ->build();
    }
}
