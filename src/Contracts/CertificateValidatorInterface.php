<?php

declare(strict_types=1);

namespace Slyn9\SunatTestCertificates\Contracts;

interface CertificateValidatorInterface
{
    public function validate(CertificateInterface $certificate): void;

    public function isValid(CertificateInterface $certificate): bool;

    public function matchesPrivateKey(CertificateInterface $certificate): bool;
}
