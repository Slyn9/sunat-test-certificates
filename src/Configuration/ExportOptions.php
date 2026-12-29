<?php

declare(strict_types=1);

namespace Slyn9\SunatTestCertificates\Configuration;

final readonly class ExportOptions
{
    public function __construct(
        public ?string $password = null,
        public bool $overwrite = false,
        public ?string $friendlyName = null,
    ) {
    }
}
