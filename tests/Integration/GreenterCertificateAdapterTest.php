<?php

declare(strict_types=1);

namespace Slyn9\SunatTestCertificates\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Slyn9\SunatTestCertificates\Integration\GreenterCertificateAdapter;

final class GreenterCertificateAdapterTest extends TestCase
{
    public function testItConfiguresAnObjectUsingGreenterCertificateApi(): void
    {
        $see = new class {
            public string $certificate = '';

            public function setCertificate(string $certificate): void
            {
                $this->certificate = $certificate;
            }
        };

        $certificate = new class implements \Slyn9\SunatTestCertificates\Contracts\CertificateInterface {
            public function pem(): string { return "PRIVATE KEY\nCERTIFICATE"; }
            public function publicCertificatePem(): string { return 'CERTIFICATE'; }
            public function metadata(): \Slyn9\SunatTestCertificates\ValueObjects\CertificateMetadata { throw new \LogicException(); }
        };

        (new GreenterCertificateAdapter())->configure($see, $certificate);

        self::assertSame("PRIVATE KEY\nCERTIFICATE", $see->certificate);
    }
}
