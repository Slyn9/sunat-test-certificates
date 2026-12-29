# Uso en Laravel

El núcleo no depende de Laravel. Esto permite reutilizarlo en RestApp, Farmacy y aplicaciones PHP independientes.

## Servicio en el contenedor

En un `ServiceProvider` de la aplicación:

```php
use Slyn9\SunatTestCertificates\Infrastructure\OpenSslCertificateExporter;
use Slyn9\SunatTestCertificates\Infrastructure\OpenSslCertificateGenerator;
use Slyn9\SunatTestCertificates\Infrastructure\OpenSslCertificateValidator;

$this->app->singleton(OpenSslCertificateGenerator::class);
$this->app->singleton(OpenSslCertificateExporter::class);
$this->app->singleton(OpenSslCertificateValidator::class);
```

Después, una clase de aplicación puede recibir el generador por inyección de dependencias:

```php
public function create(OpenSslCertificateGenerator $generator): void
{
    $certificate = $generator->generate(
        CertificateConfig::builder()
            ->ruc('20000000001')
            ->legalName('EMPRESA DE PRUEBA S.A.C.')
            ->commonName('SUNAT TEST CERTIFICATE')
            ->password(config('services.sunat_test_certificates.password'))
            ->build()
    );
}
```

La contraseña debe venir de `.env` o del gestor de secretos del entorno. No debe almacenarse en `config` versionado ni en la base de datos sin protección.
