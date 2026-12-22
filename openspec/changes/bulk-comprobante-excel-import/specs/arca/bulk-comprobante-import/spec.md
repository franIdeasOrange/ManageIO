## Purpose

Permite a operadores autorizados cargar un lote de comprobantes desde un archivo Excel con plantilla fija, validar el lote antes de emitir y procesar fila a fila con reporte de resultados.

## ADDED Requirements

### Requirement: Bulk import admin entry point
El sistema SHALL ofrecer una pantalla de administración para importación masiva de comprobantes, accesible solo con permiso dedicado.

#### Scenario: Acceso autorizado
- **WHEN** un operador con permiso de importación masiva abre la pantalla
- **THEN** MUST poder descargar la plantilla Excel y subir un archivo `.xlsx`
- **AND** MUST elegir el emisor fiscal y el punto de venta que aplican a todo el lote

#### Scenario: Acceso denegado
- **WHEN** un usuario sin permiso intenta abrir la pantalla de importación masiva
- **THEN** el sistema MUST denegar el acceso

### Requirement: Strict Excel template
El sistema SHALL publicar una plantilla Excel descargable con columnas fijas y documentadas. El import MUST rechazar archivos que no cumplan encabezados y formato esperados.

#### Scenario: Descarga de plantilla
- **WHEN** un operador solicita la plantilla desde la pantalla de importación
- **THEN** el sistema MUST entregar un archivo `.xlsx` con los encabezados de columnas definidos para v1

#### Scenario: Archivo inválido
- **WHEN** el operador sube un Excel sin los encabezados esperados o con hoja faltante
- **THEN** el sistema MUST NOT iniciar el preview
- **AND** MUST informar el error de formato sin procesar filas

### Requirement: Preview before emission
El flujo de importación SHALL ser en dos fases: validación/preview y, solo tras confirmación explícita del operador, procesamiento con emisión.

#### Scenario: Preview con errores
- **WHEN** el operador sube un archivo y solicita validar
- **THEN** el sistema MUST analizar cada fila sin emitir comprobantes
- **AND** MUST mostrar por fila estado válido, advertencia o error con mensaje en español
- **AND** MUST impedir confirmar el lote si hay filas con error bloqueante

#### Scenario: Confirmación del lote
- **WHEN** todas las filas están válidas o solo con advertencias no bloqueantes y el operador confirma
- **THEN** el sistema MUST procesar el lote fila a fila en segundo plano (batch)
- **AND** MUST emitir cada comprobante según su tipo (fiscal con CAE o no fiscal con número interno)

### Requirement: One row one comprobante v1 scope
En v1, cada fila del Excel SHALL representar un único comprobante. El tipo fiscal soportado en importación SHALL ser Factura B (CbteTipo 6). El sistema SHALL soportar también filas de comprobante no fiscal según columna de tipo de lote.

#### Scenario: Fila fiscal Factura B
- **WHEN** una fila indica comprobante fiscal y CbteTipo 6
- **THEN** el sistema MUST mapear la fila a un comprobante del bundle `comprobante`
- **AND** MUST validar importes y alícuota IVA según reglas de Factura B antes de emitir

#### Scenario: Tipo fiscal no soportado en import
- **WHEN** una fila indica un CbteTipo distinto de 6 para importación fiscal
- **THEN** el preview MUST marcar la fila con error
- **AND** MUST informar que en v1 solo se importa Factura B

#### Scenario: Fila no fiscal
- **WHEN** una fila indica comprobante no fiscal
- **THEN** el sistema MUST mapear la fila al bundle `comprobante_no_fiscal`
- **AND** MUST asignar numeración interna al emitir sin llamar a WSFE

### Requirement: Shared emitter and point of sale per batch
Todos los comprobantes de un mismo lote SHALL usar el emisor y punto de venta elegidos en el formulario de importación, independientemente de columnas del Excel.

#### Scenario: Lote con emisor y pto vta del formulario
- **WHEN** el operador confirma un lote con emisor E y punto de venta P
- **THEN** cada comprobante creado MUST tener `field_arca_emitter` = E y `field_arca_pto_vta` = P

### Requirement: Catalog mapping from template codes
Las columnas del Excel que referencian catálogos AFIP (tipo documento, condición IVA, concepto, moneda, alícuota IVA, etc.) SHALL usar códigos numéricos AFIP o valores documentados en la plantilla. El sistema MUST resolver cada código al término de taxonomía correspondiente antes de emitir.

#### Scenario: Código AFIP válido
- **WHEN** una fila trae un código de catálogo existente en el sitio
- **THEN** el preview MUST resolver el término asociado
- **AND** la emisión MUST usar ese término en el comprobante

#### Scenario: Código AFIP desconocido
- **WHEN** una fila trae un código sin término en el sitio
- **THEN** el preview MUST marcar la fila con error bloqueante
- **AND** MUST indicar qué catálogo falló

### Requirement: Optional padron sync per row
El formulario de importación SHALL ofrecer una opción para sincronizar datos del receptor desde el padrón AFIP por CUIT en cada fila, antes de emitir.

#### Scenario: Padrón habilitado y CUIT válido
- **WHEN** el operador activa sincronización de padrón y una fila tiene CUIT receptor válido
- **THEN** el sistema MUST consultar el padrón con el emisor del lote
- **AND** MUST completar razón social, domicilio y condición IVA del receptor cuando el padrón y los matchers lo permitan, con las mismas reglas que el alta manual

#### Scenario: Padrón deshabilitado
- **WHEN** el operador no activa sincronización de padrón
- **THEN** el sistema MUST usar solo los datos explícitos de las columnas del Excel para el receptor

### Requirement: Duplicate detection in preview
Antes de emitir, el sistema SHALL detectar comprobantes existentes con la misma huella de negocio definida para importación masiva.

#### Scenario: Duplicado ya emitido
- **WHEN** el preview encuentra un comprobante existente emitido (fiscal con CAE o no fiscal con número interno > 0) con la misma huella
- **THEN** MUST mostrar advertencia en esa fila con enlace al comprobante existente
- **AND** MUST permitir al operador confirmar el lote igualmente para crear y emitir otro comprobante

#### Scenario: Borrador incompleto con misma huella
- **WHEN** el preview encuentra un borrador sin emisión completa con la misma huella
- **THEN** MUST mostrar advertencia identificando el borrador existente
- **AND** MUST ofrecer en preview reutilizar ese borrador para la fila o crear uno nuevo al confirmar (elección por fila o regla global documentada en design)

### Requirement: Row-level errors without aborting batch
Durante el procesamiento confirmado, un fallo en una fila SHALL NOT detener el resto del lote. El sistema MUST registrar el resultado de cada fila.

#### Scenario: Fila con error de emisión
- **WHEN** una fila falla al solicitar CAE o numerar no fiscal
- **THEN** el sistema MUST continuar con las siguientes filas
- **AND** MUST dejar constancia del error en el reporte del lote con número de fila y mensaje

#### Scenario: Fila exitosa
- **WHEN** una fila se emite correctamente
- **THEN** el reporte MUST incluir enlace al comprobante creado o reutilizado y su estado emitido

### Requirement: Batch audit trail
Cada importación SHALL quedar auditada: archivo original, usuario, fecha, emisor, punto de venta y resultado por fila.

#### Scenario: Archivo persistido
- **WHEN** el operador sube un Excel para validar
- **THEN** el sistema MUST guardar el archivo en almacenamiento privado asociado al lote
- **AND** MUST permitir al operador consultar el historial y el reporte del lote después del procesamiento
