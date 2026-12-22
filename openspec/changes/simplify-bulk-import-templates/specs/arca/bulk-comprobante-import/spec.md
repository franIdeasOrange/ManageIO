## Purpose

Delta sobre importación masiva: plantillas Excel separadas por familia de comprobante, columnas orientadas al operador, dropdowns de catálogo y defaults de lote en el formulario.

## MODIFIED Requirements

### Requirement: Strict Excel template
El sistema SHALL publicar **plantillas Excel distintas** por familia de comprobante (`fiscal_ab`, `fiscal_c`, `no_fiscal`), descargables según el tipo elegido en la pantalla de importación. Cada plantilla MUST tener encabezados fijos documentados. El import MUST rechazar archivos cuyos encabezados no coincidan con la familia declarada al subir.

#### Scenario: Descarga de plantilla Factura B
- **WHEN** un operador elige «Factura B» y solicita descargar la plantilla
- **THEN** el sistema MUST entregar un `.xlsx` con columnas mínimas (cuit, detalle, importe, fecha, alícuota, etc. según design)
- **AND** MUST incluir validación de datos (dropdown) en columnas de catálogo aplicables
- **AND** MUST NOT incluir columna `tipo` ni códigos AFIP crudos como única opción

#### Scenario: Descarga de plantilla Factura C
- **WHEN** un operador elige «Factura C» y descarga la plantilla
- **THEN** el archivo MUST NOT incluir columnas de IVA (`alicuota`, `imp_iva`, `iva_id`)
- **AND** MUST usar los mismos encabezados simplificados que la plantilla C documentada en design

#### Scenario: Archivo no coincide con familia elegida
- **WHEN** el operador sube un archivo con encabezados de plantilla C pero declaró Factura B en el formulario
- **THEN** el sistema MUST rechazar el archivo antes del preview
- **AND** MUST informar que el archivo no coincide con el tipo seleccionado

### Requirement: One row one comprobante v1 scope
En v1, cada fila del Excel SHALL representar un único comprobante. **Un mismo archivo MUST contener un solo tipo de comprobante** (familia de plantilla). El tipo fiscal soportado en importación SHALL incluir Factura A (CbteTipo 1), Factura B (CbteTipo 6) y Factura C (CbteTipo 11), según la plantilla y la selección del formulario. El sistema SHALL soportar también filas de comprobante no fiscal con plantilla dedicada.

#### Scenario: Lote Factura B homogéneo
- **WHEN** el operador sube una plantilla `fiscal_ab` con selección Factura B
- **THEN** todas las filas MUST mapearse a comprobantes fiscales con CbteTipo 6
- **AND** MUST calcular neto e IVA desde importe y alícuota antes de emitir

#### Scenario: Lote Factura C homogéneo
- **WHEN** el operador sube una plantilla `fiscal_c`
- **THEN** todas las filas MUST mapearse a comprobantes fiscales con CbteTipo 11
- **AND** MUST NOT exigir columnas de alícuota IVA en el Excel

#### Scenario: Mezcla de tipos en un archivo
- **WHEN** un archivo intenta representar más de una familia de comprobante
- **THEN** el sistema MUST NOT soportarlo en v1
- **AND** MUST indicar al operador que use archivos separados

### Requirement: Catalog mapping from template codes
Las columnas del Excel que referencian catálogos AFIP SHALL aceptar **etiquetas legibles** (texto del dropdown o nombre del término) además de códigos numéricos AFIP. El sistema MUST resolver cada valor al término de taxonomía correspondiente antes de emitir.

#### Scenario: Valor desde dropdown
- **WHEN** una fila trae `alicuota` = «21 %» desde la lista de la plantilla
- **THEN** el preview MUST resolver el término `arca_iva_alicuota` con AFIP id 5
- **AND** la emisión MUST usar ese término en el comprobante

#### Scenario: Código numérico legacy
- **WHEN** una fila trae un código AFIP numérico válido (p. ej. `5` en alícuota)
- **THEN** el resolver MUST seguir aceptándolo para compatibilidad con plantillas antiguas

#### Scenario: Etiqueta desconocida
- **WHEN** una fila trae un valor de catálogo que no coincide con ningún término del sitio
- **THEN** el preview MUST marcar la fila con error bloqueante
- **AND** MUST indicar la columna y el valor rechazado

## ADDED Requirements

### Requirement: Batch defaults on upload form
El formulario de importación SHALL ofrecer defaults de lote aplicables a todas las filas cuando la columna correspondiente esté vacía: concepto, moneda y (para plantilla con IVA) alícuota por defecto.

#### Scenario: Concepto vacío en fila
- **WHEN** el operador eligió concepto por defecto «Servicios» y una fila no trae concepto
- **THEN** el preview MUST usar el término Servicios para esa fila

#### Scenario: Moneda por defecto
- **WHEN** el operador eligió moneda PES y la plantilla no incluye columna moneda
- **THEN** cada fila MUST resolverse con moneda PES

### Requirement: CUIT inference for document type
El sistema SHALL inferir `doc_tipo` desde el valor de la columna `cuit` cuando no se informe explícitamente.

#### Scenario: CUIT de 11 dígitos
- **WHEN** la columna `cuit` contiene 11 dígitos numéricos
- **THEN** el sistema MUST usar doc_tipo AFIP 80 (CUIT)

#### Scenario: Documento no reconocible
- **WHEN** el valor no permite inferir doc_tipo
- **THEN** el preview MUST marcar error bloqueante con mensaje en español

### Requirement: Template catalog sheet
Cada plantilla generada SHALL incluir una hoja de catálogos del sitio usada por los dropdowns, actualizada al momento de la descarga.

#### Scenario: Catálogos al día
- **WHEN** se agrega un término nuevo a `arca_iva_alicuota` en el sitio y el operador descarga de nuevo la plantilla Factura B
- **THEN** el dropdown de alícuota MUST incluir el nuevo término si es un id WSFE válido para emisión

### Requirement: Legacy generic template compatibility
El parser SHALL seguir aceptando la plantilla genérica v1 (encabezados `tipo`, `doc_tipo`, etc.) para archivos ya en circulación, sin requerir migración inmediata.

#### Scenario: Archivo v1 existente
- **WHEN** el operador sube un Excel con encabezados de la plantilla genérica v1
- **THEN** el sistema MUST procesarlo con las reglas del parser v1
- **AND** MUST NOT exigir selector de familia de plantilla nueva si detecta formato legacy automáticamente
