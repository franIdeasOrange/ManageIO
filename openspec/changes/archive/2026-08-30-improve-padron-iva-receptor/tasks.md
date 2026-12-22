## 1. Matcher IVA (paquete arca-ws)

- [x] 1.1 Ampliar `ArcaIvaReceptorTermMatcher` con alias → `field_arca_afip_id` y rechazo de textos genéricos; verificar con unit test (RI, Monotributo, CF, Exento, «IVA» solo → null)
- [x] 1.2 Asegurar que `ComprobanteReceptorPadronSync` sigue usando el matcher y no inventa tid; verificar con revisión + caso sync en Drush o test si ya hay fixture

## 2. API y mensajes de lookup

- [x] 2.1 Extender `ArcaPersonaLookupController` con `ivaMatch`, `errorCode` y `homologacionHints` en homologación; verificar JSON vía `ddev drush`/`curl` autenticado o php:eval del servicio
- [x] 2.2 Actualizar `arca-persona-client.js` (receptor): match / unmatched con texto crudo / empty con hints; verificar en UI del formulario de comprobante

## 3. Tests y release

- [x] 3.1 Agregar/actualizar tests unitarios del matcher en el paquete y ejecutarlos en verde (o assertions equivalentes si PHPUnit no está en el host)
- [x] 3.2 Bump `ideasorange/arca-ws` a 1.6.0, tag/push en `arca-ws-module`, actualizar `composer.lock` en ManageIO; verificar `composer show ideasorange/arca-ws`

## 4. Verificación ManageIO

- [x] 4.1 UI homologación: CUIT con datos → razón/domicilio/IVA completos; verificar términos correctos
- [x] 4.2 UI homologación: CUIT vacío (p. ej. de lista A4 que no responde) → mensaje empty + hints, sin tocar campos
- [x] 4.3 Validar change: `ddev openspec validate improve-padron-iva-receptor`
