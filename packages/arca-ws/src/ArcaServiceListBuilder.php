<?php

declare(strict_types=1);

namespace Drupal\arca_ws;

use Drupal\Core\Config\Entity\ConfigEntityListBuilder;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Url;

/**
 * Listado de servicios ARCA configurados.
 */
final class ArcaServiceListBuilder extends ConfigEntityListBuilder {

  /**
   * {@inheritdoc}
   */
  public function buildHeader(): array {
    $header['label'] = $this->t('Nombre');
    $header['wsaa_service'] = $this->t('Servicio WSAA');
    $header['enabled'] = $this->t('Activo');
    return $header + parent::buildHeader();
  }

  /**
   * {@inheritdoc}
   */
  public function buildRow(EntityInterface $entity): array {
    /** @var \Drupal\arca_ws\ArcaServiceInterface $entity */
    $row['label'] = $entity->label();
    $row['wsaa_service'] = $entity->getWsaaService();
    $row['enabled'] = $entity->isEnabled() ? $this->t('Sí') : $this->t('No');
    return $row + parent::buildRow($entity);
  }

  /**
   * {@inheritdoc}
   */
  public function getDefaultOperations(EntityInterface $entity) {
    $operations = parent::getDefaultOperations($entity);
    /** @var \Drupal\arca_ws\ArcaServiceInterface $entity */
    $operations['test'] = [
      'title' => $this->t('Probar'),
      'weight' => 5,
      'url' => Url::fromRoute('arca_ws.arca_service.test', [
        'arca_service' => $entity->id(),
      ]),
    ];
    return $operations;
  }

}
