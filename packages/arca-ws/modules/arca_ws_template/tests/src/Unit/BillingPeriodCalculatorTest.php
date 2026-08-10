<?php

declare(strict_types=1);

namespace Drupal\Tests\arca_ws_template\Unit;

use Drupal\arca_ws_template\Billing\BillingPeriodCalculator;
use Drupal\arca_ws_template\Billing\DetailTokenReplacer;
use PHPUnit\Framework\TestCase;

/**
 * @coversDefaultClass \Drupal\arca_ws_template\Billing\BillingPeriodCalculator
 * @group arca_ws_template
 */
final class BillingPeriodCalculatorTest extends TestCase {

  private BillingPeriodCalculator $calculator;

  protected function setUp(): void {
    parent::setUp();
    $this->calculator = new BillingPeriodCalculator();
  }

  public function testCorrienteSameMonth(): void {
    $invoice = new \DateTimeImmutable('2026-03-15', new \DateTimeZone('America/Argentina/Buenos_Aires'));
    $period = $this->calculator->calculate($invoice, BillingPeriodCalculator::TYPE_CORRIENTE);
    $this->assertSame('2026-03-01', $period['from']->format('Y-m-d'));
    $this->assertSame('2026-03-31', $period['to']->format('Y-m-d'));
  }

  public function testVencidoPreviousMonth(): void {
    $invoice = new \DateTimeImmutable('2026-03-10', new \DateTimeZone('UTC'));
    $period = $this->calculator->calculate($invoice, BillingPeriodCalculator::TYPE_VENCIDO);
    $this->assertSame('2026-02-01', $period['from']->format('Y-m-d'));
    $this->assertSame('2026-02-28', $period['to']->format('Y-m-d'));
  }

  public function testVencidoYearBoundary(): void {
    $invoice = new \DateTimeImmutable('2026-01-10', new \DateTimeZone('UTC'));
    $period = $this->calculator->calculate($invoice, BillingPeriodCalculator::TYPE_VENCIDO);
    $this->assertSame('2025-12-01', $period['from']->format('Y-m-d'));
    $this->assertSame('2025-12-31', $period['to']->format('Y-m-d'));
  }

  public function testTokenReplaceUsesPeriod(): void {
    $replacer = new DetailTokenReplacer();
    $from = new \DateTimeImmutable('2025-12-01');
    $to = new \DateTimeImmutable('2025-12-31');
    $text = 'Servicios — período [periodo] ([periodo_desde] a [periodo_hasta]) — [mes_nombre] [anio]';
    $out = $replacer->replace($text, $from, $to);
    $this->assertSame(
      'Servicios — período 12/2025 (1/12/2025 a 31/12/2025) — diciembre 2025',
      $out,
    );
  }

}
