## Why

El desarrollo ARCA/AFIP ya no vive en `web/modules/custom/arca_ws` (stub vacío): se extrajo al paquete first-party `ideasorange/arca-ws` (`web/modules/contrib/arca_ws`). ManageIO no tiene specs de comportamiento de ese producto; solo convenciones de proyecto y docs de operador en el paquete. Hace falta un baseline OpenSpec del módulo tal como existe hoy, para que los próximos changes sean deltas y no redescubrimiento.

## What Changes

- Capturar el comportamiento **actual** del paquete `ideasorange/arca-ws` (módulos `arca_ws` y `arca_ws_comprobante`) como main specs en este repo.
- Ajustar la convención de proyecto: ARCA se desarrolla y documenta en el paquete contrib, no en el stub custom.
- No hay cambio de PHP, config de sitio, ni APIs AFIP. Este change es solo artefactos OpenSpec.
- Tras archive, los próximos features ARCA modifican estos specs en vez de inventar el dominio.

## Capabilities

### New Capabilities

- `arca/ws-client`: WSAA, servicios de negocio (`arca_service`), ambiente homo/prod, tickets y consulta padrón.
- `arca/emitter`: entidad emisor (`arca_emitter`), certificados por path, CUIT y datos fiscales del emisor.
- `arca/catalogs`: taxonomías AFIP `arca_*` y su uso como catálogo (CbteTipo, concepto, IVA, moneda, DocTipo, condición receptor, rubro).
- `arca/comprobante`: entity `comprobante` bundle fiscal, emisión WSFE/CAE en presave, PDF/QR, copia mensual y duplicado con skip.
- `arca/comprobante-no-fiscal`: bundle interno (letra X), secuencia local, nunca WSFE.

### Modified Capabilities

- `project-conventions`: la integración ARCA SHALL ser el paquete Composer `ideasorange/arca-ws` en contrib; `web/modules/custom/arca_ws` no es el módulo de producto (queda como stub residual de la extracción).

## Non-goals

- No mover OpenSpec al repo `arca-ws-module` (queda para un change futuro si se reusa el paquete en otros hosts).
- No implementar tipos WSFE más allá de los que el código emite hoy (Factura B / C).
- No cambiar ambiente (`production` en este sitio), certs, ni habilitar `arca_ws_template`.
- No borrar el stub `web/modules/custom/arca_ws`.
- No reescribir `MANUAL.md` / `INSTALACION-ARCA.md` del paquete.

## Impact

- Artefactos: `openspec/specs/arca/*` y delta en `project-conventions`.
- Código de producto: ninguno. Lectura de `web/modules/contrib/arca_ws` (gitignored) y `config/sync` como fuente de verdad del comportamiento actual.
- Sitio ManageIO (emisor `default`, CUIT, `environment: production`) se menciona como instancia, no como requisito del módulo.
