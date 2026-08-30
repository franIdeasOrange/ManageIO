## 1. Validar deltas contra el paquete

- [x] 1.1 Confirmar que `web/modules/contrib/arca_ws` está instalado (Composer `ideasorange/arca-ws` ^1.4) y que `arca_ws` + `arca_ws_comprobante` están en `core.extension.yml`
- [x] 1.2 Contrastar `specs/arca/ws-client/spec.md` con WSAA, `arca_service` y padrón en contrib (sin cambiar PHP)
- [x] 1.3 Contrastar `specs/arca/emitter/spec.md` con la entidad emisor y paths de certs (sin versionar secretos)
- [x] 1.4 Contrastar `specs/arca/catalogs/spec.md` con los vocabularios `arca_*` en `config/sync` y `config/install` del paquete
- [x] 1.5 Contrastar `specs/arca/comprobante/spec.md` con emisión WSFE (tipos 6 y 11), skip de copia/duplicado y PDF/QR
- [x] 1.6 Contrastar `specs/arca/comprobante-no-fiscal/spec.md` con secuencia local y ausencia de WSFE
- [x] 1.7 Contrastar el MODIFIED de `project-conventions` con el stub vacío `web/modules/custom/arca_ws`

## 2. Validate OpenSpec

- [x] 2.1 Correr `ddev openspec validate document-arca-ws` y corregir redacciones si falla
- [x] 2.2 Correr `ddev openspec status --change document-arca-ws` y confirmar artefactos complete

## 3. Publicar main specs

- [x] 3.1 Ejecutar `/opsx-archive` (sync de deltas a `openspec/specs/`) sin tocar PHP ni `config/sync`
- [x] 3.2 Verificar `ddev openspec list --specs` incluye `arca/ws-client`, `arca/emitter`, `arca/catalogs`, `arca/comprobante`, `arca/comprobante-no-fiscal` y `project-conventions`
- [x] 3.3 Verificar `ddev openspec validate --specs` pasa
