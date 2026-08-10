<?php

declare(strict_types=1);

namespace Drupal\arca_ws\Wsfe;

/**
 * Arma un FeCAEReq mínimo para la prueba «FECAE_prueba» (homologación).
 *
 * Plantillas soportadas: CbteTipo 6 (Factura B) y 11 (Factura C). Otros tipos
 * requieren otro armado según COMPG.
 */
final class WsfeProbeFeCAEReqBuilder {

  /**
   * @param array<string, scalar> $extraParams
   *
   * @return array<string, mixed>
   */
  public static function build(
    int $ptoVta,
    int $cbteTipo,
    int $cbteNro,
    string $cuitComprador11,
    array $extraParams,
  ): array {
    $cbteFch = self::stringExtraParam($extraParams, ['CbteFch', 'cbte_fch'], date('Ymd'));
    $cuitBuyer = (int) preg_replace('/\D/', '', $cuitComprador11);
    if ($cuitBuyer < 1) {
      throw new \RuntimeException('Para FECAE_prueba hace falta un CUIT de comprador válido (formulario o DocNro / CuitReceptor en parámetros adicionales), distinto del emisor.');
    }

    return match ($cbteTipo) {
      6 => self::buildFacturaB($ptoVta, $cbteNro, $cuitBuyer, $cbteFch, $extraParams),
      11 => self::buildFacturaC($ptoVta, $cbteNro, $cuitBuyer, $cbteFch, $extraParams),
      default => throw new \RuntimeException(
        'FECAE_prueba: plantilla solo para CbteTipo 6 (Factura B) u 11 (Factura C). ' .
        'Cambiá CbteTipo en parámetros adicionales o implementá otro caso en aplicación.',
      ),
    };
  }

  /**
   * @param array<string, scalar> $extraParams
   *
   * @return array<string, mixed>
   */
  private static function buildFacturaB(
    int $ptoVta,
    int $cbteNro,
    int $cuitBuyer,
    string $cbteFch,
    array $extraParams,
  ): array {
    $impTotal = self::floatExtraParam($extraParams, ['ImpTotal', 'imp_total'], 121.0);
    $impNeto = self::floatExtraParam($extraParams, ['ImpNeto', 'imp_neto'], 100.0);
    $impIva = self::floatExtraParam($extraParams, ['ImpIVA', 'imp_iva'], 21.0);
    $baseImp = self::floatExtraParam($extraParams, ['BaseImp', 'base_imp'], 100.0);
    $alicId = self::intExtraParam($extraParams, ['AlicIvaId', 'alic_iva_id'], 5);

    return [
      'FeCabReq' => [
        'CantReg' => 1,
        'PtoVta' => $ptoVta,
        'CbteTipo' => 6,
      ],
      'FeDetReq' => [
        'FECAEDetRequest' => [
          'Concepto' => 1,
          'DocTipo' => 80,
          'DocNro' => $cuitBuyer,
          'CbteDesde' => $cbteNro,
          'CbteHasta' => $cbteNro,
          'CbteFch' => $cbteFch,
          'ImpTotal' => $impTotal,
          'ImpTotConc' => 0,
          'ImpNeto' => $impNeto,
          'ImpOpEx' => 0,
          'ImpIVA' => $impIva,
          'ImpTrib' => 0,
          'MonId' => 'PES',
          'MonCotiz' => 1,
          'Iva' => [
            'AlicIva' => [
              'Id' => $alicId,
              'BaseImp' => $baseImp,
              'Importe' => $impIva,
            ],
          ],
        ],
      ],
    ];
  }

  /**
   * @param array<string, scalar> $extraParams
   *
   * @return array<string, mixed>
   */
  private static function buildFacturaC(
    int $ptoVta,
    int $cbteNro,
    int $cuitBuyer,
    string $cbteFch,
    array $extraParams,
  ): array {
    $impTotal = self::floatExtraParam($extraParams, ['ImpTotal', 'imp_total'], 121.0);

    return [
      'FeCabReq' => [
        'CantReg' => 1,
        'PtoVta' => $ptoVta,
        'CbteTipo' => 11,
      ],
      'FeDetReq' => [
        'FECAEDetRequest' => [
          'Concepto' => 1,
          'DocTipo' => 80,
          'DocNro' => $cuitBuyer,
          'CbteDesde' => $cbteNro,
          'CbteHasta' => $cbteNro,
          'CbteFch' => $cbteFch,
          'ImpTotal' => $impTotal,
          'ImpTotConc' => 0,
          'ImpNeto' => $impTotal,
          'ImpOpEx' => 0,
          'ImpIVA' => 0,
          'ImpTrib' => 0,
          'MonId' => 'PES',
          'MonCotiz' => 1,
        ],
      ],
    ];
  }

  /**
   * @param array<string, scalar> $extraParams
   */
  private static function stringExtraParam(array $extraParams, array $keys, string $default): string {
    foreach ($keys as $k) {
      $lk = strtolower($k);
      foreach ($extraParams as $ek => $ev) {
        if (strtolower((string) $ek) === $lk) {
          $s = trim((string) $ev);
          if ($s !== '' && strlen($s) === 8 && ctype_digit($s)) {
            return $s;
          }
        }
      }
    }

    return $default;
  }

  /**
   * @param array<string, scalar> $extraParams
   */
  private static function floatExtraParam(array $extraParams, array $keys, float $default): float {
    foreach ($keys as $k) {
      $lk = strtolower($k);
      foreach ($extraParams as $ek => $ev) {
        if (strtolower((string) $ek) === $lk) {
          if (is_int($ev) || is_float($ev)) {
            return (float) $ev;
          }
          if (is_string($ev) && is_numeric($ev)) {
            return (float) $ev;
          }
        }
      }
    }

    return $default;
  }

  /**
   * @param array<string, scalar> $extraParams
   */
  private static function intExtraParam(array $extraParams, array $keys, int $default): int {
    foreach ($keys as $k) {
      $lk = strtolower($k);
      foreach ($extraParams as $ek => $ev) {
        if (strtolower((string) $ek) === $lk) {
          if (is_int($ev)) {
            return $ev;
          }
          if (is_string($ev) && ctype_digit($ev)) {
            return (int) $ev;
          }
        }
      }
    }

    return $default;
  }

}
