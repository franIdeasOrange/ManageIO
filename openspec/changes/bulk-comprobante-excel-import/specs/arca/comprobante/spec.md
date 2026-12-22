## ADDED Requirements

### Requirement: Bulk import fingerprint for fiscal comprobantes
Para importación masiva, la huella de negocio de un comprobante fiscal SHALL considerar: emisor del lote, punto de venta del lote, CbteTipo, CUIT/documento receptor, fecha de comprobante e importe total (con tolerancia de centavos documentada en design).

#### Scenario: Coincidencia con factura emitida
- **WHEN** el preview de importación evalúa una fila fiscal y existe un comprobante con CAE y la misma huella
- **THEN** el sistema MUST clasificar la fila como posible duplicado emitido

#### Scenario: Coincidencia con borrador sin CAE
- **WHEN** el preview evalúa una fila fiscal y existe un comprobante sin CAE con la misma huella
- **THEN** el sistema MUST clasificar la fila como borrador incompleto reutilizable
