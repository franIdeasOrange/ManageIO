<?php

declare(strict_types=1);

namespace Drupal\arca_ws_template;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityChangedInterface;

/**
 * Interface for factura_template entities.
 */
interface FacturaTemplateInterface extends ContentEntityInterface, EntityChangedInterface {

  /**
   * Returns whether the template targets a fiscal comprobante bundle.
   */
  public function isFiscalTarget(): bool;

}
