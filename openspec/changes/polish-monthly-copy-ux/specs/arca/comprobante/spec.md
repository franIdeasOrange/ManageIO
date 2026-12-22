## MODIFIED Requirements

### Requirement: Skip WSFE on copy and duplicate
Los flujos de copia mensual y de duplicar sin respuesta ARCA SHALL clonar el comprobante, limpiar CAE/número/resultado y omitir WSFE en ese guardado. La emisión SHALL ocurrir después, cuando el operador genere o guarde de nuevo sin omisión. En ManageIO, la acción masiva de duplicar MUST NOT estar expuesta por defecto en la vista de comprobantes; la recurrencia operativa SHALL ser copia mensual desde el listado.

#### Scenario: Copia mensual
- **WHEN** un operador crea la copia mensual de un comprobante fiscal emitido
- **THEN** el clon MUST nacer sin CAE ni número AFIP
- **AND** ese primer guardado MUST NOT llamar a WSFE
- **AND** MUST ofrecer un formulario reducido con fecha de comprobante, fechas de servicio, importe total y detalle para revisión

#### Scenario: Copia mensual no disponible sin emisión
- **WHEN** un comprobante fiscal no tiene CAE (borrador o rechazado sin autorizar)
- **THEN** el listado MUST NOT ofrecer copia mensual para esa fila
- **AND** MUST NOT permitir iniciar la ruta de copia mensual para ese comprobante

#### Scenario: Duplicar sin respuesta ARCA
- **WHEN** un operador duplica un comprobante fiscal omitiendo la respuesta ARCA mediante la acción prevista en el paquete
- **THEN** el clon MUST nacer sin CAE, resultado ni número
- **AND** ese guardado MUST NOT llamar a WSFE

#### Scenario: Duplicar oculto en listado ManageIO
- **WHEN** un operador usa la vista de comprobantes en ManageIO
- **THEN** MUST NOT ver la acción masiva «Duplicar comprobante (sin CAE…)» entre las acciones por defecto

## ADDED Requirements

### Requirement: Monthly copy date and period rules
Al preparar una copia mensual, el sistema SHALL calcular fechas y período en función de la **fecha de comprobante** del borrador (por defecto la fecha del día al abrir el formulario). El período de servicio MUST ser el mes calendario completo inmediatamente anterior a esa fecha. El detalle MUST actualizar o agregar la línea `PERIODO mm/yyyy` coherente con ese mes de servicio.

#### Scenario: Fecha comprobante hoy
- **WHEN** se abre copia mensual y la fecha de comprobante queda en el día actual
- **THEN** las fechas de servicio MUST ser del primer al último día del mes calendario anterior
- **AND** el texto de detalle MUST reflejar ese período en `PERIODO mm/yyyy`

#### Scenario: Operador cambia fecha de comprobante en el form reducido
- **WHEN** el operador modifica la fecha de comprobante en el formulario de copia mensual antes de guardar
- **THEN** el sistema MUST recalcular fechas de servicio como el mes completo anterior a la nueva fecha
- **AND** MUST actualizar el período en el detalle de forma coherente

#### Scenario: Revisión de importe
- **WHEN** el operador revisa el borrador de copia mensual
- **THEN** MUST poder ver y editar el importe total en el formulario reducido
- **AND** los demás datos del comprobante origen (receptor, tipo, IVA, etc.) MUST conservarse sin requerir reingreso

### Requirement: Monthly copy entry from comprobantes list
La copia mensual SHALL iniciarse desde el listado de comprobantes mediante un enlace o acción por fila etiquetada «Copia mensual». No se exige en v1 un acceso equivalente desde la vista canónica del comprobante.

#### Scenario: Enlace en listado
- **WHEN** un operador ve un comprobante emitido en `/comprobantes`
- **THEN** MUST ver la acción «Copia mensual» en esa fila
- **AND** al usarla MUST abrir el formulario reducido de copia mensual
