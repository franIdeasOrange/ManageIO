## ADDED Requirements

### Requirement: Receptor padron lookup fills available fields
Desde el formulario de comprobante, el operador SHALL poder consultar el padrón con el CUIT del receptor y el emisor seleccionado. El sistema SHALL rellenar razón social y domicilio cuando existan. Si no hay término de condición IVA emparejado, MUST dejar el campo de condición vacío, MUST mostrar el texto de IVA del padrón y MUST NOT inventar un valor.

#### Scenario: Match de IVA y datos de persona
- **WHEN** el operador pide datos ARCA y el padrón trae razón, domicilio y una condición IVA reconocible
- **THEN** el formulario MUST completar razón social, domicilio y condición IVA del receptor

#### Scenario: Datos sin match de IVA
- **WHEN** el operador pide datos ARCA y hay razón o domicilio pero no hay término de IVA emparejado
- **THEN** el formulario MUST completar los campos que sí tienen dato
- **AND** MUST dejar la condición IVA del receptor sin término
- **AND** MUST informar el texto de IVA del padrón para que el operador elija el término

#### Scenario: Padrón sin datos
- **WHEN** el operador pide datos ARCA y no hay datos interpretables
- **THEN** el formulario MUST NOT cambiar razón, domicilio ni condición IVA
- **AND** MUST mostrar el mensaje de padrón vacío (con sugerencia de CUITs de prueba si el sitio está en homologación)
