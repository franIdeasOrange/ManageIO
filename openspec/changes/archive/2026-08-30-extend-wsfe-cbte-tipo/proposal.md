## Why

El baseline ARCA documenta emisión WSFE automática solo para Factura B (CbteTipo 6) y Factura C (CbteTipo 11). El catálogo `arca_cbte_tipo`, el PDF y reglas de letra ya contemplan Factura/NC/ND clase A, B y C, pero `ComprobanteFeCAEReqBuilder` rechaza cualquier otro tipo. ManageIO necesita emitir el resto de la familia fiscal habitual (Factura A y notas de crédito/débito asociadas) sin trabajo manual fuera del flujo de comprobante.

## What Changes

- Extender la emisión automática WSFE en el paquete `ideasorange/arca-ws` a los CbteTipo clase A, B y C de Factura, Nota de Débito y Nota de Crédito (1–3, 6–8, 11–13).
- Agregar campos y validación para comprobantes asociados (`CbtesAsoc`) requeridos por NC/ND.
- Ajustar validaciones de condición IVA del receptor y armado de importes/IVA según la letra del comprobante (reutilizando reglas ya presentes para B/C y `EmitterInvoiceLetterRules`).
- Ampliar tests unitarios/funcionales del builder y del issuer en el paquete contrib.
- Actualizar el requirement de tipos autorizados en `arca/comprobante` (delta spec).

## Capabilities

### New Capabilities

_(ninguna — el dominio ya existe en `arca/comprobante`)_

### Modified Capabilities

- `arca/comprobante`: ampliar tipos WSFE soportados; exigir comprobante(s) asociado(s) para NC/ND; escenarios de validación y emisión por letra A/B/C.

## Non-goals

- Tipos clase E o M (19–21, 51–53) y comprobantes MiPyME/FCE u otros fuera de la familia 1–3 / 6–8 / 11–13.
- Habilitar `arca_ws_template` o cambiar plantillas PDF más allá de lo necesario para los nuevos tipos.
- Cambiar ambiente ARCA, certificados o configuración de emisor del sitio.
- Mover specs OpenSpec al repo `arca-ws-module` (sigue en ManageIO por ahora).
- Mejoras de UX generales del comprobante (listados, VBO, copia mensual) — ya cubiertas en el baseline.

## Impact

- Código de producto: `web/modules/contrib/arca_ws` (`arca_ws_comprobante`, principalmente `ComprobanteFeCAEReqBuilder`, `ComprobanteWsfeIssuer`, formularios y tests).
- Config de sitio: posibles nuevos campos en la entity `comprobante` (export `config/sync` tras implementar).
- Specs: delta en `openspec/specs/arca/comprobante/spec.md`.
- Sin cambios en `arca/ws-client`, `arca/emitter`, `arca/catalogs` ni `arca/comprobante-no-fiscal`, salvo reexport de config si el paquete agrega field storage compartido.
