## ADDED Requirements

### Requirement: Template application on comprobante form
El formulario de comprobante fiscal SHALL incluir un selector de plantilla activa y una acción para aplicar sus valores al comprobante en edición, sin guardar ni emitir automáticamente.

#### Scenario: Aplicar sin guardar
- **WHEN** un operador aplica una plantilla en el formulario de comprobante
- **THEN** los campos del formulario MUST actualizarse con los valores de la plantilla
- **AND** el operador MUST poder revisar y guardar manualmente
- **AND** ese paso MUST NOT completar una solicitud WSFE
