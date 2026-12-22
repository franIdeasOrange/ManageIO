## 1. Paquete — generador multi-plantilla

- [x] 1.1 Enum `BulkImportTemplateFamily` (`fiscal_ab`, `fiscal_c`, `no_fiscal`) + mapa de encabezados por familia
- [x] 1.2 Refactor `BulkImportTemplateGenerator`: método `writeFamilyToPath(family, cbteTipo?)` con hoja Datos + hoja Catálogos
- [x] 1.3 PhpSpreadsheet: data validation (dropdown) en columnas de catálogo; verificar descarga en Excel/LibreOffice
- [x] 1.4 Filtrar alícuotas del dropdown: solo IDs WSFE emitibles (3–9, 10 exento); excluir «No gravado» 1/2/11/12 del dropdown
- [x] 1.5 Rutas/controlador: descarga por familia (`/bulk-import/template/{upload_type}`); verificar HTTP 200 (smoke `drush php:eval`)

## 2. Paquete — resolver y parser

- [x] 2.1 `BulkImportCatalogResolver::resolveByLabel(vid, string)` + normalización (trim, case, acentos básicos)
- [x] 2.2 Parser por familia: detectar encabezados simplificados vs legacy v1; mapear a `BulkImportParsedRow` interno
- [x] 2.3 Inferencia `doc_tipo` desde columna `cuit`; tests unitarios
- [x] 2.4 Cálculo neto/IVA desde `importe` + alícuota en `fiscal_ab`; preview muestra valores calculados
- [x] 2.5 Validación: encabezados MUST coincidir con familia elegida en upload; test con fixture xlsx (smoke `drush php:eval`)

## 3. Paquete — formulario upload y entidad lote

- [x] 3.1 Selector «Tipo de este archivo» (Factura A, B, C, No fiscal) + botón descarga acoplado
- [x] 3.2 Campos defaults: concepto, moneda, alícuota (solo A/B); persistir en `bulk_import` (`template_family`, `cbte_tipo_afip`, defaults JSON)
- [x] 3.3 Actualizar `BulkImportReferenceHelp` para documentar plantillas por familia (no tabla gigante de IDs)
- [x] 3.4 Compatibilidad parser legacy v1 si encabezados antiguos detectados automáticamente

## 4. Paquete — preview y mapper

- [x] 4.1 `BulkImportPreviewBuilder`: ramas por familia; Factura C sin validar IVA; A/B con neto/IVA calculados
- [x] 4.2 `BulkImportRowMapper`: Factura C sin `field_arca_iva_id`; Factura A/B con campos IVA
- [x] 4.3 Preview UI: columna «Neto / IVA» en filas fiscal_ab
- [x] 4.4 Validación Factura A: `EmitterInvoiceLetterRules` en preview

## 5. Verificación

- [ ] 5.1 UI: descargar plantilla B → completar 2 filas con dropdown alícuota → preview OK → emitir en homologación
- [ ] 5.2 UI: plantilla C → 1 fila → preview sin columnas IVA → emitir
- [ ] 5.3 UI: plantilla no fiscal → emitir con numeración interna
- [ ] 5.4 UI: subir plantilla C declarando Factura B → error claro antes de preview
- [ ] 5.5 `ddev openspec validate simplify-bulk-import-templates` (o validación manual de artefactos si CLI no disponible)
