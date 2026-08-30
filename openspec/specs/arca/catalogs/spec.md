# arca/catalogs Specification

## Purpose
Catálogos AFIP del paquete ARCA WS como vocabularios de taxonomía `arca_*`, referenciados por los comprobantes en lugar de IDs sueltos.

## Requirements

### Requirement: AFIP catalogs as taxonomies
El sistema SHALL exponer los catálogos AFIP usados en facturación como vocabularios de taxonomía con prefijo `arca_`: tipo de comprobante, concepto, tipo de documento, alícuota IVA, moneda, condición IVA del receptor y rubro de servicio.

#### Scenario: Vocabularios presentes
- **WHEN** el módulo de comprobantes está habilitado
- **THEN** MUST existir cada vocabulario `arca_cbte_tipo`, `arca_concepto`, `arca_doc_tipo`, `arca_iva_alicuota`, `arca_moneda`, `arca_condicion_iva_receptor` y `arca_servicio_rubro`

### Requirement: AFIP identifier on catalog terms
Los términos de catálogo que mapean a un código AFIP SHALL guardar ese identificador en un campo del término (`field_arca_afip_id` o, en moneda, el código `field_arca_mon_codigo`).

#### Scenario: Tipo de comprobante con Id AFIP
- **WHEN** un comprobante fiscal referencia un término de `arca_cbte_tipo`
- **THEN** la emisión MUST usar el `field_arca_afip_id` de ese término como CbteTipo hacia WSFE

#### Scenario: Moneda con código WSFE
- **WHEN** un comprobante referencia un término de `arca_moneda`
- **THEN** la emisión MUST usar `field_arca_mon_codigo` (por ejemplo `PES`) como MonId

### Requirement: Receptor IVA class on condition terms
Los términos de condición IVA del receptor SHALL poder indicar la clase de comprobante compatible (`amc` o `bc`) además del Id AFIP.

#### Scenario: Filtro de condición según tipo
- **WHEN** el operador elige un tipo de comprobante
- **THEN** el sistema MAY restringir las condiciones IVA de receptor a las clases compatibles con ese tipo

### Requirement: Comprobantes reference catalogs not raw AFIP ids
Los campos de catálogo en el comprobante SHALL ser referencias a términos, no enteros AFIP libres, salvo el punto de venta y los importes.

#### Scenario: Alta de comprobante fiscal
- **WHEN** un operador carga tipo, concepto, moneda, documento e IVA
- **THEN** MUST seleccionar términos de los vocabularios `arca_*`
- **AND** MUST NOT tipear el Id AFIP crudo en esos campos
