## Why

La vista canónica del comprobante en pantalla muestra una lista vertical de campos Drupal centrada y estrecha (`comprobante-read-view`, ~54rem). El PDF ya usa un layout tipo comprobante AFIP (`comprobante-pdf.html.twig`), pero pantalla e impresión no coinciden. Los operadores ven algo que no se parece a una factura argentina y perciben el documento como “chico y feo” dentro del admin Gin.

## What Changes

- **Unificar render en pantalla con el layout fiscal del PDF**: reutilizar `ComprobantePdfInvoiceBuilder` y el template de factura en el view mode `default` (fiscal y no fiscal), en lugar del dump de fields con CSS encima.
- **Presentación tipo hoja A4 en admin**: ancho útil ~A4, fondo de página gris suave, hoja blanca con sombra; dejar de centrar una tarjeta estrecha.
- **Barra de acciones sobre el documento**: editar, descargar PDF, generar comprobante (si aplica) y accesos existentes; oculta al imprimir desde el navegador.
- **Indicador de estado**: badge visible (sin CAE / autorizado / rechazado) fuera del área del documento.
- **CSS pantalla** complementario al PDF (responsive, tipografía legible, QR visible) sin romper Dompdf.
- **Impresión desde navegador** (`@media print`): solo la hoja del comprobante, sin toolbar Gin ni acciones.

## Capabilities

### New Capabilities

_(ninguna)_

### Modified Capabilities

- `arca/comprobante`: vista canónica en pantalla WYSIWYG respecto del PDF; barra de acciones y estado; impresión browser.
- `arca/comprobante-no-fiscal`: misma presentación unificada en pantalla (letra X, sin QR ARCA).

## Non-goals

- Rediseñar desde cero el template PDF (solo ajustes menores compartidos si hace falta).
- Personalización por emisor (logo, colores de marca) en v1.
- Vista canónica distinta para roles distintos.
- Cambiar el listado `/comprobantes` (solo la ficha del comprobante).
- Sustituir Entity Print por otro motor PDF.

## Impact

- Paquete `ideasorange/arca-ws` (`arca_ws_comprobante`): `hook_entity_view_alter`, templates/CSS, posible renombre de theme hook a uno neutro (`comprobante_invoice`), tests.
- ManageIO (`gin_custom` opcional): ancho de región de contenido en rutas de comprobante si Gin limita el canvas.
- Release menor del paquete (feature visible en UI).
- Specs: deltas en `arca/comprobante` y `arca/comprobante-no-fiscal`.
