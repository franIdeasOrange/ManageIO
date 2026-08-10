<?php

declare(strict_types=1);

namespace Drupal\arca_ws;

/**
 * Resultado de una prueba de conectividad ARCA (WSAA + WS de negocio).
 */
final class ArcaProbeResult {

  public function __construct(
    public readonly bool $success,
    public readonly string $summary,
    public readonly string $detail = '',
  ) {}

}
