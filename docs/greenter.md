# Integración con Greenter

Esta librería genera el material criptográfico; Greenter continúa siendo responsable de generar y firmar XML UBL, además de comunicarse con SUNAT.

## PEM para `See`

```php
use Greenter\See;
use Slyn9\SunatTestCertificates\Configuration\CertificateConfig;
use Slyn9\SunatTestCertificates\Infrastructure\OpenSslCertificateGenerator;
use Slyn9\SunatTestCertificates\Integration\GreenterCertificateAdapter;

$config = CertificateConfig::builder()
    ->ruc('20000000001')
    ->legalName('EMPRESA DE PRUEBA S.A.C.')
    ->commonName('SUNAT TEST CERTIFICATE')
    ->password($_ENV['CERTIFICATE_PASSWORD'])
    ->build();

$certificate = (new OpenSslCertificateGenerator())->generate($config);

$see = new See();
(new GreenterCertificateAdapter())->configure($see, $certificate);
```

Equivalentemente:

```php
$see->setCertificate($certificate->pem());
```

El PEM contiene la clave privada protegida y el certificado público. No se debe imprimir, registrar ni enviar a servicios externos.

## Firmar XML UBL 2.1

Si el comprobante ya fue construido por Greenter:

```php
$xmlSigned = $see->getXmlSigned($invoice);
file_put_contents(__DIR__ . '/var/signed.xml', $xmlSigned, LOCK_EX);
```

Para firmar XML existente directamente con `greenter/xmldsig`:

```php
use Greenter\XMLSecLibs\Sunat\SignedXml;

$signer = new SignedXml();
$signer->setCertificate($certificate->pem());
$xmlSigned = $signer->signXml($xml);
```

La factura, el XML UBL, las credenciales SOL y el envío a SUNAT están fuera del alcance de este paquete.

## PFX/P12

```php
use Slyn9\SunatTestCertificates\Configuration\ExportFormat;
use Slyn9\SunatTestCertificates\Configuration\ExportOptions;
use Slyn9\SunatTestCertificates\Infrastructure\OpenSslCertificateExporter;

$pfx = (new OpenSslCertificateExporter())->export(
    $certificate,
    ExportFormat::PFX,
    new ExportOptions(password: $_ENV['CERTIFICATE_PASSWORD'])
);
```

Greenter utiliza PEM para firmar. El PFX debe convertirse a PEM mediante las clases de `greenter/xmldsig` cuando sea necesario.
