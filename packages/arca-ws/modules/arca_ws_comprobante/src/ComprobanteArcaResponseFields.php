<?php

declare(strict_types=1);

namespace Drupal\arca_ws_comprobante;

use Drupal\Core\Entity\ContentEntityInterface;

/**
 * Campos que escribe la respuesta / errores de WSFE al emitir (no son entrada del usuario).
 *
 * @see \Drupal\arca_ws_comprobante\Wsfe\ComprobanteWsfeIssuer::applyDetToEntity()
 * @see \Drupal\arca_ws_comprobante\Wsfe\ComprobanteWsfeIssuer::setFiscalMessage()
 */
final class ComprobanteArcaResponseFields {

  /**
   * @var list<string>
   */
  public const FIELD_NAMES = [
    'field_arca_cae',
    'field_arca_cae_vto',
    'field_arca_cbte_nro',
    'field_arca_resultado',
    'field_arca_observaciones',
  ];

  public static function clearFromEntity(ContentEntityInterface $entity): void {
    foreach (self::FIELD_NAMES as $name) {
      if ($entity->hasField($name)) {
        $entity->set($name, []);
      }
    }
  }

}
