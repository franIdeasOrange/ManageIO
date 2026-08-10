<?php

declare(strict_types=1);

namespace Drupal\arca_ws;

use Drupal\Core\Config\Entity\ConfigEntityListBuilder;
use Drupal\Core\Entity\EntityInterface;

/**
 * Listado de emisores fiscales ARCA.
 */
final class ArcaEmitterListBuilder extends ConfigEntityListBuilder {

  /**
   * {@inheritdoc}
   */
  public function buildHeader(): array {
    $header['label'] = $this->t('Nombre');
    $header['cuit_emisor'] = $this->t('CUIT emisor');
    $header['enabled'] = $this->t('Activo');
    return $header + parent::buildHeader();
  }

  /**
   * {@inheritdoc}
   */
  public function buildRow(EntityInterface $entity): array {
    /** @var \Drupal\arca_ws\ArcaEmitterInterface $entity */
    $row['label'] = $entity->label();
    $row['cuit_emisor'] = $entity->getCuitEmisor();
    $row['enabled'] = $entity->isEnabled() ? $this->t('Sí') : $this->t('No');
    return $row + parent::buildRow($entity);
  }

}
