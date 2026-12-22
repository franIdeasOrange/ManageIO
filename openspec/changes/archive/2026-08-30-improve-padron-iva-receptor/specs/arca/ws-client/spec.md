## ADDED Requirements

### Requirement: Map padron IVA text to receptor catalog term
Cuando la consulta de padrón incluye un texto de condición IVA, el sistema SHALL intentar asociarlo a un término de `arca_condicion_iva_receptor`. El emparejado SHALL reconocer leyendas AFIP habituales además del nombre exacto del término. Un fragmento genérico insuficiente (por ejemplo solo «IVA») MUST NOT elegir un término.

#### Scenario: Leyenda reconocible
- **WHEN** el padrón devuelve una condición reconocible (p. ej. «IVA Responsable Inscripto», «Responsable Monotributo», «Consumidor Final», «IVA Sujeto Exento»)
- **THEN** la respuesta MUST incluir el término de catálogo correspondiente
- **AND** MUST conservar el texto crudo de condición IVA del padrón

#### Scenario: Texto demasiado genérico
- **WHEN** el padrón devuelve un texto que no identifica una condición (p. ej. «IVA»)
- **THEN** el sistema MUST NOT asignar un término de catálogo
- **AND** MUST conservar el texto crudo para que el operador elija a mano

### Requirement: Empty padron lookup versus network error
El sistema SHALL distinguir una respuesta de padrón sin datos interpretables de un error de red o autenticación. MUST NOT inventar razón social, domicilio ni condición IVA.

#### Scenario: SOAP vacío en homologación
- **WHEN** el sitio está en homologación y ARCA responde sin razón social, domicilio ni IVA interpretables
- **THEN** el sistema MUST informar que no hay datos para ese documento en el padrón de prueba
- **AND** MUST sugerir CUITs de homologación conocidos que sí suelen devolver datos
- **AND** MUST NOT rellenar campos del receptor o emisor

#### Scenario: Falla de red o WSAA
- **WHEN** la consulta no llega a completarse por error de red, certificado o ticket
- **THEN** el sistema MUST informar ese error
- **AND** MUST NOT sugerir CUITs de prueba como si el documento estuviera vacío
