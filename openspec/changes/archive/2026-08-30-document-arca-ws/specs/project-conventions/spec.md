## MODIFIED Requirements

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
