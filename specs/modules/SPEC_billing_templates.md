# Plantillas de facturación por cliente

Spec funcional/técnica para generar comprobantes (fiscales y no fiscales) desde plantillas reutilizables por cliente.

## 1. Objetivo

Permitir configurar **una plantilla por cliente** (CUIT, tipo, IVA, emisor, importe, texto con tokens, corriente/vencido) y generar un borrador de comprobante eligiendo plantilla + fecha de facturación, sin clonar un comprobante previo.

## 2. Alcance (fase 1)

| Incluye | Excluye |
|---------|---------|
| ABM de plantillas (`factura_template` / `arca_ws_template`) | Generación masiva de todos los clientes |
| Fiscal y no fiscal (`comprobante_type`) | Frecuencias distintas de mensual |
| Emisor obligatorio, importe fijo | CRM de cliente aparte de la plantilla |
| Período corriente / vencido (cruce de año) | Eliminar Copia mensual / VBO duplicate |
| Tokens en detalle | Emisión WSFE automática al aplicar |
| Flujo «desde plantilla» → form edit draft | |

## 3. Modelo de plantilla

Campos base en `factura_template`:

- Emisor (`arca_emitter`), tipo de comprobante (`comprobante_type`)
- Receptor: DocTipo, DocNro, razón, domicilio; Condición IVA (requerida si fiscal)
- Tipo Cbte (requerido si fiscal; p.ej. Factura C en datos)
- `billing_type`: `corriente` \| `vencido`
- `billing_frequency`: `mensual`
- Importe total, detalle con placeholders
- Concepto / rubro opcionales (se copian si existen)

## 4. Período

Dado `CbteFch` + `billing_type` + frecuencia mensual:

- **corriente:** 1er–último día del mes de `CbteFch`
- **vencido:** 1er–último día del mes anterior a `CbteFch` (ej. 2026-01-10 → 2025-12-01..2025-12-31)

`FchVtoPago` por defecto = `CbteFch`.

## 5. Tokens del detalle

| Placeholder | Valor |
|-------------|--------|
| `[periodo]` | `mm/YYYY` |
| `[periodo_desde]` / `[periodo_hasta]` | `d/m/Y` |
| `[mes]` / `[mes_nombre]` / `[anio]` | del período |

## 6. UX

1. Contenido → Plantillas de factura
2. `/admin/content/comprobante/desde-plantilla` (plantilla + fecha) y acción en la plantilla
3. Applicator crea draft, limpia CAE/WSFE, redirect a edit
4. Vista `/comprobantes`: enlace «Nuevo desde plantilla»; se mantiene Copia mensual

## 7. Implementación

- Paquete `ideasorange/arca-ws` ≥ 1.5.0 (`arca_ws_template`)
- ManageIO: path/composer, `drush en arca_ws_template`, config sync, menú/vista

## 8. Criterio de hecho

Checklist en `TASKS_billing_templates_fase1.md` marcado solo tras prueba (tests + UI/Drush).
