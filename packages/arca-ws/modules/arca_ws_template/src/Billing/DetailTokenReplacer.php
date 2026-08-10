<?php

declare(strict_types=1);

namespace Drupal\arca_ws_template\Billing;

/**
 * Replaces simple placeholders in comprobante detalle text.
 */
final class DetailTokenReplacer {

  /**
   * Spanish month names keyed by 1..12.
   *
   * @var array<int, string>
   */
  private const MONTH_NAMES = [
    1 => 'enero',
    2 => 'febrero',
    3 => 'marzo',
    4 => 'abril',
    5 => 'mayo',
    6 => 'junio',
    7 => 'julio',
    8 => 'agosto',
    9 => 'septiembre',
    10 => 'octubre',
    11 => 'noviembre',
    12 => 'diciembre',
  ];

  /**
   * Replaces known placeholders using the billed period.
   */
  public function replace(string $text, \DateTimeImmutable $periodFrom, \DateTimeImmutable $periodTo): string {
    $month = (int) $periodFrom->format('n');
    $map = [
      '[periodo]' => $periodFrom->format('m/Y'),
      '[periodo_desde]' => $periodFrom->format('j/n/Y'),
      '[periodo_hasta]' => $periodTo->format('j/n/Y'),
      '[mes]' => $periodFrom->format('m'),
      '[mes_nombre]' => self::MONTH_NAMES[$month] ?? $periodFrom->format('F'),
      '[anio]' => $periodFrom->format('Y'),
    ];

    return strtr($text, $map);
  }

}
