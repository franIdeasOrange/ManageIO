## Why

Al consultar el padrón desde el alta de comprobante, el texto de condición IVA de ARCA a menudo no matchea un término de `arca_condicion_iva_receptor` (`tid` null). El operador guarda sin IVA o con uno incorrecto y WSFE responde 10243. En homologación, muchos CUITs de prueba devuelven SOAP vacío y el mensaje no ayuda a elegir un documento que sí tenga datos.

## What Changes

- Ampliar el emparejado de condición IVA del padrón a los términos del catálogo: alias de leyendas AFIP frecuentes (`IVA`, `Responsable Inscripto`, `Monotributo`, `Consumidor Final`, `Exento`, etc.) además del match por nombre.
- Si hay datos de persona pero no hay match de IVA, rellenar razón social y domicilio, **no** inventar un término, y avisar con el texto crudo del padrón para que el operador elija a mano.
- Si la consulta no aporta datos interpretables, el mensaje de error SHALL ser específico. En ambiente de homologación, MAY incluir CUITs de prueba conocidos que sí responden (sin usarlos como receptor automático).
- Tests unitarios del matcher con los casos que hoy fallan.

## Non-goals

- No habilitar ni integrar `arca_ws_template`.
- No cambiar tipos WSFE ni `CbtesAsoc`.
- No rellenar IVA “por defecto” (p. ej. Consumidor Final) cuando no hay match.
- No arreglar el padrón de homologación de AFIP ni cachear constancias.
- No cambiar vocabularios de taxonomía ni IDs AFIP de catálogo.

## Capabilities

### New Capabilities

- (ninguna)

### Modified Capabilities

- `arca/ws-client`: consulta de padrón MUST mapear IVA a término cuando el texto es reconocible; MUST NOT inventar término; MUST informar vacío vs error de red; en homologación MAY orientar con CUITs de prueba.
- `arca/comprobante`: el botón de padrón del receptor MUST aplicar razón/domicilio aunque falle el IVA, y MUST dejar visible el texto de IVA del padrón cuando no hay `tid`.

## Impact

- Paquete `ideasorange/arca-ws`: `ArcaIvaReceptorTermMatcher`, `ArcaPersonaLookupController`, JS `arca-persona-client.js`, `ComprobanteReceptorPadronSync`.
- ManageIO: bump menor del paquete y `composer.lock` al aplicar.
- Sin cambios de config YAML de campos, salvo copy de ayuda del botón si se exporta.
