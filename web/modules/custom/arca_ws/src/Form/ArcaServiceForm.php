<?php

declare(strict_types=1);

namespace Drupal\arca_ws\Form;

use Drupal\arca_ws\Entity\ArcaService;
use Drupal\Core\Entity\EntityForm;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Link;
use Drupal\Core\Url;

/**
 * Formulario de alta/edición de servicio ARCA.
 */
final class ArcaServiceForm extends EntityForm {

  /**
   * {@inheritdoc}
   */
  public function form(array $form, FormStateInterface $form_state): array {
    $form = parent::form($form, $form_state);
    /** @var \Drupal\arca_ws\ArcaServiceInterface $entity */
    $entity = $this->entity;

    $catalog_url = Url::fromUri('https://www.arca.gob.ar/ws/documentacion/catalogo.asp', [
      'attributes' => [
        'target' => '_blank',
        'rel' => 'noopener noreferrer',
      ],
    ]);
    $form['arca_documentation'] = [
      '#type' => 'item',
      '#title' => $this->t('Documentación oficial ARCA'),
      '#markup' => Link::fromTextAndUrl(
        $this->t('Catálogo de web services de negocio'),
        $catalog_url
      )->toString(),
      '#description' => $this->t('Ahí enlazan los manuales de cada servicio. Copiá de cada manual el <strong>ID del servicio</strong> (para el campo «Nombre del servicio en WSAA») y la URL de <strong>conexión al servicio</strong> para homologación y producción. No uses la fila del WSDL (<code>?WSDL</code>) como endpoint de negocio salvo que tu herramienta lo requiera explícitamente.'),
      '#weight' => -20,
    ];

    $form['label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Nombre visible'),
      '#maxlength' => 255,
      '#default_value' => $entity->label(),
      '#required' => TRUE,
    ];

    $form['id'] = [
      '#type' => 'machine_name',
      '#default_value' => $entity->id(),
      '#machine_name' => [
        'exists' => [ArcaService::class, 'load'],
        'source' => ['label'],
      ],
      '#disabled' => !$entity->isNew(),
    ];

    $form['wsaa_service'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Nombre del servicio en WSAA'),
      '#description' => $this->t('Valor usado al solicitar el TA (ej. <code>wsfe</code>, <code>ws_sr_constancia_inscripcion</code>).'),
      '#default_value' => $entity->getWsaaService(),
      '#required' => TRUE,
      '#maxlength' => 128,
    ];

    $form['endpoint_homologacion'] = [
      '#type' => 'url',
      '#title' => $this->t('Endpoint negocio — homologación'),
      '#description' => $this->t('URL de <strong>conexión al servicio</strong> en testing/homologación (según el manual del WS), normalmente <em>sin</em> <code>?WSDL</code>.'),
      '#default_value' => $entity->getEndpointHomologacion(),
    ];

    $form['endpoint_production'] = [
      '#type' => 'url',
      '#title' => $this->t('Endpoint negocio — producción'),
      '#description' => $this->t('URL de <strong>conexión al servicio</strong> en producción (según el manual del WS), normalmente <em>sin</em> <code>?WSDL</code>.'),
      '#default_value' => $entity->getEndpointProduction(),
    ];

    $form['enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Servicio habilitado'),
      '#default_value' => $entity->isEnabled(),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);
    $form_state->setValue('wsaa_service', strtolower(trim((string) $form_state->getValue('wsaa_service'))));
    $form_state->setValue('endpoint_homologacion', trim((string) ($form_state->getValue('endpoint_homologacion') ?? '')));
    $form_state->setValue('endpoint_production', trim((string) ($form_state->getValue('endpoint_production') ?? '')));
  }

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state): int {
    $status = parent::save($form, $form_state);
    $this->messenger()->addStatus($this->t('Servicio guardado.'));
    $form_state->setRedirectUrl($this->entity->toUrl('collection'));
    return $status;
  }

}
