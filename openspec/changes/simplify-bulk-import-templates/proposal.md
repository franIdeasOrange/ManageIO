## Why

La importación masiva v1 funciona, pero la plantilla Excel exige códigos AFIP (`doc_tipo`, `iva_id`, `concepto`, etc.) que el operador no conoce. La ayuda en pantalla alivia el problema pero no lo resuelve: sigue siendo fácil equivocarse y el Excel tiene columnas que en muchos casos quedan vacías según el tipo de comprobante.

En la práctica los lotes son **homogéneos** (un mes de Factura B, otro de Factura C, etc.) y **no hace falta mezclar tipos en un mismo archivo**.

## What Changes

- **Plantillas separadas por familia** de comprobante, descargables desde la pantalla de importación:
  - Factura con IVA (A o B — mismo layout; el tipo se elige al subir).
  - Factura C.
  - No fiscal.
- **Un archivo = un tipo de lote**; sin columna `tipo` en el Excel.
- **Dropdowns en Excel** (validación de datos) para catálogos aplicables a cada plantilla, generados desde la taxonomía del sitio al descargar.
- **Columnas mínimas** orientadas al operador: CUIT, detalle, importe, fecha (+ alícuota en plantilla con IVA).
- **Defaults en el formulario de upload**: concepto, moneda, y opción padrón (ya existente).
- **Inferencias en el parser**: `doc_tipo` desde longitud del CUIT; neto/IVA desde importe + alícuota en plantilla A/B; fechas de servicio opcionales con default desde la fecha del comprobante.
- El parser MUST aceptar **etiquetas legibles** del dropdown además del código AFIP interno.

## Capabilities

### New Capabilities

_(ninguna — se extiende la capability existente)_

### Modified Capabilities

- `arca/bulk-comprobante-import`: plantillas múltiples, dropdowns Excel, columnas simplificadas, inferencias y selector de familia en upload.
- `arca/comprobante`: importación masiva de Factura A y C además de B (según plantilla elegida).

## Non-goals

- Mezclar Factura B, C y no fiscal en un mismo archivo Excel.
- NC/ND en importación masiva.
- Import desde CSV u otros formatos.
- Editar plantillas custom por el operador (solo las generadas por el sistema).
- Sustituir la plantilla v1 genérica de inmediato sin periodo de convivencia (ver design).

## Impact

- Paquete `ideasorange/arca-ws` (`arca_ws_comprobante`): generador multi-plantilla con PhpSpreadsheet (dropdowns + hoja Catálogos), parser por familia, resolver de etiquetas, formulario upload con selector de tipo y defaults.
- Change dependiente de `bulk-comprobante-excel-import` (flujo preview/batch ya implementado).
- Sin cambios de config Drupal obligatorios en ManageIO salvo permisos/menú ya existentes.
