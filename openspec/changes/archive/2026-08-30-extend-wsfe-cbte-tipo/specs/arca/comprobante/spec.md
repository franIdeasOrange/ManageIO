## MODIFIED Requirements

### Requirement: Authorized WSFE invoice types
La emisión automática WSFE SHALL soportar la familia Factura / Nota de Débito / Nota de Crédito clase A, B y C con los CbteTipo AFIP 1–3, 6–8 y 11–13. Otros tipos del catálogo (clase E, M u otros no listados) MAY existir para listados o PDF, pero MUST NOT autorizarse automáticamente hasta que un change posterior los agregue.

#### Scenario: Factura A
- **WHEN** el tipo AFIP del comprobante es 1
- **THEN** la solicitud de CAE MUST incluir neto e IVA discriminados según las alícuotas cargadas
- **AND** MUST validar que la condición IVA del receptor sea clase A/M/C compatible con el CbteTipo

#### Scenario: Factura B
- **WHEN** el tipo AFIP del comprobante es 6
- **THEN** la solicitud de CAE MUST incluir neto e IVA según las alícuotas cargadas

#### Scenario: Factura C
- **WHEN** el tipo AFIP del comprobante es 11
- **THEN** la solicitud de CAE MUST enviar IVA en cero e ImpNeto igual al total

#### Scenario: Nota de débito clase A, B o C
- **WHEN** el tipo AFIP del comprobante es 2, 7 o 12
- **THEN** la solicitud de CAE MUST incluir al menos un comprobante asociado en `CbtesAsoc`
- **AND** MUST aplicar las mismas reglas de importes/IVA que la factura de la misma letra (A con IVA discriminado, C sin IVA)

#### Scenario: Nota de crédito clase A, B o C
- **WHEN** el tipo AFIP del comprobante es 3, 8 o 13
- **THEN** la solicitud de CAE MUST incluir al menos un comprobante asociado en `CbtesAsoc`
- **AND** MUST aplicar las mismas reglas de importes/IVA que la factura de la misma letra

#### Scenario: Tipo no soportado para emisión
- **WHEN** el tipo AFIP no está en {1, 2, 3, 6, 7, 8, 11, 12, 13} y el comprobante no tiene CAE
- **THEN** el sistema MUST NOT completar una solicitud WSFE exitosa para ese tipo
- **AND** MUST informar que el tipo no está soportado para emisión automática

## ADDED Requirements

### Requirement: Associated comprobantes for credit and debit notes
Los comprobantes fiscales de Nota de Débito o Nota de Crédito (CbteTipo 2, 3, 7, 8, 12, 13) SHALL permitir referenciar al menos un comprobante fiscal asociado autorizado. Esa referencia SHALL usarse para armar `CbtesAsoc` en la solicitud WSFE.

#### Scenario: NC/ND sin asociado
- **WHEN** un operador guarda o genera una NC/ND sin comprobante asociado válido
- **THEN** el sistema MUST NOT solicitar CAE
- **AND** MUST informar que falta el comprobante asociado

#### Scenario: NC/ND con factura asociada autorizada
- **WHEN** un operador emite una NC/ND con un comprobante asociado que tiene CAE, punto de venta, tipo y número AFIP
- **THEN** la solicitud WSFE MUST incluir en `CbtesAsoc` el tipo, punto de venta y número del comprobante asociado
- **AND** MUST usar el CUIT del emisor como `CbteAsoc.Cuit` cuando WSFE lo requiera

#### Scenario: Asociado sin CAE
- **WHEN** el comprobante referenciado como asociado no tiene CAE
- **THEN** el sistema MUST NOT solicitar CAE para la NC/ND
- **AND** MUST informar que el comprobante asociado debe estar autorizado
