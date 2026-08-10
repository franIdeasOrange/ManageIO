<?php

declare(strict_types=1);

namespace Drupal\arca_ws_template\Billing;

use Drupal\arca_ws_comprobante\ComprobanteArcaResponseFields;
use Drupal\arca_ws_comprobante\Wsfe\ComprobanteWsfeIssuer;
use Drupal\arca_ws_template\FacturaTemplateInterface;
use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\datetime\Plugin\Field\FieldType\DateTimeItemInterface;
use Psr\Log\LoggerInterface;

/**
 * Builds an unsaved/draft comprobante from a factura template.
 */
final class FacturaTemplateComprobanteApplicator {

  /**
   * Fields copied when present on both entities.
   *
   * @var list<string>
   */
  private const COPY_FIELDS = [
    'field_arca_emitter',
    'field_arca_cbte_tipo',
    'field_arca_doc_tipo',
    'field_arca_doc_nro',
    'field_arca_receptor_razon',
    'field_arca_receptor_domicilio',
    'field_arca_iva_cond_receptor',
    'field_arca_imp_total',
    'field_arca_concepto',
    'field_arca_servicio_rubro',
  ];

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly BillingPeriodCalculator $periodCalculator,
    private readonly DetailTokenReplacer $tokenReplacer,
    private readonly TimeInterface $time,
    private readonly LoggerInterface $logger,
  ) {}

  /**
   * Creates a new unpublished comprobante from the template and invoice date.
   *
   * The entity is saved as draft (unpublished) without requesting CAE.
   */
  public function createDraftFromTemplate(FacturaTemplateInterface $template, \DateTimeImmutable $invoiceDate): ContentEntityInterface {
    if (!$template->isPublished()) {
      throw new \InvalidArgumentException('The template is inactive.');
    }

    if ($template->get('field_comprobante_type')->isEmpty()) {
      throw new \InvalidArgumentException('The template has no comprobante type.');
    }
    $bundle = (string) $template->get('field_comprobante_type')->target_id;

    $storage = $this->entityTypeManager->getStorage('comprobante');
    /** @var \Drupal\Core\Entity\ContentEntityInterface $comprobante */
    $comprobante = $storage->create(['bundle' => $bundle]);

    foreach (self::COPY_FIELDS as $field_name) {
      if (!$template->hasField($field_name) || !$comprobante->hasField($field_name)) {
        continue;
      }
      if ($template->get($field_name)->isEmpty()) {
        continue;
      }
      $comprobante->set($field_name, $template->get($field_name)->getValue());
    }

    $billingType = (string) ($template->get('field_billing_type')->value ?? BillingPeriodCalculator::TYPE_VENCIDO);
    $frequency = (string) ($template->get('field_billing_frequency')->value ?? BillingPeriodCalculator::FREQUENCY_MENSUAL);
    $period = $this->periodCalculator->calculate($invoiceDate, $billingType, $frequency);
    $dateFmt = DateTimeItemInterface::DATE_STORAGE_FORMAT;
    $invoiceValue = $invoiceDate->format($dateFmt);

    if ($comprobante->hasField('field_arca_cbte_fch')) {
      $comprobante->set('field_arca_cbte_fch', ['value' => $invoiceValue]);
    }
    if ($comprobante->hasField('field_arca_fch_vto_pago')) {
      $comprobante->set('field_arca_fch_vto_pago', ['value' => $invoiceValue]);
    }
    if ($comprobante->hasField('field_arca_fch_serv_desde')) {
      $comprobante->set('field_arca_fch_serv_desde', ['value' => $period['from']->format($dateFmt)]);
    }
    if ($comprobante->hasField('field_arca_fch_serv_hasta')) {
      $comprobante->set('field_arca_fch_serv_hasta', ['value' => $period['to']->format($dateFmt)]);
    }

    if ($template->hasField('field_arca_detalle') && $comprobante->hasField('field_arca_detalle')) {
      $detalle = (string) $template->get('field_arca_detalle')->value;
      $comprobante->set('field_arca_detalle', $this->tokenReplacer->replace($detalle, $period['from'], $period['to']));
    }

    $label = trim((string) $template->label());
    $periodLabel = $period['from']->format('m/Y');
    $comprobante->set('label', $label !== '' ? sprintf('%s — %s', $label, $periodLabel) : $periodLabel);

    if ($comprobante->getEntityType()->hasKey('published')) {
      $comprobante->set('status', FALSE);
    }

    ComprobanteArcaResponseFields::clearFromEntity($comprobante);
    ComprobanteWsfeIssuer::skipOnceForEntity($comprobante);

    try {
      $comprobante->save();
    }
    catch (\Throwable $e) {
      $this->logger->error('No se pudo guardar el comprobante desde plantilla @id: @message', [
        '@id' => (string) $template->id(),
        '@message' => $e->getMessage(),
      ]);
      throw $e;
    }

    return $comprobante;
  }

  /**
   * Builds a DateTimeImmutable for "today" in the site timezone.
   */
  public function today(): \DateTimeImmutable {
    $tz = new \DateTimeZone(date_default_timezone_get());
    return (new \DateTimeImmutable('@' . $this->time->getRequestTime()))->setTimezone($tz)->setTime(0, 0, 0);
  }

}
