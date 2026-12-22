## Context

`bulk-comprobante-excel-import` entregó el flujo upload → preview → batch con una plantilla genérica de 17 columnas y códigos AFIP. En exploración con el operador se acordó:

- Opción **C**: dropdowns en Excel desde catálogos del sitio.
- **Archivos separados** por tipo; no mezclar en un mismo `.xlsx`.
- **Factura A y B** comparten layout (discriminan IVA); **Factura C** y **no fiscal** son plantillas más cortas.

## Goals / Non-Goals

**Goals:**
- Operador carga principalmente: CUIT, detalle, importe, fecha.
- Descarga la plantilla que corresponde al cierre del mes.
- Elige valores de catálogo desde dropdown, no memoriza IDs.
- Un lote confirmado = un solo CbteTipo / bundle.

**Non-Goals:**
- Un mega-Excel con columna `tipo`.
- NC/ND, Factura E/M.
- Google Sheets / CSV.

## Decisions

### 1. Familias de plantilla (`template_family`)

| `template_family` | CbteTipo fijo al procesar | Bundle | Columnas Excel (mínimas) |
|-------------------|---------------------------|--------|---------------------------|
| `fiscal_ab` | 6 (B) o 1 (A) — elegido en upload | `comprobante` | cuit, detalle, importe, fecha, alicuota, concepto (opt), fch_serv_desde/hasta (opt) |
| `fiscal_c` | 11 | `comprobante` | cuit, detalle, importe, fecha, concepto (opt), fch_serv_* (opt) |
| `no_fiscal` | — | `comprobante_no_fiscal` | cuit, detalle, importe, fecha, concepto (opt) |

Encabezados en **español legible** en la hoja Datos (p. ej. `cuit`, `detalle`, `importe`, `fecha`, `alicuota`). El parser normaliza a claves internas.

### 2. Un archivo = un lote homogéneo

```
Upload form
  Tipo de este archivo: [ Factura B ▼ ]  →  Descargar plantilla
  Emisor, pto vta, ☑ Padrón
  Concepto por defecto: [ Servicios ▼ ]
  Moneda por defecto: [ PES ▼ ]
  Archivo .xlsx
```

- `bulk_import` entity guarda `template_family` + `cbte_tipo_afip` (cuando aplica).
- Validación estricta: encabezados del archivo MUST coincidir con la familia elegida.

### 3. Hoja Catálogos + dropdowns (PhpSpreadsheet)

Al generar cada plantilla:

1. Hoja **Datos** — fila 1 encabezados, fila 2 ejemplo.
2. Hoja **Catálogos** — tablas por vocabulario aplicable:
   - `fiscal_ab`: doc_tipo (opcional si inferimos CUIT), concepto, moneda, alícuota IVA (solo IDs WSFE válidos: 3–9, excluir «No gravado» históricos 1/2/11/12 del dropdown).
   - `fiscal_c`: concepto, moneda.
   - `no_fiscal`: concepto, moneda.
3. **Data validation** en columnas de catálogo → lista `=Catálogos!$A$2:$A$N` (etiqueta visible).

El valor guardado en la celda es la **etiqueta** (`21 %`, `Servicios`). El `BulkImportCatalogResolver` se extiende con `resolveByLabel(vid, label)` y fallback a código AFIP numérico.

### 4. Inferencias y defaults

| Campo | Regla |
|-------|--------|
| `doc_tipo` | 11 dígitos → 80 (CUIT); 7–8 → 96 (DNI); si no, error en preview |
| `doc_nro` | columna `cuit` sin guiones |
| `receptor_razon`, `iva_cond` | padrón si checkbox activo; si no, error si falta razón |
| `mon_id` | default del formulario (PES) si columna ausente |
| `concepto` | columna o default del formulario |
| `imp_neto` / `imp_iva` | solo `fiscal_ab`: desde `importe` y alícuota (redondeo 2 decimales) |
| `imp_total` | `importe` |
| `fch_serv_*` | opcionales; si concepto = Servicios y vacíos → mes anterior de `fecha` |
| `fch_vto_pago` | default = `fecha` |

Factura C: `imp_neto = imp_total`, `imp_iva = 0`, sin `iva_id`.

### 5. Factura A vs B en upload

Mismo archivo Excel. En el formulario:

- **Factura B** (default) → CbteTipo 6
- **Factura A** → CbteTipo 1

Validación extra en preview: receptor compatible con clase A (`EmitterInvoiceLetterRules`).

### 6. Convivencia con plantilla v1 genérica

- Mantener ruta `/bulk-import/template` como **legacy** o redirigir a selector de plantillas durante una versión.
- Parser detecta encabezados v1 (`tipo`, `doc_tipo`, …) y sigue funcionando para archivos viejos.
- Documentar en UI que las plantillas nuevas son el camino recomendado.

### 7. UX upload

Reemplazar un solo enlace «plantilla Excel» por:

- Selector **Tipo de este archivo** (Factura A, Factura B, Factura C, No fiscal).
- Botón **Descargar plantilla** acoplado al selector.
- Campos **Concepto por defecto** y **Moneda por defecto** (entity_autocomplete o select desde taxonomía).

## Risks / Trade-offs

- **[Riesgo] LibreOffice rompe validaciones Excel** → documentar «usar Excel o descargar de nuevo»; preview sigue validando.
- **[Riesgo] Etiquetas ambiguas** → dropdown solo muestra términos únicos; resolver por AFIP id si la celda es numérica.
- **[Riesgo] Alícuota mal elegida** → preview muestra neto/IVA calculados antes de confirmar.
- **[Trade-off] Sin mezcla de tipos** → dos uploads si el mes tiene B y C; aceptado por el operador.

## Migration Plan

1. Implementar generador multi-plantilla + resolver por etiqueta.
2. Actualizar formulario upload (selector + defaults).
3. Extender preview para mostrar importes calculados en fiscal_ab.
4. Deprecar plantilla v1 en UI (no borrar parser aún).
5. Probar en homologación: un lote B, un lote C, un lote no fiscal.

## Open Questions

- ¿Default de alícuota en el formulario (21 %) además del dropdown por fila? **Propuesta:** sí, para filas con `alicuota` vacía en plantilla `fiscal_ab`.
- ¿Incluir Factura A en v1 de este change? **Propuesta:** sí, mismo Excel que B; solo cambia selector en upload.
