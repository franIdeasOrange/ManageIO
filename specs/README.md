# Especificaciones (SDD) — ManageIO

Documentación de diseño para desarrollo asistido por IA (Cursor).

## Estructura

```text
specs/
├── README.md
├── PENDING.md
├── list-pending
├── SPEC_general.md
└── modules/
    ├── SPEC_{feature}.md
    └── TASKS_{feature}_{fase}.md
```

## Features

| Feature | Spec | Tareas |
|---------|------|--------|
| Plantillas de facturación | [SPEC_billing_templates.md](modules/SPEC_billing_templates.md) | [fase1](modules/TASKS_billing_templates_fase1.md) |

## Uso

1. Leer `SPEC_general.md` antes de implementar.
2. Feature nuevo → `modules/SPEC_{nombre}.md` + `TASKS_{nombre}_{fase}.md`.
3. Checklist en `TASKS_*.md`; pendientes: `./specs/list-pending` (o `--json`).
4. Marcar `- [x]` **solo cuando la tarea fue probada** (tests + UI/Drush), salvo que se indique lo contrario.
