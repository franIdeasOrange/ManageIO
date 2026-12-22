## 1. Paquete — dependencias y modelo de lote

- [x] 1.1 Agregar `phpoffice/phpspreadsheet` al `composer.json` del paquete y verificar `composer install` en DDEV
- [x] 1.2 Entidad o storage `bulk_import` + permiso `bulk import comprobantes`; verificar `drush php:eval` que persiste un lote de prueba
- [x] 1.3 Guardar archivo subido en `private://` vinculado al lote; verificar que el URI existe tras upload de prueba

## 2. Paquete — plantilla y parser Excel

- [x] 2.1 Generador de plantilla `.xlsx` descargable con columnas v1 (design §5); verificar descarga desde ruta admin
- [x] 2.2 `BulkImportRowParser`: leer hoja 1, validar encabezados estrictos, parsear filas; test unitario con fixture xlsx
- [x] 2.3 `BulkImportCatalogResolver`: mapear códigos AFIP → términos; test con términos existentes y error en código inválido

## 3. Paquete — mapper, huella y padrón

- [x] 3.1 `BulkImportFingerprint` + búsqueda de duplicados emitidos/borradores (fiscal y no fiscal); tests unitarios de huella
- [x] 3.2 `BulkImportRowMapper`: fila → entity comprobante (fiscal B / no fiscal); verificar campos con `drush php:eval` en fila de ejemplo
- [ ] 3.3 Integración opcional `ComprobanteReceptorPadronSync` por fila cuando checkbox activo; verificar en preview que completa razón/IVA con CUIT de homologación

## 4. Paquete — UI preview y batch

- [ ] 4.1 Formulario upload (archivo, emisor, pto vta, padrón sí/no) + acción validar; verificar redirección a preview
- [x] 4.2 Pantalla preview: tabla por fila (estado, errores, advertencias duplicado, select reutilizar/crear); verificar que errores bloqueantes deshabilitan Confirmar
- [ ] 4.3 Batch procesador: emitir fila a fila (WSFE fiscal / secuencia no fiscal), continuar ante fallo; verificar reporte final con enlaces
- [x] 4.4 Pantalla historial/detalle de lote con resultados JSON; verificar tras un import de prueba

## 5. ManageIO — habilitación

- [x] 5.1 Menú/enlace «Importación masiva» bajo comprobantes; permiso al rol operador; `drush cex` si aplica
- [x] 5.2 `composer update ideasorange/arca-ws` (release del paquete) en ManageIO

## 6. Verificación end-to-end

- [ ] 6.1 UI: descargar plantilla → completar 2 filas Factura B + 1 no fiscal → preview OK → confirmar → 3 comprobantes emitidos
- [ ] 6.2 UI: fila duplicada de comprobante ya emitido → advertencia en preview → confirmar → segundo comprobante emitido
- [ ] 6.3 UI: fila con borrador incompleto previo → elegir reutilizar → emite sobre el mismo id
- [ ] 6.4 `ddev openspec validate bulk-comprobante-excel-import`
