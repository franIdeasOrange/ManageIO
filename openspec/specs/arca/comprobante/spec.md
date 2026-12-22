# arca/comprobante Specification

## Purpose
Comprobante fiscal del paquete ARCA WS: entity de contenido fieldable, emisión WSFEv1 con CAE al guardar, PDF/QR y flujos que omiten ARCA hasta confirmar.

## Requirements

### Requirement: Fiscal comprobante bundle
El sistema SHALL ofrecer un tipo de contenido `comprobante` (bundle `comprobante`) para comprobantes con validez fiscal ante ARCA. Ese bundle SHALL incluir punto de venta, tipo de comprobante, desglose IVA, CAE, vencimiento de CAE, resultado y observaciones ARCA.

#### Scenario: Alta fiscal
- **WHEN** un operador crea un comprobante del tipo fiscal
- **THEN** MUST poder cargar emisor, receptor, importes, fechas, tipo, punto de venta y catálogos AFIP
- **AND** MUST persistir campos de respuesta ARCA (CAE, resultado, observaciones) cuando existan

### Requirement: WSFE emission on save without CAE
Si un comprobante fiscal se guarda sin CAE, el sistema SHALL solicitar autorización WSFEv1 (último autorizado + CAE) en ese guardado, salvo que el flujo marque explícitamente omisión.

#### Scenario: Guardado nuevo sin CAE
- **WHEN** un operador guarda un comprobante fiscal válido que aún no tiene CAE
- **THEN** el sistema MUST consultar el último número autorizado para ese punto de venta y tipo
- **AND** MUST solicitar CAE con el número siguiente
- **AND** MUST persistir CAE, vencimiento y número si ARCA autoriza

#### Scenario: Reintento Generar comprobante
- **WHEN** el comprobante fiscal no tiene CAE y el operador elige generar el comprobante
- **THEN** el sistema MUST volver a intentar la autorización WSFE con las mismas reglas que un guardado

#### Scenario: Ya tiene CAE
- **WHEN** el comprobante fiscal ya tiene CAE
- **THEN** un guardado posterior MUST NOT solicitar un CAE nuevo

### Requirement: Authorized WSFE invoice types
La emisión automática WSFE SHALL soportar la familia Factura / Nota de Débito / Nota de Crédito clase A, B y C con los CbteTipo AFIP 1–3, 6–8 y 11–13. Otros tipos del catálogo (clase E, M u otros no listados) MAY existir para listados o PDF, pero MUST NOT autorizarse automáticamente hasta que un change posterior los agregue.

#### Scenario: Factura A
- **WHEN** el tipo AFIP del comprobante es 1
- **THEN** la solicitud de CAE MUST incluir neto e IVA discriminados según las alícuotas cargadas
- **AND** MUST validar que la condición IVA del receptor sea clase A/M/C compatible con el CbteTipo

#### Scenario: Factura B
- **WHEN** el tipo AFIP del comprobante es 6
- **THEN** la solicitud de CAE MUST incluir neto e IVA según las alícuotas cargadas

#### Scenario: Factura C
- **WHEN** el tipo AFIP del comprobante es 11
- **THEN** la solicitud de CAE MUST enviar IVA en cero e ImpNeto igual al total

#### Scenario: Nota de débito clase A, B o C
- **WHEN** el tipo AFIP del comprobante es 2, 7 o 12
- **THEN** la solicitud de CAE MUST incluir al menos un comprobante asociado en `CbtesAsoc`
- **AND** MUST aplicar las mismas reglas de importes/IVA que la factura de la misma letra (A con IVA discriminado, C sin IVA)

#### Scenario: Nota de crédito clase A, B o C
- **WHEN** el tipo AFIP del comprobante es 3, 8 o 13
- **THEN** la solicitud de CAE MUST incluir al menos un comprobante asociado en `CbtesAsoc`
- **AND** MUST aplicar las mismas reglas de importes/IVA que la factura de la misma letra

#### Scenario: Tipo no soportado para emisión
- **WHEN** el tipo AFIP no está en {1, 2, 3, 6, 7, 8, 11, 12, 13} y el comprobante no tiene CAE
- **THEN** el sistema MUST NOT completar una solicitud WSFE exitosa para ese tipo
- **AND** MUST informar que el tipo no está soportado para emisión automática

### Requirement: Associated comprobantes for credit and debit notes
Los comprobantes fiscales de Nota de Débito o Nota de Crédito (CbteTipo 2, 3, 7, 8, 12, 13) SHALL permitir referenciar al menos un comprobante fiscal asociado autorizado. Esa referencia SHALL usarse para armar `CbtesAsoc` en la solicitud WSFE.

#### Scenario: NC/ND sin asociado
- **WHEN** un operador guarda o genera una NC/ND sin comprobante asociado válido
- **THEN** el sistema MUST NOT solicitar CAE
- **AND** MUST informar que falta el comprobante asociado

#### Scenario: NC/ND con factura asociada autorizada
- **WHEN** un operador emite una NC/ND con un comprobante asociado que tiene CAE, punto de venta, tipo y número AFIP
- **THEN** la solicitud WSFE MUST incluir en `CbtesAsoc` el tipo, punto de venta y número del comprobante asociado
- **AND** MUST usar el CUIT del emisor como `CbteAsoc.Cuit` cuando WSFE lo requiera

#### Scenario: Asociado sin CAE
- **WHEN** el comprobante referenciado como asociado no tiene CAE
- **THEN** el sistema MUST NOT solicitar CAE para la NC/ND
- **AND** MUST informar que el comprobante asociado debe estar autorizado

### Requirement: Rejected authorization still persisted
Si ARCA rechaza la solicitud, el sistema SHALL guardar el comprobante con resultado de rechazo y observaciones, sin CAE.

#### Scenario: Resultado R
- **WHEN** WSFE responde rechazo
- **THEN** el comprobante MUST quedar persistido
- **AND** MUST mostrar resultado y observaciones
- **AND** MUST NOT escribir un CAE

### Requirement: Skip WSFE on copy and duplicate
Los flujos de copia mensual y de duplicar sin respuesta ARCA SHALL clonar el comprobante, limpiar CAE/número/resultado y omitir WSFE en ese guardado. La emisión SHALL ocurrir después, cuando el operador genere o guarde de nuevo sin omisión.

#### Scenario: Copia mensual
- **WHEN** un operador crea la copia mensual de un comprobante fiscal
- **THEN** el clon MUST nacer sin CAE ni número AFIP
- **AND** ese primer guardado MUST NOT llamar a WSFE

#### Scenario: Duplicar sin respuesta ARCA
- **WHEN** un operador duplica un comprobante fiscal omitiendo la respuesta ARCA
- **THEN** el clon MUST nacer sin CAE, resultado ni número
- **AND** ese guardado MUST NOT llamar a WSFE

### Requirement: Point of sale is a numeric field
El punto de venta fiscal SHALL ser un entero en el comprobante, no una entidad de configuración.

#### Scenario: Carga de punto de venta
- **WHEN** un operador emite un comprobante fiscal
- **THEN** MUST indicar el punto de venta como número
- **AND** la solicitud WSFE MUST usar ese número como PtoVta

### Requirement: PDF invoice and QR when authorized
Un comprobante fiscal autorizado SHALL poder imprimirse como PDF de factura. Si tiene CAE, el PDF SHALL incluir los datos de autorización y el QR según la normativa vigente.

#### Scenario: PDF con CAE
- **WHEN** un operador imprime un comprobante fiscal con CAE
- **THEN** el PDF MUST mostrar datos del emisor, receptor, importes y CAE
- **AND** MUST incluir el código QR de autorización

#### Scenario: PDF sin CAE
- **WHEN** el comprobante fiscal aún no tiene CAE
- **THEN** el sistema MAY generar PDF
- **AND** MUST NOT presentar el comprobante como autorizado ante ARCA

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
