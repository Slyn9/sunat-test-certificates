<?php

declare(strict_types=1);

namespace Slyn9\SunatTestCertificates\Integration;

use Slyn9\SunatTestCertificates\Contracts\CertificateInterface;

/**
 * Boundary adapter for Greenter. It deliberately does not depend on Greenter.
 */
final class GreenterCertificateAdapter
{
    public function certificatePem(CertificateInterface $certificate): string
    {
        return $certificate->pem();
    }

    /**
     * Applies the generated certificate to a Greenter See-like object.
     * The object is intentionally untyped to keep Greenter optional.
     */
    public function configure(object $see, CertificateInterface $certificate): object
    {
        if (!method_exists($see, 'setCertificate')) {
            throw new \InvalidArgumentException('El objeto Greenter debe exponer setCertificate().');
        }

        $see->setCertificate($this->certificatePem($certificate));

        return $see;
    }
}
