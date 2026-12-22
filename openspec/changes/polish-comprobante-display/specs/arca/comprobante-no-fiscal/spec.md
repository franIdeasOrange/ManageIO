## ADDED Requirements

### Requirement: Non-fiscal screen matches PDF layout
La vista canónica en pantalla del bundle `comprobante_no_fiscal` SHALL usar el mismo layout de documento que su PDF (letra X, sin CAE ni QR ARCA). MUST NOT presentar la ficha como lista vertical de campos como vista principal.

#### Scenario: No fiscal en pantalla
- **WHEN** un operador abre la ficha de un comprobante no fiscal
- **THEN** MUST ver layout tipo comprobante con identificación no fiscal / letra X
- **AND** MUST NOT mostrar CAE ni QR de autorización AFIP

#### Scenario: Coherencia pantalla–PDF no fiscal
- **WHEN** un operador compara la ficha en pantalla con el PDF del mismo comprobante no fiscal
- **THEN** los datos visibles MUST coincidir
- **AND** ambos MUST indicar que no es un comprobante fiscal autorizado por ARCA

## MODIFIED Requirements

### Requirement: Letter X and non-fiscal PDF
El PDF y la identificación visual del no fiscal SHALL presentarlo como comprobante no fiscal / letra X, sin QR de autorización ARCA. La vista en pantalla SHALL compartir el mismo layout y origen de datos que ese PDF.

#### Scenario: Impresión no fiscal
- **WHEN** un operador imprime un comprobante no fiscal
- **THEN** el PDF MUST indicar que no es fiscal
- **AND** MUST NOT incluir CAE ni QR de autorización AFIP

#### Scenario: Pantalla no fiscal
- **WHEN** un operador visualiza un comprobante no fiscal en pantalla
- **THEN** MUST ver la misma presentación estructural que en el PDF
- **AND** MUST NOT incluir CAE ni QR de autorización AFIP
