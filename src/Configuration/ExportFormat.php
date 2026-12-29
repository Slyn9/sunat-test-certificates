<?php

declare(strict_types=1);

namespace Slyn9\SunatTestCertificates\Configuration;

enum ExportFormat: string
{
    case PEM = 'pem';
    case PFX = 'pfx';
    case CER = 'cer';
}
