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
$see->setCertificate((new GreenterCertificateAdapter())->certificatePem($certificate));
```

Greenter no permite indicar la contraseña de la clave privada. Por eso el adaptador entrega un PEM con la clave **sin cifrar**, que solo debe permanecer en memoria: no se debe guardar, imprimir, registrar ni enviar a servicios externos. `$certificate->pem()` y los archivos PEM exportados mantienen la clave cifrada, así que Greenter no puede firmar directamente con ellos.

## Firmar XML UBL 2.1

Si el comprobante ya fue construido por Greenter:

```php
$xmlSigned = $see->getXmlSigned($invoice);
file_put_contents(__DIR__ . '/var/signed.xml', $xmlSigned, LOCK_EX);
```

Para firmar XML existente directamente con `greenter/xmldsig`:

```php
use Greenter\XMLSecLibs\Sunat\SignedXml;
use Slyn9\SunatTestCertificates\Integration\GreenterCertificateAdapter;

$signer = new SignedXml();
$signer->setCertificate((new GreenterCertificateAdapter())->certificatePem($certificate));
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
