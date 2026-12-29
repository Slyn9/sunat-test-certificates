# Compatibilidad

| Componente | Requisito |
|---|---|
| Núcleo | PHP 8.2+ |
| Criptografía | Extensión `openssl` |
| Greenter actual | Greenter compatible con PHP 8.2 y `greenter/xmldsig:^6.0` |
| Laravel | Laravel no es obligatorio; se integra mediante el contenedor de la aplicación |
| Sistemas operativos | Windows y Linux con OpenSSL correctamente configurado |

La extensión `soap` solo es necesaria para el envío SOAP de Greenter, no para generar certificados. La extensión `dom` es necesaria para las operaciones XML de `greenter/xmldsig`, no para la generación del certificado.

## Limitaciones

- Un certificado autofirmado no es emitido por una autoridad certificadora.
- No prueba la titularidad del RUC.
- No debe utilizarse para producción ni para documentos destinados a SUNAT.
- La firma de XML y la validación normativa del comprobante pertenecen a Greenter.
