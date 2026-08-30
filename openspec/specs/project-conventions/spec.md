# project-conventions Specification

## Purpose
Convenciones de proyecto que aplican a todo ManageIO: stack, configuración Drupal, nomenclatura, admin Gin, estándares de código y definición de "hecho". Reemplazan el antiguo `specs/SPEC_general.md`.

## Requirements

### Requirement: Configuration export and import
El sistema SHALL persistir la configuración de Drupal en `config/sync` y los cambios de configuración SHALL seguir el flujo cex/cim vía DDEV.

#### Scenario: Cambio de configuración en local
- **WHEN** un desarrollador cambia configuración en la UI o con Drush en el entorno local
- **THEN** MUST ejecutar `ddev drush cex -y`
- **AND** MUST commitear los YAML resultantes en `config/sync`

#### Scenario: Aplicar configuración en otro entorno
- **WHEN** la configuración exportada debe aplicarse en otro entorno
- **THEN** MUST usar `ddev drush cim -y` o `ddev drush deploy`

### Requirement: Machine names in English
Los machine names SHALL estar en inglés, salvo vocabularies y campos ARCA ya existentes con prefijo `arca_`.

#### Scenario: Nuevo machine name
- **WHEN** se crea un bundle, campo, permiso, ruta u otro machine name nuevo
- **THEN** el identificador MUST estar en inglés
- **AND** MUST NOT usar español salvo el prefijo legado `arca_` en vocabularies o campos ARCA existentes

### Requirement: Labels and UI in Spanish
Los labels y textos de UI SHALL estar en español.

#### Scenario: Nuevo label o texto de interfaz
- **WHEN** se define un label, descripción o texto visible en la UI
- **THEN** el texto MUST estar en español

### Requirement: Gin admin theme
El theme de administración SHALL ser Gin. Estilos o menús admin custom SHALL vivir en `web/modules/custom/gin_custom` cuando hagan falta.

#### Scenario: Trabajo en el admin
- **WHEN** se implementa o ajusta la experiencia de administración
- **THEN** MUST respetar el theme Gin
- **AND** si hacen falta estilos o menús admin custom, MUST colocarlos en `web/modules/custom/gin_custom`

### Requirement: Custom code location
El código custom del proyecto SHALL vivir en `web/modules/custom/`. Los private files SHALL vivir en `private/` fuera de `web/`.

#### Scenario: Nuevo módulo o código custom
- **WHEN** se agrega código custom de Drupal
- **THEN** MUST colocarlo bajo `web/modules/custom/`

#### Scenario: Archivos privados
- **WHEN** el sistema persiste archivos privados
- **THEN** MUST usar el directorio `private/` fuera de `web/`

### Requirement: DDEV and coding standards
Todos los comandos del proyecto SHALL ejecutarse vía DDEV. El código PHP SHALL seguir Drupal coding standards y estar tipado.

#### Scenario: Ejecutar un comando del proyecto
- **WHEN** se corre Drush, Composer, OpenSpec, tests u otra herramienta del proyecto
- **THEN** MUST usar el wrapper DDEV correspondiente (por ejemplo `ddev drush`, `ddev openspec`)

#### Scenario: Código PHP nuevo o modificado
- **WHEN** se escribe o cambia PHP
- **THEN** MUST cumplir Drupal coding standards
- **AND** MUST usar tipos PHP

### Requirement: Definition of done
Una tarea SHALL marcarse completa solo cuando está probada: tests en verde y verificación funcional (Drush/UI), salvo que el usuario indique que alcanzan los tests.

#### Scenario: Tarea implementada pero no probada
- **WHEN** el código de una tarea está escrito y aún no fue probado
- **THEN** MUST dejar la tarea sin completar en el checklist
- **AND** MUST avisar que falta la verificación

#### Scenario: Tarea probada
- **WHEN** los tests están en verde y la verificación funcional Drush/UI (o la que el usuario haya autorizado) pasó
- **THEN** la tarea MAY marcarse completa

### Requirement: ARCA AFIP integration package
La integración ARCA/AFIP SHALL ser el paquete Composer first-party `ideasorange/arca-ws`, instalado como módulo contrib (`web/modules/contrib/arca_ws`). El código de producto (WSAA, WSFE, entity comprobante) SHALL vivir y versionarse en ese paquete. `web/modules/custom/arca_ws` MUST NOT tratarse como el módulo de producto: es un stub residual de la extracción y MAY permanecer vacío.

#### Scenario: Trabajo sobre ARCA o AFIP
- **WHEN** se implementa o modifica la integración ARCA/AFIP
- **THEN** MUST hacerse en el paquete `ideasorange/arca-ws` (contrib)
- **AND** MUST NOT agregar el comportamiento de producto en `web/modules/custom/arca_ws`

#### Scenario: Stub custom residual
- **WHEN** un agente o desarrollador encuentra `web/modules/custom/arca_ws` vacío
- **THEN** MUST interpretarlo como resto de la extracción a contrib
- **AND** MUST documentar y cambiar el comportamiento en el paquete `ideasorange/arca-ws`

### Requirement: OpenSpec as spec home
El trabajo spec-driven SHALL vivir en `openspec/`. Features nuevos SHALL crearse con `/opsx-propose`. Los pendientes SHALL consultarse con `ddev openspec list` y `ddev openspec status`.

#### Scenario: Nuevo feature
- **WHEN** se planifica un feature nuevo
- **THEN** MUST usar `/opsx-propose` (proposal, specs, design, tasks)
- **AND** MUST NOT recrear el árbol legacy `specs/` ni archivos `SPEC_*` / `TASKS_*` fuera de OpenSpec

#### Scenario: Listar trabajo pendiente
- **WHEN** se piden las tareas o changes pendientes
- **THEN** MUST usar `ddev openspec list` y `ddev openspec status`
