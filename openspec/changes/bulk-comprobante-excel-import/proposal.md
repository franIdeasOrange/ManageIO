## Why

Hoy cada comprobante se carga de a uno (alta manual o copia mensual). Cuando hay muchos clientes distintos en un mismo cierre (p. ej. fin de mes), el operador necesita un **lote desde Excel** con plantilla fija, validación previa y emisión controlada fila a fila.

## What Changes

- Nueva pantalla admin **Importación masiva de comprobantes**: subir `.xlsx`, elegir **emisor** y **punto de venta** del lote (comunes a todas las filas).
- **Plantilla Excel descargable** (columnas fijas, encabezados documentados).
- Flujo **preview → confirmar → procesar**: validar todas las filas antes de emitir; mostrar errores por fila; solo tras confirmación ejecutar creación + emisión en batch.
- Soporte **fiscal (Factura B, CbteTipo 6)** y **no fiscal** en v1; una fila = un comprobante.
- **Detección de posibles duplicados** antes de emitir (misma “huella” de negocio); si ya está **emitido completo** (CAE o número interno), avisar y permitir continuar igual; si hay borrador incompleto, informar y proponer reutilizar o omitir (ver design).
- **Opcional por fila**: sincronizar receptor desde **padrón AFIP** por CUIT (completar razón social, condición IVA y domicilio como en otros flujos del paquete).
- **Auditoría**: guardar archivo subido en `private://` y registro del lote (usuario, fecha, resultado por fila).
- Dependencia **PhpSpreadsheet** en el paquete `ideasorange/arca-ws`.

## Capabilities

### New Capabilities

- `arca/bulk-comprobante-import`: carga masiva desde Excel, preview, confirmación, batch, plantilla, duplicados y reporte.

### Modified Capabilities

- `arca/comprobante`: reglas de detección de duplicado / borrador incompleto al importar lotes (fiscal).
- `arca/comprobante-no-fiscal`: mismas reglas de duplicado al importar lotes (no fiscal).

## Non-goals

- Notas de crédito/débito ni comprobantes asociados en v1 (manual).
- Factura A/C u otros CbteTipo en v1 (solo Factura B fiscal).
- Emisor o punto de venta distinto por fila dentro del mismo archivo.
- Import desde CSV u otros formatos.
- Edición masiva de comprobantes ya emitidos.
- Reemplazar copia mensual ni alta manual.

## Impact

- Paquete `ideasorange/arca-ws` (`arca_ws_comprobante`): formularios, parser Excel, mapper, batch, entidad o tabla de lote, permisos, menú admin.
- ManageIO: habilitar ruta/menú, permisos al rol operador, posible config en `config/sync`.
- Composer: `phpoffice/phpspreadsheet` en el paquete.
- Specs: capability nueva + deltas acotados en comprobante fiscal/no fiscal.
