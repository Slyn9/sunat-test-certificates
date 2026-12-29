<?php

declare(strict_types=1);

namespace Slyn9\SunatTestCertificates\Contracts;

use Slyn9\SunatTestCertificates\Configuration\CertificateConfig;

interface CertificateGeneratorInterface
{
    public function generate(CertificateConfig $config): CertificateInterface;
}
