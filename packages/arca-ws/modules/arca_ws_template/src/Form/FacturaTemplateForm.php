<?php

declare(strict_types=1);

namespace Drupal\arca_ws_template\Form;

use Drupal\Core\Entity\ContentEntityForm;
use Drupal\Core\Form\FormStateInterface;

/**
 * Form for factura_template add/edit.
 */
final class FacturaTemplateForm extends ContentEntityForm {

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state) {
    $status = parent::save($form, $form_state);
    $entity = $this->entity;
    $this->messenger()->addStatus($this->t('Se guardó la plantilla %label.', [
      '%label' => $entity->label(),
    ]));
    $form_state->setRedirectUrl($entity->toUrl('collection'));
    return $status;
  }

}
