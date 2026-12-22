## Context

Ver `proposal.md`. Hoy coexisten dos presentaciones:

| Contexto | Implementación |
|----------|----------------|
| View mode `default` / `full` | Lista de fields Drupal + `comprobante-read-view.css` (`max-width: 54rem`, centrado) |
| View mode `pdf` | `ComprobantePdfInvoiceBuilder` → `#theme comprobante_pdf` → `comprobante-pdf.html.twig` + `comprobante-pdf.css` |

El alter `arca_ws_comprobante_entity_view_alter_default_read()` envuelve fields con clase `comprobante-read-view` y adjunta acciones (`ComprobanteEmitFinalizeForm`). El PDF ya cumple layout AFIP (masthead, letra, emisor/receptor, líneas, IVA, totales, CAE, QR).

Gin admin deja mucho margen gris; la tarjeta centrada refuerza la sensación de documento pequeño.

## Goals / Non-Goals

**Goals:**
- Pantalla canónica = mismo contenido estructural que el PDF (WYSIWYG).
- Canvas tipo hoja A4 en admin (~210mm o `min(100%, 56rem)`), no tarjeta de 54rem flotando.
- Barra de acciones encima del documento; estado fiscal visible.
- Fiscal y no fiscal en el mismo renderer (letra X / sin QR ya soportados en el builder).
- `@media print` usable desde el navegador.
- Mantener cache tags del emisor y lógica de IVA (`ComprobanteInvoiceIvaVisibility`).

**Non-goals:**
- Logo por emisor, temas por cliente, editor WYSIWYG del layout.
- Cambiar Entity Print o Dompdf.
- Rediseñar la tabla de líneas multi-ítem (v1 sigue con detalle como una fila, como el PDF actual).

## Decisions

1. **Un solo builder, un solo template base**
   - En view modes `default` y `full`, reemplazar el render de fields por el mismo array que alimenta el PDF (`ComprobantePdfInvoiceBuilder::build()`).
   - Renombrar theme hook a `comprobante_invoice` (alias `comprobante_pdf` por compatibilidad) y template `comprobante-invoice.html.twig` (copiar/mover desde `comprobante-pdf.html.twig`).
   - *Alternativa:* mantener fields + CSS — descartada; no resuelve WYSIWYG.

2. **CSS en dos capas**
   - `comprobante-invoice.css`: reglas compartidas PDF + pantalla (tablas, tipografía, colores AFIP `#2c5282`).
   - `comprobante-invoice-screen.css`: solo pantalla — canvas, sombra, responsive, badge de estado, barra de acciones; importa o extiende la base.
   - Dompdf sigue recibiendo CSS inline vía `preprocess_entity_print` (solo capa base, sin screen).
   - *Alternativa:* un solo CSS — descartada; mezcla reglas que Dompdf no soporta.

3. **Wrapper de pantalla**
   - Estructura:
     ```
     .comprobante-invoice-screen
       .comprobante-invoice-screen__toolbar (acciones + badge)
       .comprobante-invoice-screen__canvas (fondo gris)
         .comprobante-invoice-screen__sheet (hoja blanca)
           [template comprobante_invoice]
     ```
   - Implementar en `hook_entity_view_alter` o `#pre_render` dedicado; no depender de `#prefix`/`#suffix` en la raíz del entity build.

4. **Acciones**
   - Mover `ComprobanteEmitFinalizeForm` a la toolbar cuando `shouldShow()`.
   - Enlaces: Editar entidad, Descargar PDF (Entity Print existente), Copia mensual si aplica (enlace desde toolbar opcional v1 — solo si ya hay ruta conocida; si no, dejar para change UX).
   - Local tasks de Drupal (Editar, etc.) pueden coexistir; la toolbar es el CTA principal sobre el documento.

5. **Estado fiscal**
   - Badge derivado de: sin CAE + sin resultado → «Borrador»; CAE presente → «Autorizado»; resultado rechazo → «Rechazado»; no fiscal numerado → «Numerado» / «Borrador» según número.
   - Colores semánticos suaves (no bloquear accesibilidad).

6. **Deprecar `comprobante-read-view`**
   - Dejar de adjuntar `comprobante_read_view` library en default/full.
   - Mantener archivo CSS un tiempo o eliminar si no hay otros usos (verificar en paquete).

7. **Gin / ManageIO**
   - Si el content region sigue estrecho, regla en `gin_custom` para `.path-comprobante` o clase body: `max-width: none` en `.region-content` / `.layout-region-node-main` solo en canonical comprobante.
   - *Alternativa:* solo ensanchar la hoja — probar primero sin tocar Gin; añadir gin_custom solo si hace falta.

8. **Release paquete**
   - Bump minor (p. ej. 1.10.0): cambio visible en UI del paquete.

## Risks / Trade-offs

- **[Riesgo] Divergencia PDF/pantalla si el template crece** → Un solo template mitiga; tests de snapshot o kernel que comparen variables del builder.
- **[Riesgo] Dompdf vs browser** → CSS base en tablas (ya usado); screen-only con flex/grid fuera del inline PDF.
- **[Riesgo] Acciones duplicadas** (local tasks + toolbar) → Toolbar clara; local tasks Gin pueden quedar arriba; aceptable en v1.
- **[Trade-off] Sin logo emisor** → Layout profesional pero genérico hasta change posterior.

## Migration Plan

1. Implementar en paquete `arca-ws` + tests.
2. Tag release; `composer update` en ManageIO.
3. `drush cr`; revisar fiscal con/sin CAE, no fiscal, rechazado.
4. Probar PDF Entity Print sigue igual; imprimir desde browser.
5. Rollback: revertir view alter a read-view (feature flag opcional solo si el equipo lo pide — no previsto en v1).

## Open Questions

- ¿Incluir en la toolbar el enlace «Copia mensual» en v1 o solo Editar + PDF + Generar? **Asunción v1:** Editar, PDF, Generar (si aplica); copia mensual sigue en listado.
