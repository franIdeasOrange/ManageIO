## ADDED Requirements

### Requirement: Bulk import Factura A
El sistema SHALL permitir importación masiva de Factura A (CbteTipo 1) usando la misma plantilla Excel que Factura B (`fiscal_ab`), diferenciando el tipo solo por la selección en el formulario de upload.

#### Scenario: Upload como Factura A
- **WHEN** el operador elige Factura A, sube plantilla `fiscal_ab` y confirma el lote
- **THEN** cada comprobante MUST emitirse con CbteTipo 1
- **AND** MUST validar compatibilidad receptor/emisor según reglas clase A antes de solicitar CAE

#### Scenario: Receptor incompatible con Factura A
- **WHEN** una fila de lote Factura A tiene receptor con condición IVA no permitida para clase A
- **THEN** el preview MUST marcar error bloqueante en esa fila

### Requirement: Bulk import Factura C
El sistema SHALL permitir importación masiva de Factura C (CbteTipo 11) con plantilla dedicada sin desglose de IVA en el Excel.

#### Scenario: Emisión Factura C desde import
- **WHEN** el operador confirma un lote `fiscal_c` válido
- **THEN** cada comprobante MUST guardarse con ImpNeto = ImpTotal e ImpIVA = 0
- **AND** la solicitud WSFE MUST usar la ruta sin desglose de IVA (CbteTipo 11)
