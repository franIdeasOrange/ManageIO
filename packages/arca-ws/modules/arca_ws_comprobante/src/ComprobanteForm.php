<?php

declare(strict_types=1);

namespace Drupal\arca_ws_comprobante;

use Drupal\Core\Entity\ContentEntityForm;
use Drupal\Core\Form\FormStateInterface;

/**
 * Add / edit form for comprobante.
 */
class ComprobanteForm extends ContentEntityForm {

  /**
   * {@inheritdoc}
   */
  protected function prepareEntity() {
    parent::prepareEntity();
    /** @var \Drupal\arca_ws_comprobante\ComprobanteInterface $entity */
    $entity = $this->entity;
    if ($entity->isNew() && !$entity->getOwnerId()) {
      $entity->setOwnerId($this->currentUser()->id());
    }
  }

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state): int {
    $entity = $this->entity;
    $status = parent::save($form, $form_state);
    $this->messenger()->addStatus($this->t('Saved %label.', ['%label' => $entity->label()]));
    $form_state->setRedirectUrl($entity->toUrl('canonical'));
    return $status;
  }

}
