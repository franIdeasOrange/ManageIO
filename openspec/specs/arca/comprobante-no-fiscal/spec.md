# arca/comprobante-no-fiscal Specification

## Purpose
Comprobante interno sin validez fiscal (tipo X): misma entity `comprobante`, bundle distinto, numeración local y ninguna llamada a WSFE.

## Requirements

### Requirement: Non-fiscal bundle
El sistema SHALL ofrecer el bundle `comprobante_no_fiscal` (etiqueta Comprobante no fiscal) para comprobantes internos sin validez ante ARCA.

#### Scenario: Alta no fiscal
- **WHEN** un operador crea un comprobante no fiscal
- **THEN** MUST poder cargar emisor, receptor, fechas, detalle, moneda e importes neto/total
- **AND** MUST NOT exigir tipo AFIP, punto de venta, desglose IVA ni campos de CAE

### Requirement: Never call WSFE
El bundle no fiscal SHALL NOT solicitar CAE ni consultar último autorizado en ARCA, ni en el alta ni al generar el comprobante.

#### Scenario: Guardado no fiscal
- **WHEN** un operador guarda un comprobante no fiscal
- **THEN** el sistema MUST NOT llamar a WSFEv1
- **AND** MUST NOT escribir CAE

#### Scenario: Generar comprobante no fiscal
- **WHEN** un operador genera un comprobante no fiscal aún sin número
- **THEN** el sistema MUST asignar numeración interna
- **AND** MUST NOT contactar ARCA

### Requirement: Internal sequence number
Si el comprobante no fiscal no tiene número, el sistema SHALL asignar el siguiente número de una secuencia local del sitio (no el de AFIP).

#### Scenario: Primer número
- **WHEN** se genera el primer comprobante no fiscal sin número
- **THEN** MUST recibir el siguiente valor de la secuencia interna
- **AND** ese número MUST quedar persistido en el campo de número de comprobante

#### Scenario: Concurrent saves
- **WHEN** dos comprobantes no fiscales se numeran a la vez
- **THEN** MUST recibir números distintos
- **AND** MUST NOT reutilizar un número ya asignado

### Requirement: Letter X and non-fiscal PDF
El PDF y la identificación visual del no fiscal SHALL presentarlo como comprobante no fiscal / letra X, sin QR de autorización ARCA.

#### Scenario: Impresión no fiscal
- **WHEN** un operador imprime un comprobante no fiscal
- **THEN** el PDF MUST indicar que no es fiscal
- **AND** MUST NOT incluir CAE ni QR de autorización AFIP
