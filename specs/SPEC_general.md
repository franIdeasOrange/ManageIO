# ManageIO — Especificación general (SDD)

Lineamientos que aplican a **todo el proyecto**. Specs de features en `specs/modules/`.

---

## 1. Proyecto

| | |
|---|---|
| **Sistema** | ManageIO |
| **Stack** | Drupal 11.3, PHP 8.3, MariaDB 10.11 |
| **Entorno local** | DDEV (`https://manageio.ddev.site`) |
| **Config** | `config/sync` (Drush `cex` / `cim`) |
| **Código custom** | `web/modules/custom/` |
| **Private files** | `private/` (fuera de `web/`) |
| **Rama base** | `dev` |
| **Integración ARCA/AFIP** | paquete Composer `ideasorange/arca-ws` (+ custom en `web/modules/custom/arca_ws` si aplica) |

---

## 2. Lineamientos de desarrollo

### 2.1 Configuración (`config/sync`)

1. Cambio en UI o Drush en local.
2. `ddev drush cex -y`
3. Commitear YAML en `config/sync`.
4. Otros entornos: `ddev drush cim -y` / `ddev drush deploy`.

### 2.2 Nomenclatura

| Elemento | Idioma |
|----------|--------|
| Machine names | **Inglés** (salvo vocabularies/campos ARCA ya existentes con prefijo `arca_`) |
| Labels / UI | **Español** |

### 2.3 Gin / admin UX

- Theme admin: **Gin**
- Custom: `web/modules/custom/gin_custom` cuando haga falta estilos o menús admin.

### 2.4 Estándares

- Drupal coding standards, PHP tipado, DDEV para todos los comandos del proyecto.
- Definición de “hecho”: marcar `- [x]` en `TASKS_*.md` **solo si está probado** (ver skill `sdd-workflow`).

---

## 3. Specs de módulos

Nuevos features: `SPEC_{nombre}.md` + `TASKS_{nombre}_{fase}.md` en `specs/modules/`.
Actualizar este índice, `README.md` y `PENDING.md` al agregar un feature.

| Feature | Spec | Tareas |
|---------|------|--------|
| Plantillas de facturación | [SPEC_billing_templates.md](modules/SPEC_billing_templates.md) | [fase1](modules/TASKS_billing_templates_fase1.md) |
