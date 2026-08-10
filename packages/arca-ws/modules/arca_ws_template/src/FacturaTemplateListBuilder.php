<?php

declare(strict_types=1);

namespace Drupal\arca_ws_template;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityListBuilder;
use Drupal\Core\Url;

/**
 * List builder for factura_template.
 */
final class FacturaTemplateListBuilder extends EntityListBuilder {

  /**
   * {@inheritdoc}
   */
  public function buildHeader(): array {
    $header['label'] = $this->t('Nombre');
    $header['status'] = $this->t('Activa');
    $header['billing'] = $this->t('Facturación');
    return $header + parent::buildHeader();
  }

  /**
   * {@inheritdoc}
   */
  public function buildRow(EntityInterface $entity): array {
    /** @var \Drupal\arca_ws_template\FacturaTemplateInterface $entity */
    $row['label'] = $entity->toLink();
    $row['status'] = $entity->isPublished() ? $this->t('Sí') : $this->t('No');
    $billing = [];
    if ($entity->hasField('field_billing_type') && !$entity->get('field_billing_type')->isEmpty()) {
      $billing[] = (string) $entity->get('field_billing_type')->value;
    }
    if ($entity->hasField('field_billing_frequency') && !$entity->get('field_billing_frequency')->isEmpty()) {
      $billing[] = (string) $entity->get('field_billing_frequency')->value;
    }
    $row['billing'] = $billing ? implode(' / ', $billing) : '—';
    return $row + parent::buildRow($entity);
  }

  /**
   * {@inheritdoc}
   */
  public function getDefaultOperations(EntityInterface $entity): array {
    $operations = parent::getDefaultOperations($entity);
    $operations['generate_comprobante'] = [
      'title' => $this->t('Generar comprobante'),
      'weight' => 15,
      'url' => Url::fromRoute('entity.factura_template.generate_comprobante', [
        'factura_template' => $entity->id(),
      ]),
    ];
    return $operations;
  }

}
