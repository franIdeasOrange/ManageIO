## Context

Ver `proposal.md`. Hoy los comprobantes se crean de a uno; existe lógica reutilizable en `arca_ws_comprobante` (WSFE, padrón receptor, numeración no fiscal, `skipOnceForEntity` para borradores). No hay parser Excel ni entidad de lote.

## Goals / Non-Goals

**Goals:**
- Pantalla admin: subir Excel, elegir emisor + pto vta, opción padrón, preview, confirmar, batch emit.
- Plantilla `.xlsx` estricta descargable.
- Factura B fiscal + no fiscal en v1.
- Advertencias de duplicado; reutilización de borrador incompleto en preview.
- Reporte por fila + auditoría del archivo en `private://`.

**Non-Goals:**
- NC/ND, Factura A/C, emisor o pto vta por fila.
- CSV u otros formatos.
- Sustituir copia mensual.

## Decisions

### 1. Flujo en tres pantallas (Opción C)

```
[Upload + opciones] → [Preview tabla] → [Batch + reporte]
```

- **Upload:** archivo, emisor, pto vta, checkbox «Completar receptor desde padrón AFIP».
- **Preview:** tabla con fila Excel, estado, mensajes, duplicados, enlace a borrador existente; botón Confirmar deshabilitado si hay errores bloqueantes.
- **Procesar:** Drupal Batch API; al finalizar, pantalla de reporte con resumen y enlaces.

*Alternativa descartada:* emitir sin preview — demasiado riesgoso ante errores de plantilla.

### 2. ¿Qué es «sincronizar padrón»?

Cuando el operador marca la opción, **por cada fila** con CUIT el sistema consulta AFIP (mismo servicio que el botón «Buscar en ARCA» del formulario de comprobante) y completa automáticamente:

- Razón social (`field_arca_receptor_razon`)
- Domicilio (`field_arca_receptor_domicilio`)
- Condición IVA del receptor (`field_arca_iva_cond_receptor`) si hay match en taxonomía

Si el Excel ya trae esos datos, el padrón **puede sobrescribir** o **complementar** según implementación (recomendación: padrón gana en razón/domicilio/IVA cuando la consulta es exitosa; columnas Excel como fallback si padrón falla).

*Alternativa:* obligar todo en Excel — descartada porque duplica trabajo y desincroniza con AFIP.

### 3. Ubicación del código

Todo en paquete `ideasorange/arca-ws`, submódulo `arca_ws_comprobante` (o submódulo `arca_ws_bulk_import` si crece mucho — v1 puede vivir en comprobante).

ManageIO: permiso al rol operador, ítem de menú bajo Comprobantes, `config/sync` si aplica.

### 4. Dependencia PhpSpreadsheet

`phpoffice/phpspreadsheet` en `composer.json` del paquete. Leer solo primera hoja; fila 1 = encabezados; datos desde fila 2.

### 5. Plantilla Excel v1 (columnas fijas)

| Columna | Obligatorio | Notas |
|---------|-------------|-------|
| `tipo` | Sí | `fiscal` \| `no_fiscal` |
| `doc_tipo` | Sí | Código AFIP (ej. 80 = CUIT) |
| `doc_nro` | Sí | CUIT/DNI sin guiones |
| `receptor_razon` | Condicional | Obligatorio si padrón desactivado o falla |
| `iva_cond_receptor` | Condicional | Código AFIP condición IVA |
| `cbte_fch` | Sí | `DD/MM/AAAA` o `AAAA-MM-DD` (documentar uno) |
| `fch_serv_desde` | No | Servicios |
| `fch_serv_hasta` | No | Servicios |
| `fch_vto_pago` | No | Default = `cbte_fch` |
| `concepto` | Sí | Código AFIP concepto |
| `detalle` | Sí | Texto libre |
| `mon_id` | Sí | Código moneda AFIP (ej. PES) |
| `imp_neto` | Fiscal B | |
| `imp_iva` | Fiscal B | |
| `imp_total` | Sí | |
| `iva_id` | Fiscal B | Código alícuota AFIP |
| `condicion_venta` | No | Código catálogo |

- **Fiscal:** `tipo=fiscal` fuerza CbteTipo **6** (Factura B) en v1; validar neto+IVA≈total y reglas `ComprobanteFeCAEReqBuilder`.
- **No fiscal:** omitir columnas IVA; validar neto/total según bundle.

Hoja 2 de la plantilla (opcional): leyenda de códigos y ejemplos.

### 6. Huella de duplicado

```
fingerprint = hash(
  bundle_kind,      // fiscal | no_fiscal
  emitter_id,
  pto_vta,          // solo fiscal
  cbte_tipo,        // 6 en v1 fiscal
  doc_tipo + doc_nro,
  cbte_fch (día),
  round(imp_total, 2)
)
```

Tolerancia importe: exacta a 2 decimales en v1.

**Emitido completo:** fiscal con CAE no vacío; no fiscal con `field_arca_cbte_nro` > 0.

**Preview — duplicado emitido:** fila con advertencia amarilla + enlace; el operador puede confirmar igual (nueva emisión).

**Preview — borrador incompleto:** fila con advertencia + enlace al borrador; en preview el operador elige por fila:
- **Reutilizar** (default): al procesar, actualizar ese entity y emitir.
- **Crear nuevo:** ignorar borrador y crear otro.

Implementación preview: columna «Acción duplicado» con select cuando aplica.

*Pendiente de validar en implementación:* si hay varios borradores con misma huella, mostrar el más reciente y listar los demás en el mensaje.

### 7. Emisión por fila

Reutilizar servicios existentes:

1. Mapear fila → `Comprobante` entity (nuevo o reutilizado).
2. Si es nuevo: `ComprobanteWsfeIssuer::skipOnceForEntity()` en primer save solo si hacemos save intermedio; en flujo directo **guardar sin skip** para que WSFE corra, o llamar explícitamente a la misma ruta que «Generar comprobante».
3. **Recomendación:** crear/actualizar entidad validada → `save()` sin skip para fiscal (emisión en presave) / `NoFiscalSequenceAssigner` para no fiscal en generar.

Errores WSFE: persistir comprobante con resultado R (comportamiento actual) y marcar fila como fallida en reporte.

### 8. Entidad de lote `bulk_import` (config o content)

Tabla/entidad ligera:

- `id`, `uuid`, `uid`, `created`, `status` (preview|processing|done|failed)
- `emitter_id`, `pto_vta`, `padron_sync` (bool)
- `file_uri` (private)
- `results` (JSON serializado por fila: row, status, message, comprobante_id)

Alternativa: solo `state` + tabla `bulk_import_row` — preferir JSON en v1 si < 500 filas.

### 9. Permisos y menú

- Permiso: `bulk import comprobantes`
- Ruta: `/admin/content/comprobante/bulk-import`
- Menú local task o enlace desde listado comprobantes

## Risks / Trade-offs

- **[Riesgo] Padrón lento en lotes grandes** → consultar solo si checkbox activo; cache por CUIT dentro del mismo lote.
- **[Riesgo] WSFE rechaza fila** → no abortar batch; reporte claro; comprobante queda para corrección manual.
- **[Riesgo] Borrador reutilizado con datos viejos** → al reutilizar, sobrescribir todos los campos mapeados desde la fila antes de emitir.
- **[Trade-off] Solo Factura B** → NC/ND siguen manuales; extender plantilla en change futuro.
- **[Trade-off] Huella simple** → dos facturas legítimas mismo cliente/monto/fecha generan advertencia; operador confirma a propósito.

## Migration Plan

1. Implementar en paquete + release minor.
2. `composer update` en ManageIO.
3. Asignar permiso al rol operador; verificar menú.
4. Probar en homologación: plantilla 3 filas (2 fiscal B + 1 no fiscal), preview, duplicado, emisión.

## Open Questions

- Formato de fecha en plantilla: ¿`DD/MM/AAAA` (operador AR) o ISO? **Propuesta:** aceptar ambos en parser, documentar `DD/MM/AAAA` en plantilla.
- Si hay **múltiples borradores** con misma huella: reutilizar el más reciente (decisión v1 arriba).
