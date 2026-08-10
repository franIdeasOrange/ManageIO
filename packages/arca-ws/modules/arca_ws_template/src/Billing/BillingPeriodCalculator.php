<?php

declare(strict_types=1);

namespace Drupal\arca_ws_template\Billing;

/**
 * Calculates the billed service period from an invoice date.
 */
final class BillingPeriodCalculator {

  public const TYPE_CORRIENTE = 'corriente';

  public const TYPE_VENCIDO = 'vencido';

  public const FREQUENCY_MENSUAL = 'mensual';

  /**
   * @return array{from: \DateTimeImmutable, to: \DateTimeImmutable}
   */
  public function calculate(
    \DateTimeImmutable $invoiceDate,
    string $billingType,
    string $frequency = self::FREQUENCY_MENSUAL,
  ): array {
    if ($frequency !== self::FREQUENCY_MENSUAL) {
      throw new \InvalidArgumentException(sprintf('Unsupported billing frequency "%s".', $frequency));
    }

    $tz = $invoiceDate->getTimezone();
    $anchor = $invoiceDate->setTime(0, 0, 0);

    $periodMonth = match ($billingType) {
      self::TYPE_CORRIENTE => $anchor,
      self::TYPE_VENCIDO => $anchor->modify('first day of last month'),
      default => throw new \InvalidArgumentException(sprintf('Unsupported billing type "%s".', $billingType)),
    };

    $from = $periodMonth->modify('first day of this month')->setTime(0, 0, 0);
    $to = $periodMonth->modify('last day of this month')->setTime(0, 0, 0);

    return [
      'from' => new \DateTimeImmutable($from->format('Y-m-d'), $tz),
      'to' => new \DateTimeImmutable($to->format('Y-m-d'), $tz),
    ];
  }

}
