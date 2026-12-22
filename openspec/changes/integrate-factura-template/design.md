## Context

Ver `proposal.md`. `arca_ws_template` es un submódulo opcional con entidad `factura_template` (solo `label` + `status` en install). `ComprobanteMonthlyCopyPreparer` ya clona y limpia CAE; es el patrón a seguir para copiar valores sin WSFE (`ComprobanteWsfeIssuer::skipOnceForEntity`).

Código en paquete `ideasorange/arca-ws`; habilitación en ManageIO.

## Goals / Non-Goals

**Goals:**
- Shipped fields en plantilla alineados con comprobante fiscal.
- Applicator service + form UX (select + apply).
- Release minor del paquete; enable module en ManageIO.

**Non-goals:**
- AJAX fancy si un submit dedicado alcanza.
- Mapeo dinámico Field UI genérico en v1 (lista fija de campos compartidos).

## Decisions

1. **Campos install en `factura_template` (mismos storages que comprobante donde existan)**
   - `field_arca_detalle`, `field_arca_concepto`, `field_arca_condicion_venta`, `field_arca_servicio_rubro`, `field_arca_fch_serv_desde`, `field_arca_fch_serv_hasta`, `field_arca_fch_vto_pago`, `field_arca_imp_neto`, `field_arca_imp_total`, `field_arca_mon_id`, `field_arca_mon_cotiz`
   - Reutilizar field storage de `comprobante` (mismo machine name, entity type `factura_template`).
   - *Alternativa:* duplicar storages — descartada por drift.

2. **`FacturaTemplateApplicator`**
   - `apply(FacturaTemplateInterface $template, ContentEntityInterface $comprobante): void`
   - Solo bundle `comprobante`; skip si tiene CAE.
   - Copiar campo a campo si ambos existen y plantilla no vacía; no tocar CAE, número, resultado, asociados ni `field_arca_cbte_fch` (fecha del comprobante).
   - *Alternativa:* duplicate entity — demasiado para “rellenar form”.

3. **Formulario comprobante**
   - `hook_form_alter` en `arca_ws_template.module` sobre `comprobante` add/edit.
   - Entity autocomplete de plantillas activas (`status=1`) + botón «Aplicar plantilla» (submit con `#limit_validation_errors` mínimos).
   - Handler llama applicator + `ComprobanteWsfeIssuer::skipOnceForEntity` + rebuild form / messenger.
   - Ocultar bloque si comprobante tiene CAE.

4. **Versión paquete**
   - Bump `1.7.0` (feature visible + config install nueva).

## Risks / Trade-offs

- **[Riesgo] Field storage compartido entre entity types** → Drupal lo permite si el storage es genérico; verificar que storages `comprobante.*` acepten `factura_template` en `target_type` o usar storages sin bundle lock.
- **[Riesgo] Plantilla con receptor distinto** → v1 no copia receptor/CUIT (solo datos de línea, concepto, servicio, importes y moneda); evita pisar padrón.
- **[Trade-off] Lista fija de campos** → Menos flexible que mapeo UI; suficiente para mensualidad típica con concepto Servicios.

## Migration Plan

1. Implementar en paquete + tag release.
2. `composer update`, `drush en arca_ws_template`, `drush cr`.
3. Crear plantilla de prueba; aplicar en comprobante nuevo; verificar no WSFE.
4. Rollback: deshabilitar módulo; revertir composer.

## Open Questions

- (ninguna — v1 incluye rubro de servicio y fechas de período/vencimiento de pago)
