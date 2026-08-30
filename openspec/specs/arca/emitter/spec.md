# arca/emitter Specification

## Purpose
Emisor fiscal configurable del paquete ARCA WS: CUIT, datos de facturación y certificados por ambiente, sin versionar secretos en el paquete Composer.

## Requirements

### Requirement: Emitter as site configuration
El sistema SHALL representar cada emisor fiscal como configuración del sitio (no como contenido del paquete). Un sitio MAY tener uno o más emisores. El paquete Composer MUST NOT publicar emisores, certificados ni passphrases.

#### Scenario: Emisor del sitio
- **WHEN** un operador da de alta un emisor
- **THEN** el sistema MUST persistirlo en la configuración del sitio
- **AND** MUST NOT requerir que ese emisor venga en el paquete `ideasorange/arca-ws`

#### Scenario: Referencia desde un comprobante
- **WHEN** se crea un comprobante
- **THEN** MUST poder asociarse a un emisor existente del sitio

### Requirement: Emitter identity data
Cada emisor SHALL tener un identificador, una etiqueta, un CUIT emisor y MAY incluir domicilio fiscal, ingresos brutos y condición IVA.

#### Scenario: CUIT obligatorio
- **WHEN** se guarda un emisor sin CUIT
- **THEN** el sistema MUST rechazar el guardado o exigir el CUIT
- **AND** MUST NOT emitir comprobantes fiscales con un emisor sin CUIT

### Requirement: Certificates as filesystem paths per environment
Cada emisor SHALL declarar, por ambiente (homologación y producción), la ruta al certificado y a la clave privada. Esas rutas SHALL apuntar a archivos privados del sitio, no a config exportable con secretos.

#### Scenario: Emisión en el ambiente activo
- **WHEN** el sistema autentica WSAA para un emisor
- **THEN** MUST usar el certificado y la clave del ambiente actualmente configurado
- **AND** MUST NOT usar el par del otro ambiente

#### Scenario: Certificados ausentes
- **WHEN** faltan el certificado o la clave del ambiente activo
- **THEN** la autenticación WSAA MUST fallar de forma visible
- **AND** MUST NOT emitir un CAE
