<?php

declare(strict_types=1);

namespace Drupal\arca_ws_comprobante\Wsfe;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\taxonomy\TermInterface;

/**
 * Arma el nodo FeCAEReq para FECAESolicitar a partir de los campos del comprobante.
 *
 * Soporta los mismos tipos que la prueba WSFE del núcleo: 6 (Factura B) y 11 (C).
 * Con Concepto 2 o 3 agrega FchServDesde / FchServHasta y FchVtoPago (RG WSFE / error 10035).
 */
final class ComprobanteFeCAEReqBuilder {

  /**
   * @return array<string, mixed>
   */
  public static function build(ContentEntityInterface $entity, int $cbteNro, string $cbteFchYmd): array {
    $ptoVta = self::intField($entity, 'field_arca_pto_vta');
    $cbteTipo = self::intField($entity, 'field_arca_cbte_tipo');
    $concepto = self::conceptoAfipId($entity);
    $docTipo = self::intField($entity, 'field_arca_doc_tipo');
    $docNro = self::docNroAsInt($entity);

    $monId = self::stringField($entity, 'field_arca_mon_id', 'PES');
    $monCotiz = self::floatField($entity, 'field_arca_mon_cotiz', 1.0);

    $impTotConc = self::floatField($entity, 'field_arca_imp_tot_conc', 0.0);
    $impOpEx = self::floatField($entity, 'field_arca_imp_op_ex', 0.0);
    $impTrib = self::floatField($entity, 'field_arca_imp_trib', 0.0);

    return match ($cbteTipo) {
      6 => self::buildFacturaB(
        $ptoVta,
        $cbteNro,
        $concepto,
        $docTipo,
        $docNro,
        $cbteFchYmd,
        $monId,
        $monCotiz,
        $impTotConc,
        $impOpEx,
        $impTrib,
        $entity,
      ),
      11 => self::buildFacturaC(
        $ptoVta,
        $cbteNro,
        $concepto,
        $docTipo,
        $docNro,
        $cbteFchYmd,
        $monId,
        $monCotiz,
        $impTotConc,
        $impOpEx,
        $impTrib,
        $entity,
      ),
      default => throw new \InvalidArgumentException(
        'Tipo de comprobante no soportado para emisión automática: ' . $cbteTipo . '. Implementar plantilla FeCAEReq para este CbteTipo.',
      ),
    };
  }

  /**
   * @return array<string, mixed>
   */
  private static function buildFacturaB(
    int $ptoVta,
    int $cbteNro,
    int $concepto,
    int $docTipo,
    int $docNro,
    string $cbteFchYmd,
    string $monId,
    float $monCotiz,
    float $impTotConc,
    float $impOpEx,
    float $impTrib,
    ContentEntityInterface $entity,
  ): array {
    $impTotal = self::floatField($entity, 'field_arca_imp_total');
    $impNeto = self::floatField($entity, 'field_arca_imp_neto');
    $impIva = self::floatField($entity, 'field_arca_imp_iva');
    $baseImp = self::floatField($entity, 'field_arca_iva_base_imp', $impNeto);
    $alicId = self::intField($entity, 'field_arca_iva_id', 5);
    $ivaImporte = self::floatField($entity, 'field_arca_iva_importe', $impIva);

    $det = [
      'Concepto' => $concepto,
      'DocTipo' => $docTipo,
      'DocNro' => $docNro,
      'CondicionIVAReceptorId' => self::condicionIvaReceptorId($entity),
      'CbteDesde' => $cbteNro,
      'CbteHasta' => $cbteNro,
      'CbteFch' => $cbteFchYmd,
      'ImpTotal' => $impTotal,
      'ImpTotConc' => $impTotConc,
      'ImpNeto' => $impNeto,
      'ImpOpEx' => $impOpEx,
      'ImpIVA' => $impIva,
      'ImpTrib' => $impTrib,
      'MonId' => $monId,
      'MonCotiz' => $monCotiz,
      'Iva' => [
        'AlicIva' => [
          'Id' => $alicId,
          'BaseImp' => $baseImp,
          'Importe' => $ivaImporte,
        ],
      ],
    ];
    self::appendServicioPeriodoToFecaeDet($det, $concepto, $entity);

    return [
      'FeCabReq' => [
        'CantReg' => 1,
        'PtoVta' => $ptoVta,
        'CbteTipo' => 6,
      ],
      'FeDetReq' => [
        'FECAEDetRequest' => $det,
      ],
    ];
  }

  /**
   * @return array<string, mixed>
   */
  private static function buildFacturaC(
    int $ptoVta,
    int $cbteNro,
    int $concepto,
    int $docTipo,
    int $docNro,
    string $cbteFchYmd,
    string $monId,
    float $monCotiz,
    float $impTotConc,
    float $impOpEx,
    float $impTrib,
    ContentEntityInterface $entity,
  ): array {
    $impTotal = self::floatField($entity, 'field_arca_imp_total');

    $det = [
      'Concepto' => $concepto,
      'DocTipo' => $docTipo,
      'DocNro' => $docNro,
      'CondicionIVAReceptorId' => self::condicionIvaReceptorId($entity),
      'CbteDesde' => $cbteNro,
      'CbteHasta' => $cbteNro,
      'CbteFch' => $cbteFchYmd,
      'ImpTotal' => $impTotal,
      'ImpTotConc' => $impTotConc,
      'ImpNeto' => $impTotal,
      'ImpOpEx' => $impOpEx,
      'ImpIVA' => 0,
      'ImpTrib' => $impTrib,
      'MonId' => $monId,
      'MonCotiz' => $monCotiz,
    ];
    self::appendServicioPeriodoToFecaeDet($det, $concepto, $entity);

    return [
      'FeCabReq' => [
        'CantReg' => 1,
        'PtoVta' => $ptoVta,
        'CbteTipo' => 11,
      ],
      'FeDetReq' => [
        'FECAEDetRequest' => $det,
      ],
    ];
  }

  /**
   * Valor Concepto para WSFE: prioridad al término de taxonomía (ID AFIP), si no al entero.
   */
  public static function conceptoAfipId(ContentEntityInterface $entity): int {
    if ($entity->hasField('field_arca_concepto_ref') && !$entity->get('field_arca_concepto_ref')->isEmpty()) {
      $term = $entity->get('field_arca_concepto_ref')->entity;
      if ($term instanceof TermInterface && $term->hasField('field_arca_afip_id') && !$term->get('field_arca_afip_id')->isEmpty()) {
        return (int) $term->get('field_arca_afip_id')->value;
      }
    }

    return self::intField($entity, 'field_arca_concepto', 1);
  }

  /**
   * WSFE: con Concepto 2 o 3 — FchServDesde/Hasta y FchVtoPago (AAAAMMDD; 10035 si falta vto).
   *
   * @param array<string, mixed> $det
   */
  private static function appendServicioPeriodoToFecaeDet(array &$det, int $concepto, ContentEntityInterface $entity): void {
    if (!in_array($concepto, [2, 3], TRUE)) {
      return;
    }
    $det['FchServDesde'] = self::datetimeFieldToAfipYmd(
      $entity,
      'field_arca_fch_serv_desde',
      'FchServDesde',
    );
    $det['FchServHasta'] = self::datetimeFieldToAfipYmd(
      $entity,
      'field_arca_fch_serv_hasta',
      'FchServHasta',
    );
    $det['FchVtoPago'] = self::datetimeFieldToAfipYmd(
      $entity,
      'field_arca_fch_vto_pago',
      'FchVtoPago',
    );
  }

  /**
   * @throws \InvalidArgumentException
   */
  private static function datetimeFieldToAfipYmd(ContentEntityInterface $entity, string $fieldName, string $wsfeKey): string {
    if (!$entity->hasField($fieldName) || $entity->get($fieldName)->isEmpty()) {
      $hint = $wsfeKey === 'FchVtoPago'
        ? ' AFIP 10035: con período de servicio es obligatoria la fecha de vencimiento del pago.'
        : '';
      throw new \InvalidArgumentException(
        'Para concepto servicios o productos y servicios completá ' . $fieldName . ' (WSFE ' . $wsfeKey . ').' . $hint,
      );
    }
    $raw = $entity->get($fieldName)->value;
    if (!is_string($raw) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $raw, $m)) {
      throw new \InvalidArgumentException('Fecha inválida en ' . $fieldName . ' (se espera fecha calendario).');
    }

    return $m[1] . $m[2] . $m[3];
  }

  private static function intField(ContentEntityInterface $entity, string $field, int $default = 0): int {
    if (!$entity->hasField($field) || $entity->get($field)->isEmpty()) {
      return $default;
    }
    $v = $entity->get($field)->value;
    if ($v === NULL || $v === '') {
      return $default;
    }

    return (int) $v;
  }

  private static function floatField(ContentEntityInterface $entity, string $field, float $default = 0.0): float {
    if (!$entity->hasField($field) || $entity->get($field)->isEmpty()) {
      return $default;
    }
    $v = $entity->get($field)->value;
    if ($v === NULL || $v === '') {
      return $default;
    }

    return (float) $v;
  }

  private static function stringField(ContentEntityInterface $entity, string $field, string $default): string {
    if (!$entity->hasField($field) || $entity->get($field)->isEmpty()) {
      return $default;
    }
    $s = trim((string) $entity->get($field)->value);

    return $s !== '' ? $s : $default;
  }

  /**
   * Clase Cmp_Clase esperada para el CbteTipo (AFIP 10243 si no coincide).
   *
   * @return 'amc'|'bc'|null
   *   null: no validamos en sitio (AFIP sigue validando); ampliar al soportar más tipos.
   */
  private static function cmpClaseExpectedForCbteTipo(int $cbteTipo): ?string {
    return match ($cbteTipo) {
      6, 11 => 'bc',
      1 => 'amc',
      default => NULL,
    };
  }

  /**
   * Valor WSFE CondicionIVAReceptorId desde el término referenciado.
   *
   * @throws \InvalidArgumentException
   */
  private static function condicionIvaReceptorId(ContentEntityInterface $entity): int {
    if (!$entity->hasField('field_arca_iva_cond_receptor') || $entity->get('field_arca_iva_cond_receptor')->isEmpty()) {
      throw new \InvalidArgumentException(
        'Elegí la condición IVA del receptor (campo field_arca_iva_cond_receptor), obligatoria por RG 5.616 / WSFE.',
      );
    }
    $term = $entity->get('field_arca_iva_cond_receptor')->entity;
    if ($term === NULL) {
      throw new \InvalidArgumentException('El término de condición IVA del receptor no pudo cargarse.');
    }
    if (!$term->hasField('field_arca_afip_id') || $term->get('field_arca_afip_id')->isEmpty()) {
      throw new \InvalidArgumentException(
        'El término de taxonomía no tiene ID AFIP (field_arca_afip_id). Revisá el vocabulario ARCA — Condición IVA receptor.',
      );
    }

    $cbteTipo = self::intField($entity, 'field_arca_cbte_tipo');
    $expectedClase = self::cmpClaseExpectedForCbteTipo($cbteTipo);
    if ($expectedClase !== NULL) {
      if (!$term->hasField('field_arca_cmp_clase') || $term->get('field_arca_cmp_clase')->isEmpty()) {
        throw new \InvalidArgumentException(
          'El término de condición IVA no tiene «Clase de comprobante AFIP» (field_arca_cmp_clase). Ejecutá actualizaciones de base de datos o reimportá la config del módulo.',
        );
      }
      $termClase = (string) $term->get('field_arca_cmp_clase')->value;
      if ($termClase !== $expectedClase) {
        $hint = $expectedClase === 'bc'
          ? 'Para Factura B (6) o Factura C (11) el receptor debe ser una condición clase B/C (p. ej. Consumidor Final, Exento, Monotributo como receptor en B/C).'
          : 'Para este CbteTipo la condición del receptor debe ser clase A/M/C según FEParamGetCondicionIvaReceptor.';
        throw new \InvalidArgumentException(
          'La condición IVA del receptor no es válida para el tipo de comprobante (CbteTipo ' . $cbteTipo . ', error AFIP 10243). ' . $hint,
        );
      }
    }

    return (int) $term->get('field_arca_afip_id')->value;
  }

  private static function docNroAsInt(ContentEntityInterface $entity): int {
    if (!$entity->hasField('field_arca_doc_nro') || $entity->get('field_arca_doc_nro')->isEmpty()) {
      return 0;
    }
    $digits = preg_replace('/\D/', '', (string) $entity->get('field_arca_doc_nro')->value) ?? '';

    return (int) $digits;
  }

}
