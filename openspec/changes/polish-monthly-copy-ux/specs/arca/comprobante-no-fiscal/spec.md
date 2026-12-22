## ADDED Requirements

### Requirement: Monthly copy for issued non-fiscal comprobantes
Los comprobantes del bundle `comprobante_no_fiscal` que ya tienen número interno asignado SHALL poder usarse como origen de copia mensual desde el listado, con las mismas reglas de fechas, período en detalle y formulario reducido que los fiscales emitidos.

#### Scenario: Copia mensual no fiscal numerado
- **WHEN** un operador inicia copia mensual desde el listado sobre un comprobante no fiscal que ya tiene número interno
- **THEN** el clon MUST nacer sin número interno ni respuesta ARCA
- **AND** ese primer guardado MUST NOT llamar a WSFE ni reasignar número hasta que el operador genere el comprobante
- **AND** MUST ofrecer el formulario reducido para revisar fecha, servicio, importe y detalle

#### Scenario: Copia mensual no disponible sin número
- **WHEN** un comprobante no fiscal aún no tiene número interno
- **THEN** el listado MUST NOT ofrecer copia mensual para esa fila
