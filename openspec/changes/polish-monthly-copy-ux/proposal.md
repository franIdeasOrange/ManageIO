## Why

La facturación mensual recurrente (mismo cliente, mismos importes, solo cambian fechas y período) ya está resuelta por **copia mensual**, pero compite en la UI con **duplicar comprobante** (peor para ese caso) y con **plantillas de factura** (innecesarias para este flujo). Hay que hacer obvio el camino bueno y quitar ruido.

## What Changes

- **Copia mensual como flujo principal** desde el listado de comprobantes (`/comprobantes`): acción visible «Copia mensual», solo para comprobantes **ya emitidos** (fiscal con CAE; no fiscal con número interno).
- **Ajuste de reglas de fechas y período**: la fecha de comprobante editable en el form reducido; el período de servicio = mes calendario completo **anterior** a esa fecha; actualizar `PERIODO mm/yyyy` en el detalle acorde.
- **Form reducido** enfocado en lo que el operador revisa: fecha comprobante, fechas de servicio, importe total y detalle (período en texto).
- **Quitar duplicar** del VBO en la vista ManageIO (el plugin puede quedar en el paquete, sin exposición por defecto).
- **Deshabilitar `arca_ws_template`** en ManageIO (módulo no usado para mensualidad).
- Release menor del paquete `ideasorange/arca-ws` si cambian preparer, acceso o vista optional.

## Capabilities

### New Capabilities

_(ninguna)_

### Modified Capabilities

- `arca/comprobante`: copia mensual como recurrencia principal; elegibilidad (solo emitidos); reglas de fechas/período; duplicar no expuesto por defecto en ManageIO.
- `arca/comprobante-no-fiscal`: copia mensual aplicable a no fiscales ya numerados.

## Non-goals

- Entrada a copia mensual desde la ficha canónica del comprobante (solo listado por ahora).
- Unificar guardar borrador + generar CAE/número en un solo paso.
- Eliminar el plugin de duplicar del paquete (solo ocultarlo en la UI default).
- Extender o mantener plantillas de factura (`arca_ws_template`).
- Filtros por cliente o «última factura de X» en el listado.

## Impact

- Paquete `ideasorange/arca-ws`: `ComprobanteMonthlyCopyPreparer`, acceso/ruta copia mensual, texto del form `monthly_copy`, vista optional del paquete.
- ManageIO: `config/sync/views.view.comprobantes.yml` (quitar VBO duplicar, visibilidad copia mensual), `drush pmu arca_ws_template`, posible `core.extension.yml` en cex.
- Specs: deltas en `arca/comprobante` y `arca/comprobante-no-fiscal`.
