---
module: billing_templates
spec: SPEC_billing_templates.md
phase: fase1
status: in_progress
---

# TASKS — Plantillas de facturación (fase 1)

Fuente: [SPEC_billing_templates.md](SPEC_billing_templates.md)

## Paquete arca-ws (`arca_ws_template`)

- [ ] **BT-01** — Campos base de plantilla (emisor, tipo, receptor, IVA, cbte tipo, billing, importe, detalle, concepto/rubro)
- [ ] **BT-02** — Validación fiscal vs no fiscal en form de plantilla
- [ ] **BT-03** — Servicio cálculo de período (corriente/vencido + cruce de año)
- [ ] **BT-04** — Reemplazo de tokens del detalle
- [ ] **BT-05** — `FacturaTemplateComprobanteApplicator` (draft sin CAE)
- [ ] **BT-06** — Form/ruta «desde plantilla» + acción en plantilla
- [ ] **BT-07** — Tests unitarios período + tokens
- [ ] **BT-08** — MANUAL actualizado + versión 1.5.0

## ManageIO

- [ ] **BT-09** — Composer path/require `ideasorange/arca-ws` 1.5.0
- [ ] **BT-10** — Habilitar `arca_ws_template` + export config
- [ ] **BT-11** — Enlace «Nuevo desde plantilla» en vista/menú comprobantes
- [ ] **BT-12** — Smoke DDEV: alta plantilla → generar borrador → fechas/tokens correctos
