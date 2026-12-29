# SUNAT Test Certificates

Librería PHP para generar y administrar certificados autofirmados destinados exclusivamente a pruebas de facturación electrónica con SUNAT y Greenter.

## Estado

La estructura base, generación OpenSSL, exportación PEM/PFX/CER y validación criptográfica están implementadas.

## Requisitos

- PHP 8.2 o superior
- Extensión `openssl`

## Instalación durante desarrollo

```bash
composer install
```

## Configuración base

```php
use Slyn9\SunatTestCertificates\Configuration\CertificateConfig;

$config = CertificateConfig::builder()
    ->ruc('20000000001')
    ->legalName('EMPRESA DE PRUEBA S.A.C.')
    ->commonName('SUNAT TEST CERTIFICATE')
    ->password($password)
    ->build();
```

La contraseña debe proporcionarse explícitamente; el paquete no tiene contraseñas predeterminadas.

La vigencia se define con `validFrom()` y `validUntil()`, y se aplica con precisión de segundos. Si no se indican, el certificado vale desde el momento de su creación y durante un año.

En Windows, PHP debe poder localizar un archivo `openssl.cnf`. Puede establecerse mediante la variable de entorno `OPENSSL_CONF`; el generador también busca el archivo estándar relativo a `PHP_BINARY`.

## Documentación

- [Uso desde PHP](docs/php.md)
- [Integración con Greenter](docs/greenter.md)
- [Integración con Laravel](docs/laravel.md)
- [Compatibilidad y limitaciones](docs/compatibility.md)

## Seguridad

Los certificados generados son autofirmados y no son certificados oficiales reconocidos por SUNAT. Nunca deben usarse para producción. El repositorio ignora los formatos que pueden contener claves privadas.

## Licencia

Distribuido bajo la licencia [MIT](LICENSE).
