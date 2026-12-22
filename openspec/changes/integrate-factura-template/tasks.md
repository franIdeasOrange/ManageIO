## 1. Paquete — campos y entidad plantilla

- [x] 1.1 Agregar field instances en `arca_ws_template` (detalle, concepto, condición venta, rubro servicio, fechas servicio/vto pago, neto, total, moneda) reutilizando storages de comprobante; verificar install en sitio limpio
- [x] 1.2 Form/view display de `factura_template` con los campos nuevos; verificar alta de plantilla en `/admin/content/factura-template/add`

## 2. Paquete — aplicar plantilla

- [x] 2.1 Implementar `FacturaTemplateApplicator` (copia campos, skip CAE/número/resultado/asociados); verificar con test unitario o php:eval
- [x] 2.2 Form alter en comprobante fiscal: selector de plantilla activa + botón aplicar; verificar que no aparece con CAE
- [x] 2.3 Integrar `ComprobanteWsfeIssuer::skipOnceForEntity` al aplicar; verificar que guardar después sigue emitiendo si no hay CAE

## 3. Tests y release

- [x] 3.1 Test del applicator (campos copiados, CAE no tocado); ejecutar en verde o assertions equivalentes
- [x] 3.2 Bump `ideasorange/arca-ws` a 1.7.0, tag/push, actualizar `composer.lock` en ManageIO

## 4. ManageIO — integración

- [x] 4.1 `ddev drush en arca_ws_template -y` y `drush cr`; verificar módulo en `core.extension`
- [x] 4.2 Crear plantilla de prueba (concepto Servicios + fechas + rubro) y aplicar en comprobante nuevo (UI): campos rellenados, sin CAE hasta guardar
- [x] 4.3 `ddev openspec validate integrate-factura-template`
