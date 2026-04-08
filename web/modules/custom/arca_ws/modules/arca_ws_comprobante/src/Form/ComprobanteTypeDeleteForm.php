<?php

declare(strict_types=1);

namespace Drupal\arca_ws_comprobante\Form;

use Drupal\Core\Entity\EntityDeleteForm;
use Drupal\Core\Form\FormStateInterface;

/**
 * Delete comprobante type only when no comprobantes use it.
 */
class ComprobanteTypeDeleteForm extends EntityDeleteForm {

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $count = (int) $this->entityTypeManager->getStorage('comprobante')->getQuery()
      ->accessCheck(FALSE)
      ->condition('bundle', $this->entity->id())
      ->count()
      ->execute();

    if ($count > 0) {
      $form['description'] = [
        '#markup' => '<p>' . $this->formatPlural(
          $count,
          '%label is used by one comprobante. Remove it before deleting this type.',
          '%label is used by @count comprobantes. Remove them before deleting this type.',
          ['%label' => $this->entity->label()]
        ) . '</p>',
      ];
      return $form;
    }

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function actions(array $form, FormStateInterface $form_state): array {
    $count = (int) $this->entityTypeManager->getStorage('comprobante')->getQuery()
      ->accessCheck(FALSE)
      ->condition('bundle', $this->entity->id())
      ->count()
      ->execute();
    if ($count > 0) {
      return [];
    }
    return parent::actions($form, $form_state);
  }

}
