## Purpose

Plantillas de factura reutilizables (`factura_template`) del paquete ARCA WS: catálogo administrable y aplicación de valores al alta de comprobantes fiscales.

## ADDED Requirements

### Requirement: Factura template entity enabled
El sitio SHALL poder habilitar el submódulo `arca_ws_template` con al menos un tipo de plantilla (`default`) y campos configurables para datos de facturación recurrentes.

#### Scenario: Módulo habilitado
- **WHEN** un administrador habilita `arca_ws_template`
- **THEN** MUST existir el bundle `default` de `factura_template`
- **AND** MUST poder crear plantillas activas desde `/admin/content/factura-template`

### Requirement: Template stores reusable comprobante field values
Una plantilla activa SHALL poder guardar valores para campos compartidos con el comprobante fiscal: detalle, concepto, condición de venta, rubro de servicio, fechas de período de servicio y vencimiento de pago, importes neto/total y moneda.

#### Scenario: Alta de plantilla con datos
- **WHEN** un operador crea una plantilla activa con detalle, concepto y rubro de servicio
- **THEN** esos valores MUST persistirse en la entidad `factura_template`
- **AND** MUST poder editarse sin afectar comprobantes ya emitidos

#### Scenario: Plantilla con período de servicio
- **WHEN** una plantilla define fechas de inicio/fin de servicio y vencimiento de pago
- **THEN** al aplicarla MUST copiar esas fechas al comprobante fiscal
- **AND** MUST respetar la visibilidad del formulario según concepto Servicios (AFIP 2 o 3)

### Requirement: Apply template to fiscal comprobante form
Desde el formulario de alta/edición de un comprobante fiscal, el operador SHALL poder elegir una plantilla activa y aplicarla al formulario. Esa acción MUST copiar los valores mapeados al comprobante en edición y MUST NOT solicitar CAE ni modificar número/CAE existentes.

#### Scenario: Aplicar plantilla en comprobante nuevo
- **WHEN** un operador elige una plantilla activa y confirma aplicar en un comprobante sin CAE
- **THEN** el formulario MUST rellenar los campos mapeados desde la plantilla
- **AND** MUST NOT disparar emisión WSFE en ese paso
- **AND** MUST NOT copiar CAE, número, resultado ni comprobantes asociados desde la plantilla

#### Scenario: Plantilla inactiva
- **WHEN** una plantilla tiene estado inactivo
- **THEN** MUST NOT aparecer en el selector de aplicación del comprobante

#### Scenario: Comprobante con CAE
- **WHEN** el comprobante ya tiene CAE
- **THEN** el sistema MUST NOT ofrecer aplicar plantilla (o MUST rechazar la acción con mensaje claro)
