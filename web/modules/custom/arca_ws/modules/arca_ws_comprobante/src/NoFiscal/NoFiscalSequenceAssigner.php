<?php

declare(strict_types=1);

namespace Drupal\arca_ws_comprobante\NoFiscal;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Lock\LockBackendInterface;
use Drupal\Core\State\StateInterface;

/**
 * Asigna numeración independiente para comprobantes no fiscales.
 */
final class NoFiscalSequenceAssigner {

  public const BUNDLE_NO_FISCAL = 'comprobante_no_fiscal';

  public function __construct(
    private readonly StateInterface $state,
    private readonly LockBackendInterface $lock,
  ) {}

  public function applyOnPresave(ContentEntityInterface $entity): void {
    if ($entity->getEntityTypeId() !== 'comprobante' || $entity->bundle() !== self::BUNDLE_NO_FISCAL) {
      return;
    }
    if (!$entity->hasField('field_arca_cbte_nro')) {
      return;
    }
    if (!$entity->get('field_arca_cbte_nro')->isEmpty() && (int) $entity->get('field_arca_cbte_nro')->value > 0) {
      return;
    }

    $lockId = 'arca_ws_comprobante.no_fiscal_sequence.' . self::BUNDLE_NO_FISCAL;
    if (!$this->lock->acquire($lockId, 10.0)) {
      // Fallback sin lock duro: evita romper guardado, pero mantiene secuencia estable
      // en escenarios normales de baja concurrencia.
      $entity->set('field_arca_cbte_nro', $this->nextNumber());
      return;
    }

    try {
      $entity->set('field_arca_cbte_nro', $this->nextNumber());
    }
    finally {
      $this->lock->release($lockId);
    }
  }

  private function nextNumber(): int {
    $key = 'arca_ws_comprobante.no_fiscal_sequence.' . self::BUNDLE_NO_FISCAL . '.last';
    $current = (int) $this->state->get($key, 0);
    $next = max(1, $current + 1);
    $this->state->set($key, $next);
    return $next;
  }

}
