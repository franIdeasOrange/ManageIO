## ADDED Requirements

### Requirement: Bulk import fingerprint for non-fiscal comprobantes
Para importación masiva, la huella de negocio de un comprobante no fiscal SHALL considerar: emisor del lote, CUIT/documento receptor, fecha de comprobante e importe total (con la misma tolerancia que fiscal).

#### Scenario: Coincidencia con no fiscal numerado
- **WHEN** el preview de importación evalúa una fila no fiscal y existe un comprobante con número interno > 0 y la misma huella
- **THEN** el sistema MUST clasificar la fila como posible duplicado emitido

#### Scenario: Coincidencia con borrador sin número
- **WHEN** el preview evalúa una fila no fiscal y existe un comprobante sin número interno con la misma huella
- **THEN** el sistema MUST clasificar la fila como borrador incompleto reutilizable
