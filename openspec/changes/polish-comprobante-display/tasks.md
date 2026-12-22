## 1. Paquete — renderer unificado

- [x] 1.1 Renombrar o aliasar theme hook `comprobante_pdf` → `comprobante_invoice`; template `comprobante-invoice.html.twig` (contenido equivalente al PDF actual); mantener compatibilidad Entity Print
- [x] 1.2 Extraer CSS base a `comprobante-invoice.css`; actualizar inline PDF preprocess; verificar PDF con CAE sin regresión visual
- [x] 1.3 Refactor `hook_entity_view_alter`: en `default`/`full` renderizar `#theme comprobante_invoice` vía builder en lugar de fields + `comprobante-read-view`; verificar fiscal y no fiscal en canonical

## 2. Paquete — pantalla y acciones

- [x] 2.1 Crear `comprobante-invoice-screen.css` + wrapper (toolbar, canvas, sheet); hoja ~A4, fondo gris admin; dejar de usar `max-width: 54rem` centrado
- [x] 2.2 Barra de acciones: Editar, Descargar PDF, `ComprobanteEmitFinalizeForm` cuando corresponda; badge de estado (borrador / autorizado / rechazado / numerado)
- [x] 2.3 `@media print`: ocultar toolbar Gin y acciones; mostrar solo la hoja; verificar Ctrl+P en canonical
- [x] 2.4 Responsive básico (&lt;768px): sheet full-width, tabla de líneas con scroll horizontal si hace falta

## 3. Paquete — tests y limpieza

- [x] 3.1 Test kernel o unit: view mode default devuelve theme `comprobante_invoice` y variables del builder; cache tags del emisor presentes
- [x] 3.2 Deprecar o eliminar adjunto `comprobante_read_view` si no quedan usos; documentar en CHANGELOG del paquete
- [x] 3.3 Bump minor `ideasorange/arca-ws`, tag; `composer update` en ManageIO

## 4. ManageIO — Gin (si hace falta)

- [x] 4.1 Si el canvas queda angosto tras 2.x, regla en `gin_custom` para ruta canonical comprobante (ancho región contenido); verificar en `/comprobante/{id}` con toolbar horizontal
- [x] 4.2 `ddev drush cex -y` solo si hubo cambios de config

## 5. Verificación end-to-end

- [x] 5.1 UI: comprobante fiscal con CAE — pantalla coincide con PDF (masthead, letra, QR, totales)
- [x] 5.2 UI: borrador sin CAE — badge «Borrador», form generar en toolbar, sin QR de autorización
- [x] 5.3 UI: comprobante rechazado — badge y observaciones visibles
- [x] 5.4 UI: no fiscal numerado — letra X, sin CAE/QR ARCA
- [x] 5.5 Entity Print: descarga PDF desde listado y toolbar sin cambios funcionales
- [x] 5.6 `ddev openspec validate polish-comprobante-display` (o revisión manual de artefactos)
