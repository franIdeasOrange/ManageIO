## Context

Ver `proposal.md`. Hoy existen tres caminos para repetir un comprobante:

- **Copia mensual** (`ComprobanteMonthlyCopyPreparer` + ruta `/copia-mensual` + form mode `monthly_copy`): clona, limpia ARCA, recalcula fechas/período, sincroniza padrón, form reducido.
- **Duplicar** (VBO `arca_ws_comprobante_duplicate_without_arca_response`): clon bruto, guarda borrador, fechas viejas.
- **Plantilla** (`arca_ws_template`): preset sin cliente; habilitado en ManageIO pero no aporta al flujo mensual acordado.

El listado ManageIO (`views.view.comprobantes`) expone **ambos**: columna «Copia mensual» (siempre visible) y VBO duplicar.

`ComprobanteMonthlyCopyPreparer` hoy usa `now` para fecha comprobante y mes anterior relativo a `now`, no relativo a la fecha que el operador elige en el form.

## Goals / Non-Goals

**Goals:**
- Copia mensual como único camino visible para recurrencia mensual desde `/comprobantes`.
- Elegibilidad: fiscal con CAE; no fiscal con `field_arca_cbte_nro` > 0.
- Fechas/período anclados a `field_arca_cbte_fch` del borrador (default hoy); servicio = mes calendario completo anterior.
- Form `monthly_copy` centrado en revisión: fecha comprobante, fechas servicio, importe total, detalle.
- Deshabilitar `arca_ws_template` en ManageIO.
- Quitar VBO duplicar de la vista ManageIO (y del optional del paquete si aplica).

**Non-Goals:**
- Local task en ficha canónica.
- AJAX en vivo al cambiar fecha (v1: recalcular en submit del preparer al abrir; si hace falta recalcular al cambiar fecha en form, usar `#ajax` o validate — ver decisión 3).
- Eliminar plugin duplicar del código.
- Archivar `integrate-factura-template` (puede hacerse aparte).

## Decisions

1. **Criterio «emitido»**
   - Fiscal: `field_arca_cae` no vacío.
   - No fiscal: `field_arca_cbte_nro` > 0.
   - Implementar en helper `ComprobanteMonthlyCopyEligibility` (paquete) reutilizado por Views (custom field o `#pre_render`) y por `_entity_access` / controller guard en la ruta.
   - *Alternativa:* solo ocultar en Views — descartada; la ruta seguiría accesible por URL.

2. **Visibilidad en listado**
   - Mantener columna «Copia mensual»; renderizar enlace solo si `isEligible($entity)`.
   - Quitar `arca_ws_comprobante_duplicate_without_arca_response` de `selected_actions` en `views.view.comprobantes` (ManageIO cex) y en `config/optional/views.view.comprobantes.yml` del paquete.
   - *Alternativa:* renombrar a «Facturar mes» — descartada; el usuario confirmó «Copia mensual».

3. **Reglas de fechas y período**
   - Al **abrir** copia mensual: `cbte_fch` = hoy; `fch_serv_desde/hasta` = primer/último día del mes anterior a `cbte_fch`; `fch_vto_pago` = `cbte_fch`; detalle con `PERIODO mm/yyyy` del mes de servicio.
   - Al **cambiar** `field_arca_cbte_fch` en el form reducido antes de guardar: recalcular servicio y período en `validateForm` o `#ajax` del `ComprobanteMonthlyCopyQuickForm` (misma lógica extraída a método en preparer, p. ej. `applyPeriodFromCbteFch($entity, \DateTimeInterface $cbteFch)`).
   - *Alternativa:* solo al abrir, sin recalcular al editar fecha — descartada por requisito del usuario.

4. **Importe en form reducido**
   - Mantener `field_arca_imp_total` visible; neto/IVA ocultos y copiados del origen (comportamiento actual). Si el operador cambia total en mensualidad atípica, validación WSFE al generar CAE sigue aplicando en fiscal.
   - *Alternativa:* mostrar también neto — fuera de v1 salvo que prueben que lo necesitan.

5. **Deshabilitar plantilla**
   - `ddev drush pmu arca_ws_template -y` en ManageIO; exportar `core.extension.yml` si queda en config sync.
   - No quitar el submódulo del paquete Composer.
   - Form alter de plantilla deja de cargarse al deshabilitar el módulo.

6. **Release paquete**
   - Bump minor (p. ej. 1.8.0): preparer, eligibility, optional view, posible test unitario de fechas.

## Risks / Trade-offs

- **[Riesgo] URL directa a copia-mensual sobre no emitido** → Guard en controller o access checker que rechace con mensaje.
- **[Riesgo] Cambiar total sin ajustar neto/IVA en fiscal** → Documentar que revisión de importes completos es en ficha tras guardar borrador si hace falta; v1 solo expone total en form reducido.
- **[Trade-off] Duplicar solo oculto** → Sigue disponible vía Drush/plugin para casos excepcionales; no es el camino documentado.

## Migration Plan

1. Implementar en paquete + tag release.
2. `composer update ideasorange/arca-ws` en ManageIO.
3. `drush pmu arca_ws_template`, ajustar vista comprobantes, `drush cex`.
4. Probar: fiscal con CAE → copia mensual → fechas/período → guardar → generar CAE; no fiscal numerado → mismo flujo sin WSFE; fila sin emisión sin enlace; duplicar ausente del VBO.

## Open Questions

- Ninguna bloqueante; entrada desde ficha canónica queda para un change posterior si hace falta.
