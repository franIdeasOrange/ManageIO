# Tareas pendientes

Índice vivo de trabajo spec-driven.

```bash
./specs/list-pending
```

Convención: archivos `specs/modules/TASKS_*.md` con checklist `- [ ] **ID** — Título`.

## Plantillas de facturación (fase 1)

Fuente: [modules/TASKS_billing_templates_fase1.md](modules/TASKS_billing_templates_fase1.md) — `status: in_progress`

Código 1.5.0 en `packages/arca-ws` (path Composer) + wire ManageIO. Tests unitarios de período/tokens OK en CLI.

**Pendiente de verificación funcional (DDEV/UI):** BT-01…BT-12 siguen `- [ ]` hasta smoke en entorno con Drupal.

URLs a probar:
- `/admin/content/factura-template`
- `/admin/content/comprobante/desde-plantilla`
- `/comprobantes` (botón Nuevo desde plantilla)

