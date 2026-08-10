<?php

declare(strict_types=1);

namespace Drupal\arca_ws_template\Form;

use Drupal\arca_ws_template\Billing\FacturaTemplateComprobanteApplicator;
use Drupal\arca_ws_template\FacturaTemplateInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Chooses a template + invoice date and creates a draft comprobante.
 */
final class ComprobanteFromTemplateForm extends FormBase {

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly FacturaTemplateComprobanteApplicator $applicator,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('arca_ws_template.comprobante_applicator'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'arca_ws_template_comprobante_from_template';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?FacturaTemplateInterface $factura_template = NULL): array {
    $default_template = $factura_template?->id();
    $options = $this->activeTemplateOptions();

    $form['factura_template'] = [
      '#type' => 'select',
      '#title' => $this->t('Plantilla'),
      '#options' => $options,
      '#required' => TRUE,
      '#default_value' => $default_template && isset($options[$default_template]) ? $default_template : NULL,
      '#disabled' => $factura_template !== NULL,
      '#empty_option' => $this->t('- Seleccionar -'),
    ];

    $today = $this->applicator->today()->format('Y-m-d');
    $form['cbte_fch'] = [
      '#type' => 'date',
      '#title' => $this->t('Fecha de facturación'),
      '#required' => TRUE,
      '#default_value' => $today,
      '#description' => $this->t('Define el mes de referencia para el período corriente o vencido según la plantilla.'),
    ];

    $form['actions'] = [
      '#type' => 'actions',
      'submit' => [
        '#type' => 'submit',
        '#value' => $this->t('Generar borrador'),
        '#button_type' => 'primary',
      ],
      'cancel' => [
        '#type' => 'link',
        '#title' => $this->t('Cancelar'),
        '#url' => Url::fromRoute('entity.factura_template.collection'),
        '#attributes' => ['class' => ['button']],
      ],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $id = $form_state->getValue('factura_template');
    $template = $this->entityTypeManager->getStorage('factura_template')->load($id);
    if (!$template instanceof FacturaTemplateInterface || !$template->isPublished()) {
      $form_state->setErrorByName('factura_template', $this->t('Elegí una plantilla activa.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $id = $form_state->getValue('factura_template');
    /** @var \Drupal\arca_ws_template\FacturaTemplateInterface $template */
    $template = $this->entityTypeManager->getStorage('factura_template')->load($id);
    $tz = new \DateTimeZone(date_default_timezone_get());
    $invoiceDate = new \DateTimeImmutable((string) $form_state->getValue('cbte_fch'), $tz);

    try {
      $comprobante = $this->applicator->createDraftFromTemplate($template, $invoiceDate);
    }
    catch (\Throwable $e) {
      $this->messenger()->addError($this->t('No se pudo generar el comprobante: @message', [
        '@message' => $e->getMessage(),
      ]));
      return;
    }

    $this->messenger()->addStatus($this->t('Borrador creado desde la plantilla %label. Revisá los datos y guardá para emitir.', [
      '%label' => $template->label(),
    ]));
    $form_state->setRedirect('entity.comprobante.edit_form', [
      'comprobante' => $comprobante->id(),
    ]);
  }

  /**
   * @return array<string|int, string>
   */
  private function activeTemplateOptions(): array {
    $storage = $this->entityTypeManager->getStorage('factura_template');
    $ids = $storage->getQuery()
      ->accessCheck(TRUE)
      ->condition('status', 1)
      ->sort('label')
      ->execute();
    if (!$ids) {
      return [];
    }
    $options = [];
    foreach ($storage->loadMultiple($ids) as $entity) {
      $options[$entity->id()] = $entity->label();
    }
    return $options;
  }

}
