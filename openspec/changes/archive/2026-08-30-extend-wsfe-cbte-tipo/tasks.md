## 1. Paquete arca-ws — modelo de datos

- [x] 1.1 Agregar `field_arca_cbtes_asoc` (entity reference a `comprobante`, múltiple) con config install/update en `arca_ws_comprobante`
- [x] 1.2 Exponer el campo en formularios y vistas del bundle fiscal; widget con label «Comprobante(s) asociado(s)»
- [x] 1.3 En copia mensual y duplicar sin ARCA, limpiar `field_arca_cbtes_asoc` junto con CAE/número

## 2. Paquete arca-ws — builder WSFE

- [x] 2.1 Refactorizar `ComprobanteFeCAEReqBuilder` para mapear CbteTipo 1–3, 6–8, 11–13 a plantillas por letra (A/B/C) y rol (factura / ND / NC)
- [x] 2.2 Implementar armado de `CbtesAsoc` desde `field_arca_cbtes_asoc` (tipo, PtoVta, Nro, Cuit emisor)
- [x] 2.3 Ampliar `cmpClaseExpectedForCbteTipo` y mensajes 10243 para todos los tipos soportados
- [x] 2.4 Ajustar `ComprobanteWsfeIssuer` para validar asociados obligatorios en NC/ND y campos faltantes por letra

## 3. Tests y release del paquete

- [x] 3.1 Tests unitarios del builder: Factura A (1), NC B (8) y ND C (12) con y sin asociados
- [x] 3.2 Ejecutar suite de tests del paquete (`phpunit` en `arca_ws`) en verde
- [x] 3.3 Bump versión `ideasorange/arca-ws` (minor) y tag/release según flujo del repo del paquete

## 4. ManageIO — integración

- [x] 4.1 Actualizar `composer.lock` a la nueva versión del paquete e instalar en DDEV
- [x] 4.2 `ddev drush updb -y` y `ddev drush cex -y`; commitear YAML de campos/form displays nuevos
- [x] 4.3 Verificación homologación: emitir Factura A y una NC B sobre una Factura B con CAE (UI o Drush)
- [x] 4.4 Validar delta spec: `ddev openspec validate extend-wsfe-cbte-tipo`
