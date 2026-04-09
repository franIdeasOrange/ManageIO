<?php

declare(strict_types=1);

namespace Drupal\arca_ws_template;

use Drupal\Core\Config\Entity\ConfigEntityListBuilder;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Url;

/**
 * Defines a class to build a listing of factura_template type entities.
 *
 * @see \Drupal\arca_ws_template\Entity\/admin/content/factura-templateType
 */
final class /admin/content/factura-templateTypeListBuilder extends ConfigEntityListBuilder {

  /**
   * {@inheritdoc}
   */
  public function buildHeader(): array {
    $header['label'] = $this->t('Label');
    return $header + parent::buildHeader();
  }

  /**
   * {@inheritdoc}
   */
  public function buildRow(EntityInterface $entity): array {
    $row['label'] = $entity->label();
    return $row + parent::buildRow($entity);
  }

  /**
   * {@inheritdoc}
   */
  public function render(): array {
    $build = parent::render();

    $build['table']['#empty'] = $this->t(
      'No factura_template types available. <a href=":link">Add factura_template type</a>.',
      [':link' => Url::fromRoute('entity.FacturaTemplate_type.add_form')->toString()],
    );

    return $build;
  }

}
