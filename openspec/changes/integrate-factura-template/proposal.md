## Why

`arca_ws_template` existe en el paquete pero no está habilitado ni conectado al alta de comprobantes. Los operadores repiten los mismos datos (detalle, concepto, importes, receptor) en cada factura mensual; la copia mensual ayuda pero no cubre plantillas reutilizables editables desde admin.

## What Changes

- Habilitar `arca_ws_template` en ManageIO y exponer campos iniciales en la plantilla que mapeen a comprobante fiscal.
- En el formulario de comprobante fiscal, selector de plantilla activa + acción «Aplicar plantilla» que copia valores al formulario sin emitir WSFE.
- Servicio `FacturaTemplateApplicator` en el paquete: copia campos compartidos, omite CAE/número/resultado y asociados.
- Campos iniciales de plantilla (install config): detalle, concepto, condición de venta, rubro de servicio, fechas de servicio (inicio, fin, vencimiento de pago), importes neto/total y moneda (mismos machine names que comprobante donde aplique).

## Non-goals

- No emitir CAE al aplicar plantilla.
- No sustituir la copia mensual existente.
- No plantillas para comprobante no fiscal en v1.
- No Field UI libre sin campos base shipped (el operador puede agregar más después).
- No mover OpenSpec al repo del paquete.

## Capabilities

### New Capabilities

- `arca/factura-template`: entidad plantilla habilitada, campos base y aplicación a comprobante fiscal.

### Modified Capabilities

- `arca/comprobante`: el formulario fiscal SHALL permitir elegir y aplicar una plantilla activa sin disparar WSFE en ese paso.

## Impact

- Paquete `ideasorange/arca-ws`: módulo `arca_ws_template` (campos install, applicator, form alter, tests).
- ManageIO: habilitar módulo, `composer.lock` al release del paquete, posible `cex` de config si se exportan displays.
- Sin cambios WSFE, padrón ni catálogos AFIP.
