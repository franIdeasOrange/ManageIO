## 1. Paquete — elegibilidad y fechas

- [x] 1.1 `ComprobanteMonthlyCopyEligibility` (fiscal: CAE; no fiscal: número > 0); test unitario; verificar con php:eval sobre entidades de prueba
- [x] 1.2 Refactor `ComprobanteMonthlyCopyPreparer`: `applyPeriodFromCbteFch()` — servicio = mes completo anterior a fecha comprobante, vto = fecha comprobante, `PERIODO mm/yyyy` en detalle; test; verificar con Drush
- [x] 1.3 `ComprobanteMonthlyCopyQuickForm`: al cambiar `field_arca_cbte_fch`, recalcular servicio y período antes de guardar; verificar en UI editando la fecha en el form reducido
- [x] 1.4 Guard en ruta/controller copia mensual: rechazar origen no elegible con mensaje claro; verificar URL directa sobre borrador sin CAE

## 2. Paquete — vista optional

- [x] 2.1 En `config/optional/views.view.comprobantes.yml`: enlace copia mensual condicionado a elegibilidad (custom field o plugin Views); quitar acción VBO duplicar; verificar export/install en sitio limpio del paquete

## 3. ManageIO — vista y módulos

- [x] 3.1 Actualizar `config/sync/views.view.comprobantes.yml`: quitar VBO duplicar; copia mensual solo en filas elegibles; `drush cim` / verificar en `/comprobantes`
- [x] 3.2 `ddev drush pmu arca_ws_template -y` y `drush cr`; verificar que no aparece menú plantillas y que comprobante no tiene bloque plantilla
- [x] 3.3 `ddev drush cex -y` si cambió `core.extension` u otra config

## 4. Release y verificación end-to-end

- [x] 4.1 Bump `ideasorange/arca-ws` (minor), tag/push, `composer update` en ManageIO
- [x] 4.2 UI: comprobante fiscal con CAE → Copia mensual → revisar fechas/importe/detalle → guardar → Generar comprobante
- [x] 4.3 UI: comprobante no fiscal numerado → mismo flujo sin WSFE
- [x] 4.4 UI: fila sin emisión sin enlace; VBO sin duplicar
- [x] 4.5 `ddev openspec validate polish-monthly-copy-ux`
