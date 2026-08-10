# Manual — Plantillas de factura (`arca_ws_template`)

Módulo del paquete [ideasorange/arca-ws](https://github.com/franIdeasOrange/arca-ws-module) (≥ **1.5.0**). Define **plantillas por cliente** y genera un borrador de comprobante fiscal o no fiscal con período y tokens.

---

## 1. Para qué sirve

| Concepto | Descripción |
|----------|-------------|
| **Plantilla** (`factura_template`) | Configuración por cliente: emisor, tipo, receptor, IVA, corriente/vencido, importe, detalle. |
| **Desde plantilla** | Formulario que elige plantilla + fecha de facturación y crea un comprobante en borrador. |
| **Copia mensual** | Flujo legacy en `arca_ws_comprobante` (clonar comprobante); se mantiene en paralelo. |

---

## 2. Requisitos

- `arca_ws` y `arca_ws_comprobante` habilitados.
- Vocabularios ARCA (`arca_cbte_tipo`, `arca_doc_tipo`, `arca_condicion_iva_receptor`, etc.) y al menos un `arca_emitter`.

```bash
ddev drush en arca_ws_template -y
ddev drush cr
```

---

## 3. Administración

| Qué | Ruta |
|-----|------|
| Listado de plantillas | `/admin/content/factura-template` |
| Alta | `/admin/content/factura-template/add` |
| Tipos | `/admin/structure/factura-template-types` |
| Nuevo comprobante desde plantilla | `/admin/content/comprobante/desde-plantilla` |

---

## 4. Campos de la plantilla

- **Emisor** (`arca_emitter`) — obligatorio
- **Tipo de comprobante** — `comprobante` (fiscal) o `comprobante_no_fiscal`
- **Tipo ARCA / Condición IVA** — obligatorios si el destino es fiscal
- **Receptor** — DocTipo, DocNro (CUIT), razón, domicilio
- **Tipo de facturación** — `corriente` \| `vencido`
- **Frecuencia** — `mensual` (fase 1)
- **Importe total** y **detalle** con placeholders

---

## 5. Período

Según `CbteFch` (fecha de facturación del formulario) y el tipo de la plantilla:

- **corriente:** 1er y último día del mes de `CbteFch`
- **vencido:** 1er y último día del mes anterior (ej. `2026-01-10` → `2025-12-01` … `2025-12-31`)

`FchVtoPago` se inicializa igual a `CbteFch`.

---

## 6. Tokens del detalle

| Placeholder | Ejemplo |
|-------------|---------|
| `[periodo]` | `12/2025` |
| `[periodo_desde]` / `[periodo_hasta]` | `1/12/2025` / `31/12/2025` |
| `[mes]` / `[mes_nombre]` / `[anio]` | `12` / `diciembre` / `2025` |

Ejemplo: `Servicios de desarrollo — período [periodo]`.

---

## 7. Flujo recomendado

1. Crear/editar plantilla activa por cliente.
2. Ir a **Nuevo comprobante desde plantilla** (o operación «Generar comprobante» en la plantilla).
3. Elegir fecha → se crea borrador sin CAE → editar y guardar/emitir.

---

## 8. Tests

```bash
ddev exec phpunit web/modules/contrib/arca_ws/modules/arca_ws_template/tests/src/Unit
```
