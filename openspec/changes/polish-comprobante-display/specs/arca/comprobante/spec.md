## ADDED Requirements

### Requirement: Screen invoice view matches PDF layout
La vista canónica en pantalla (`default` / `full`) de un comprobante fiscal SHALL renderizar el mismo layout estructural que el PDF de factura (masthead con letra, emisor, receptor, líneas, IVA/totales, CAE y QR cuando corresponda). MUST NOT presentar la ficha como una lista vertical de campos con etiquetas Drupal como vista principal.

#### Scenario: Fiscal autorizado en pantalla
- **WHEN** un operador abre la ficha de un comprobante fiscal con CAE
- **THEN** MUST ver el layout tipo comprobante AFIP (equivalente al PDF)
- **AND** MUST incluir el código QR de autorización
- **AND** MUST mostrar punto de venta, número, fechas e importes con la misma jerarquía que en el PDF

#### Scenario: Borrador fiscal en pantalla
- **WHEN** un operador abre la ficha de un comprobante fiscal sin CAE
- **THEN** MUST ver el mismo layout de documento
- **AND** MUST NOT presentar el comprobante como autorizado ante ARCA (sin QR de autorización o equivalente vacío según reglas actuales del PDF)

#### Scenario: Coherencia pantalla–PDF
- **WHEN** un operador compara la ficha en pantalla con el PDF descargado del mismo comprobante
- **THEN** los datos fiscales visibles (emisor, receptor, importes, CAE, QR) MUST coincidir
- **AND** las diferencias MUST limitarse a chrome de admin (toolbar, fondo) no al contenido del documento

### Requirement: Invoice screen presentation and actions
La ficha en pantalla SHALL presentar el comprobante como una hoja de documento legible (ancho útil tipo A4, hoja sobre fondo de página) y SHALL ofrecer una barra de acciones sobre el documento con al menos editar, descargar PDF y generar comprobante cuando el flujo actual lo permita. Un indicador de estado MUST distinguir borrador, autorizado y rechazado sin depender solo del listado de campos.

#### Scenario: Hoja legible en admin
- **WHEN** un operador visualiza un comprobante en el admin Gin
- **THEN** el documento MUST ocupar un ancho útil acorde a hoja A4 (no una tarjeta estrecha centrada como vista principal)
- **AND** MUST ser legible sin hacer zoom del navegador en viewport de escritorio estándar

#### Scenario: Acciones sobre el documento
- **WHEN** un operador visualiza un comprobante en pantalla
- **THEN** MUST poder acceder a editar y descargar PDF desde una barra de acciones asociada al documento
- **AND** si el comprobante fiscal no tiene CAE y el flujo «Generar comprobante» aplica, MUST ofrecer esa acción en la misma barra

#### Scenario: Estado visible
- **WHEN** un comprobante fiscal tiene CAE
- **THEN** la ficha MUST indicar estado autorizado de forma visible fuera del cuerpo del documento
- **WHEN** un comprobante fiscal no tiene CAE y no fue rechazado
- **THEN** MUST indicar estado borrador
- **WHEN** WSFE rechazó la autorización
- **THEN** MUST indicar estado rechazado

#### Scenario: Impresión desde navegador
- **WHEN** un operador imprime la ficha desde el navegador
- **THEN** MUST imprimirse el contenido del comprobante
- **AND** MUST NOT incluir la barra de acciones ni elementos de toolbar de administración

## MODIFIED Requirements

### Requirement: PDF invoice and QR when authorized
Un comprobante fiscal autorizado SHALL poder imprimirse como PDF de factura. Si tiene CAE, el PDF SHALL incluir los datos de autorización y el QR según la normativa vigente. La vista en pantalla del mismo comprobante SHALL usar el mismo origen de datos y layout que alimenta ese PDF.

#### Scenario: PDF con CAE
- **WHEN** un operador imprime un comprobante fiscal con CAE
- **THEN** el PDF MUST mostrar datos del emisor, receptor, importes y CAE
- **AND** MUST incluir el código QR de autorización

#### Scenario: PDF sin CAE
- **WHEN** el comprobante fiscal aún no tiene CAE
- **THEN** el sistema MAY generar PDF
- **AND** MUST NOT presentar el comprobante como autorizado ante ARCA

#### Scenario: Misma fuente que pantalla
- **WHEN** el sistema renderiza la ficha en pantalla o el PDF de un comprobante fiscal
- **THEN** MUST construir ambos a partir del mismo servicio de armado de factura (builder compartido)
- **AND** MUST NOT mantener dos layouts independientes para los mismos datos en v1 de este change
