## Purpose

Comprobante fiscal del paquete ARCA WS: entity de contenido fieldable, emisión WSFEv1 con CAE al guardar, PDF/QR y flujos que omiten ARCA hasta confirmar.

## ADDED Requirements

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
La emisión automática WSFE SHALL soportar Factura B (CbteTipo 6) y Factura C (CbteTipo 11). Otros tipos de catálogo MAY existir para listados o PDF, pero MUST NOT autorizarse automáticamente hasta que un change posterior los agregue.

#### Scenario: Factura B
- **WHEN** el tipo AFIP del comprobante es 6
- **THEN** la solicitud de CAE MUST incluir neto e IVA según las alícuotas cargadas

#### Scenario: Factura C
- **WHEN** el tipo AFIP del comprobante es 11
- **THEN** la solicitud de CAE MUST enviar IVA en cero e ImpNeto igual al total

#### Scenario: Tipo no soportado para emisión
- **WHEN** el tipo AFIP no es 6 ni 11 y el comprobante no tiene CAE
- **THEN** el sistema MUST NOT completar una solicitud WSFE exitosa para ese tipo
- **AND** MUST informar que el tipo no está soportado para emisión automática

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
