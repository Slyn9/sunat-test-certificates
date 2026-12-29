<?php

declare(strict_types=1);

namespace Slyn9\SunatTestCertificates\Contracts;

use Slyn9\SunatTestCertificates\ValueObjects\CertificateMetadata;

interface CertificateInterface
{
    /** PEM containing the private key and certificate, suitable for Greenter. */
    public function pem(): string;

    /** Public certificate only, represented as PEM. */
    public function publicCertificatePem(): string;

    public function metadata(): CertificateMetadata;
}
