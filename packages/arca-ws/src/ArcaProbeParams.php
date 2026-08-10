<?php

declare(strict_types=1);

namespace Drupal\arca_ws;

/**
 * Parsea parámetros extra para la prueba SOAP (líneas clave=valor).
 */
final class ArcaProbeParams {

  /**
   * @return array<string, scalar>
   *   Valores escalares; claves vacías o duplicadas (última gana) se omiten.
   */
  public static function parseKeyValueText(string $text): array {
    $out = [];
    $lines = preg_split('/\R/', $text) ?: [];
    foreach ($lines as $line) {
      $line = trim($line);
      if ($line === '' || str_starts_with($line, '#')) {
        continue;
      }
      $pos = strpos($line, '=');
      if ($pos === FALSE) {
        continue;
      }
      $key = trim(substr($line, 0, $pos));
      $value = trim(substr($line, $pos + 1));
      if ($key === '') {
        continue;
      }
      $out[$key] = self::coerceScalar($value);
    }
    return $out;
  }

  private static function coerceScalar(string $value): string|int|float|bool {
    $lower = strtolower($value);
    if ($lower === 'true') {
      return TRUE;
    }
    if ($lower === 'false') {
      return FALSE;
    }
    if ($value !== '' && ctype_digit($value)) {
      return (int) $value;
    }
    if (is_numeric($value)) {
      return str_contains($value, '.') ? (float) $value : (int) $value;
    }
    return $value;
  }

}
