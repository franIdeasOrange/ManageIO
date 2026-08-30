## Context

Ver `proposal.md`. Hoy `ComprobanteFeCAEReqBuilder` solo construye `FeCAEReq` para CbteTipo 6 y 11; el resto lanza excepción. `EmitterInvoiceLetterRules` y `ComprobanteInvoiceIvaVisibility` ya conocen letras A/B/C y tipos 1–3 / 6–8 / 11–13 para UI/PDF. `cmpClaseExpectedForCbteTipo` ya valida clase `amc` para tipo 1 pero no hay builder ni emisión. No existen campos de comprobante asociado en la entity `comprobante`.

Código de producto en `ideasorange/arca-ws` (`web/modules/contrib/arca_ws`), según `project-conventions`.

## Goals / Non-Goals

**Goals:**
- Emitir WSFE para CbteTipo 1–3, 6–8, 11–13 con la misma semántica de guardado/reenvío que B/C actuales.
- Modelar `CbtesAsoc` en la entity y formulario fiscal.
- Reutilizar builders por “plantilla de letra” (A con IVA, B con IVA, C sin IVA) en lugar de nueve métodos duplicados.
- Cubrir con tests unitarios del builder y validaciones del issuer.

**Non-Goals:**
- Clase E/M, FCE, comprobantes en moneda extranjera con reglas especiales no ya soportadas.
- Cambios en WSAA, padrón o emisor.
- Habilitar `arca_ws_template`.

## Decisions

1. **Implementar en el paquete contrib, no en `custom/arca_ws`**
   - *Rationale:* convención de proyecto y único lugar versionado del producto ARCA.
   - *Alternativa:* parche solo en ManageIO — descartada por duplicación.

2. **Refactor `ComprobanteFeCAEReqBuilder` por letra + rol (factura / ND / NC)**
   - Mapear CbteTipo → letra (`EmitterInvoiceLetterRules::letterFromCbteAfipId`) y rol (factura vs ND vs NC).
   - Factura A/B: reutilizar lógica actual de Factura B (neto + IVA). Factura C / ND C / NC C: reutilizar Factura C.
   - ND/NC agregan nodo `CbtesAsoc` desde referencia(s) en entity.
   - *Alternativa:* nueve métodos `buildNotaCreditoB`… — más copia, más riesgo de drift.

3. **Campo de asociados: referencia a entity `comprobante` (cardinalidad ≥1)**
   - Machine name propuesto: `field_arca_cbtes_asoc` (entity reference, bundle `comprobante`, múltiple).
   - Widget en formulario fiscal; obligatorio cuando CbteTipo ∈ {2,3,7,8,12,13}.
   - Al armar `CbtesAsoc`, leer `field_arca_cbte_tipo`, `field_arca_pto_vta`, `field_arca_cbte_nro` y CAE del target; omitir targets sin CAE.
   - *Alternativa:* campos sueltos (tipo/pv/nro manuales) — peor UX y más errores AFIP.

4. **Validación de condición IVA receptor ampliada**
   - Extender `cmpClaseExpectedForCbteTipo` para todos los tipos soportados: A/M/C (`amc`) para 1–3; B/C (`bc`) para 6–8; C sin IVA para 11–13 (misma regla que hoy 11).
   - Mensajes de error alineados con AFIP 10243.

5. **Copia mensual / duplicar**
   - Al clonar NC/ND, limpiar asociados o exigir re-selección manual (preferir limpiar para evitar referencias cruzadas obsoletas).

6. **Versión del paquete**
   - Bump minor en `ideasorange/arca-ws` (p. ej. 1.5.0) y actualizar `composer.lock` en ManageIO al aplicar.

## Risks / Trade-offs

- **[Riesgo] Reglas AFIP distintas por tipo dentro de la misma letra** → Mitigación: tests con fixtures WSFE del paquete; homologación manual con emisor de prueba antes de marcar hecho.
- **[Riesgo] Múltiples asociados** → Mitigación: v1 soporta lista pero UI puede limitar a uno; spec exige ≥1; WSFE acepta varios si el formulario los permite.
- **[Riesgo] Contrib gitignored en ManageIO** → Mitigación: desarrollo en checkout del repo `arca-ws-module` o path repository; en apply documentar flujo de release del paquete.
- **[Trade-off] Sin soporte E/M** → Catálogo sigue mostrándolos; emisión sigue rechazando con mensaje claro.

## Migration Plan

1. Implementar y testear en paquete `ideasorange/arca-ws`.
2. Publicar/instalar versión nueva vía Composer en ManageIO.
3. `ddev drush updb -y` (install hooks de campos si aplica) y `ddev drush cex -y` para nuevos field config.
4. Verificar emisión en homologación: Factura A, NC B sobre Factura B existente.
5. Rollback: revertir versión Composer y `cim` de config de campos (comprobantes NC/ND sin asociados quedarían no emitibles).

## Open Questions

- ¿ManageIO necesita desde el día uno NC/ND con **varios** asociados en UI, o alcanza un solo comprobante referenciado?
- ¿El desarrollo del paquete se hace en el repo `arca-ws-module` con path Composer local, o directamente en `contrib` del DDEV?
