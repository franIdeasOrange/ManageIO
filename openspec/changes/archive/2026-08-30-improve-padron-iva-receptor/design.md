## Context

Ver `proposal.md`. Hoy `ArcaIvaReceptorTermMatcher` normaliza texto y puntúa por igualdad o `str_contains` con umbral ≥4. Leyendas cortas como «IVA» o desalineadas con los labels del vocabulario (`IVA Responsable Inscripto [1]`) fallan o no matchean. `ArcaPersonaLookupController` responde 422 cuando `hasMeaningfulData()` es false, con un mensaje genérico. El JS del receptor solo setea IVA si vienen `ivaCondReceptorTid` + label; no avisa el texto crudo cuando el match falla pero sí hay razón/domicilio. `ComprobanteReceptorPadronSync` (copia mensual) usa el mismo matcher.

Código en `ideasorange/arca-ws` (`web/modules/contrib/arca_ws`).

## Goals / Non-Goals

**Goals:**
- Emparejar condiciones IVA frecuentes del padrón a `field_arca_afip_id` / nombre de término sin inventar.
- Respuesta JSON y mensajes de UI que diferencien: match OK / datos parciales / vacío en homo / error de transporte.
- Misma semántica en botón AJAX del comprobante y en sync server-side.

**Non-Goals:**
- Cambiar el parser SOAP salvo que falte un campo ya presente en la respuesta.
- Lista de CUITs de homo editable por config (constante/documentada en código basta).
- Auto-sugerir Consumidor Final u otro fallback.

## Decisions

1. **Alias map → AFIP id del término, no fuzzy libre**
   - Tabla estática de frases normalizadas → `field_arca_afip_id` (1, 4, 5, 6, …). Si el needle matchea un alias, elegir el término con ese id. Si no, conservar match por nombre exacto / contención, pero **rechazar** needles demasiado cortos o solo «iva».
   - *Alternativa:* bajar el umbral de score — aumenta falsos positivos (p. ej. «IVA» → primer término que contiene «iva»).

2. **Respuesta JSON con `matchStatus`**
   - `ok: true` cuando hay al menos un dato usable (igual que hoy `hasMeaningfulData`).
   - Campos: `condicionIva`, `ivaCondReceptorTid`, `ivaCondReceptorLabel`, `ivaMatch: 'matched'|'unmatched'|'empty'`.
   - `ok: false` + `errorCode: 'empty_padron'|'transport'` para vacío vs red/WSAA.
   - En homologación y `empty_padron`, incluir `homologacionHints: string[]` (CUITs documentados, p. ej. los que ya usamos en pruebas).
   - *Alternativa:* siempre 200 con flags — peor para el JS actual que trata `!body.ok` como error.

3. **JS receptor: tres mensajes**
   - Match: status como hoy.
   - Unmatched: warning con `condicionIva` crudo; no tocar el autocomplete de IVA.
   - Empty: error con hints si vienen.
   - Misma lógica de fill de razón/domicilio; no inventar IVA.

4. **Versión paquete**
   - Bump patch/minor `1.5.x` → `1.6.0` (comportamiento observable de API/UI) y actualizar `composer.lock` en ManageIO.

## Risks / Trade-offs

- **[Riesgo] Alias desactualizado vs leyenda nueva de AFIP** → Mitigación: tests con fixtures; fallback a match por nombre; mensaje unmatched con texto crudo.
- **[Riesgo] CUITs de homo dejan de responder** → Mitigación: hints son orientación, no garantía; mensaje sigue siendo «sin datos».
- **[Trade-off] No inventar IVA** → El operador aún debe elegir a mano en unmatched; menos rechazos 10243 por tid erróneo.

## Migration Plan

1. Implementar matcher + controller + JS + sync en el repo del paquete.
2. Tests unitarios del matcher (alias, genérico, vacío).
3. Tag release e instalar en ManageIO; `drush cr`.
4. Verificar UI: CUIT con datos + IVA match; CUIT con datos sin match (o mock); CUIT vacío en homo.
5. Rollback: revertir versión Composer.

## Open Questions

- Ninguna que bloquee specs o tasks: la lista concreta de CUITs de hint se fija en apply con los que ya validamos en DDEV.
