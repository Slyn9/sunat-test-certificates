# Uso desde PHP independiente

Instalación:

```bash
composer require slyn9/sunat-test-certificates
```

Generación y exportación:

```php
require __DIR__ . '/vendor/autoload.php';

use Slyn9\SunatTestCertificates\Configuration\CertificateConfig;
use Slyn9\SunatTestCertificates\Configuration\ExportFormat;
use Slyn9\SunatTestCertificates\Configuration\ExportOptions;
use Slyn9\SunatTestCertificates\Infrastructure\OpenSslCertificateExporter;
use Slyn9\SunatTestCertificates\Infrastructure\OpenSslCertificateGenerator;
use Slyn9\SunatTestCertificates\Infrastructure\OpenSslCertificateValidator;

$certificate = (new OpenSslCertificateGenerator())->generate(
    CertificateConfig::builder()
        ->ruc('20000000001')
        ->legalName('EMPRESA DE PRUEBA S.A.C.')
        ->commonName('SUNAT TEST CERTIFICATE')
        ->password($_ENV['CERTIFICATE_PASSWORD'])
        ->build()
);

$validator = new OpenSslCertificateValidator();
$validator->validate($certificate);

$exporter = new OpenSslCertificateExporter();
$exporter->exportToFile($certificate, ExportFormat::PEM, __DIR__ . '/storage/test-certificate.pem');
$exporter->exportToFile(
    $certificate,
    ExportFormat::PFX,
    __DIR__ . '/storage/test-certificate.pfx',
    new ExportOptions(password: $_ENV['CERTIFICATE_PASSWORD'])
);

$metadata = $certificate->metadata();
echo $metadata->fingerprint;
```

Usa un directorio fuera del control de versiones para los archivos generados.
