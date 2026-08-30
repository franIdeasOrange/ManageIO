## Context

See proposal.md (Why). El comportamiento ya está en `web/modules/contrib/arca_ws` (paquete `ideasorange/arca-ws`, gitignored) y en `config/sync`. Este change no altera ese código: solo materializa contratos OpenSpec en ManageIO.

Fuente de verdad para redactar y verificar:

- Código: `web/modules/contrib/arca_ws` (`arca_ws`, `arca_ws_comprobante`; `arca_ws_template` fuera de alcance).
- Sitio: `config/sync` (emitter, services, fields, taxonomías, `arca_ws.settings`).
- Operador: `MANUAL.md` del paquete (no se reescribe).

## Goals / Non-Goals

**Goals:**

- Dejar main specs en `openspec/specs/arca/*` más el delta de `project-conventions`.
- Que un apply/archive no toque PHP ni config Drupal.
- Que `ddev openspec validate` pase en deltas y, tras archive, en main specs.

**Non-Goals:**

- Init OpenSpec en `arca-ws-module` (otro change).
- Ampliar tipos WSFE, ambiente, template, o borrar el stub custom.

## Decisions

1. **Specs en ManageIO, no en el repo del paquete (ahora)**  
   Estamos en este host y el usuario disparó `/opsx-propose` acá. El contrato queda versionado junto al sitio.  
   *Alternativa:* init OpenSpec en `arca-ws-module`. Mejor si el paquete se reusa en varios hosts; se pospone a propósito.

2. **Cinco capabilities de producto + un MODIFIED de convenciones**  
   Corta por dominio observable (`ws-client`, `emitter`, `catalogs`, `comprobante`, `comprobante-no-fiscal`) en vez de un spec monolítico o un spec por archivo YAML.  
   *Alternativa:* un solo `arca/spec.md`. Peor para deltas futuros.

3. **Documentar solo tipos WSFE 6 y 11 como emisión automática**  
   Es el comportamiento actual del builder FeCAEReq. El catálogo puede tener más tipos; no se especifican como emitibles.  
   *Alternativa:* spec “todos los CbteTipo del vocabulario”. Mentiría.

4. **Apply = sync/archive de specs, cero código**  
   Las tasks son: releer contrib + config, ajustar redacciones si `validate` falla, `/opsx-archive` (o sync + archive). No hay `ddev drush cex` ni PR al paquete.  
   *Alternativa:* copiar specs al repo `arca-ws-module` en el mismo change. Mezclaría dos git roots.

5. **Instancia ManageIO no es requisito del módulo**  
   CUIT, emisor `default` y `environment: production` se citan como ejemplo de sitio, no como SHALL del paquete (el paquete no versiona emisores).

## Risks / Trade-offs

- [Specs en ManageIO se desvían del paquete si otro host cambia `arca-ws`] → Mitigation: próximo change puede mover el árbol `arca/` al repo del módulo; hasta entonces, versionar el paquete (`^1.4`) y revisar specs al bump.
- [El checkout contrib está gitignored; un clone sin `composer install` no puede verificar] → Mitigation: tasks asumen DDEV con el paquete instalado; no commitear contrib.
- [MANUAL.md del paquete y OpenSpec pueden divergir] → Mitigation: OpenSpec es el contrato de comportamiento; el MANUAL sigue siendo operador. No sincronizar en este change.
- [Validate `--strict` por Purpose corto] → Mitigation: cada delta nuevo ya tiene Purpose ≥50 caracteres.

## Migration Plan

1. Revisar artefacts (este change) y validar: `ddev openspec validate --change document-arca-ws`.
2. Archive con sync de deltas a `openspec/specs/`.
3. Rollback: borrar el change o revertir el commit de specs; no hay migración de datos.

## Open Questions

Ninguna que cambie specs o tasks. El destino OpenSpec en `arca-ws-module` queda explícitamente fuera.
