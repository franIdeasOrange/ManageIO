<?php

declare(strict_types=1);

namespace Drupal\arca_ws_comprobante\Form;

use Drupal\arca_ws_comprobante\Entity\ComprobanteType;
use Drupal\Core\Entity\BundleEntityFormBase;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Form\FormStateInterface;

/**
 * Add / edit comprobante type.
 */
class ComprobanteTypeForm extends BundleEntityFormBase {

  /**
   * {@inheritdoc}
   */
  public function form(array $form, FormStateInterface $form_state) {
    $form = parent::form($form, $form_state);
    /** @var \Drupal\arca_ws_comprobante\ComprobanteTypeInterface $type */
    $type = $this->entity;

    if ($this->operation === 'add') {
      $form['#title'] = $this->t('Add comprobante type');
    }
    else {
      $form['#title'] = $this->t('Edit %label', ['%label' => $type->label()]);
    }

    $form['label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Label'),
      '#maxlength' => 255,
      '#default_value' => $type->label(),
      '#required' => TRUE,
    ];

    $form['id'] = [
      '#type' => 'machine_name',
      '#default_value' => $type->id(),
      '#machine_name' => [
        'exists' => [ComprobanteType::class, 'load'],
      ],
      '#disabled' => !$type->isNew(),
      '#maxlength' => EntityTypeInterface::BUNDLE_MAX_LENGTH,
    ];

    $form['description'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Description'),
      '#default_value' => $type->getDescription(),
    ];

    return $this->protectBundleIdElement($form);
  }

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state): int {
    $type = $this->entity;
    $status = $type->save();

    $this->messenger()->addStatus($this->t('Saved the %label comprobante type.', [
      '%label' => $type->label(),
    ]));
    $form_state->setRedirectUrl($type->toUrl('collection'));

    return $status;
  }

}
