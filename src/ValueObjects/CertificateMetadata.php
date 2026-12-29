<?php

declare(strict_types=1);

namespace Slyn9\SunatTestCertificates\ValueObjects;

use DateTimeImmutable;

final readonly class CertificateMetadata
{
    public function __construct(
        public string $subject,
        public string $issuer,
        public string $serialNumber,
        public DateTimeImmutable $validFrom,
        public DateTimeImmutable $validUntil,
        public string $publicKeyAlgorithm,
        public int $publicKeyBits,
        public string $fingerprint,
    ) {
    }
}
