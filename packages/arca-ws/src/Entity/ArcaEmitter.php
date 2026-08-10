<?php

declare(strict_types=1);

namespace Drupal\arca_ws\Entity;

use Drupal\arca_ws\ArcaEmitterInterface;
use Drupal\arca_ws\ArcaEmitterListBuilder;
use Drupal\arca_ws\Form\ArcaEmitterForm;
use Drupal\Core\Config\Entity\ConfigEntityBase;
use Drupal\Core\Entity\Attribute\ConfigEntityType;
use Drupal\Core\Entity\EntityDeleteForm;
use Drupal\Core\Entity\Routing\AdminHtmlRouteProvider;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Emisor fiscal: CUIT que va en credenciales de negocio y par de certificados por ambiente.
 */
#[ConfigEntityType(
  id: 'arca_emitter',
  label: new TranslatableMarkup('Emisor fiscal ARCA'),
  label_collection: new TranslatableMarkup('Emisores fiscales ARCA'),
  label_singular: new TranslatableMarkup('emisor fiscal'),
  label_plural: new TranslatableMarkup('emisores fiscales'),
  entity_keys: [
    'id' => 'id',
    'label' => 'label',
    'uuid' => 'uuid',
  ],
  handlers: [
    'list_builder' => ArcaEmitterListBuilder::class,
    'form' => [
      'add' => ArcaEmitterForm::class,
      'edit' => ArcaEmitterForm::class,
      'delete' => EntityDeleteForm::class,
    ],
    'route_provider' => ['html' => AdminHtmlRouteProvider::class],
  ],
  links: [
    'add-form' => '/admin/config/services/arca-ws/emitters/add',
    'edit-form' => '/admin/config/services/arca-ws/emitters/manage/{arca_emitter}',
    'delete-form' => '/admin/config/services/arca-ws/emitters/manage/{arca_emitter}/delete',
    'collection' => '/admin/config/services/arca-ws/emitters',
  ],
  admin_permission: 'administer arca ws',
  label_count: [
    'singular' => '@count emisor',
    'plural' => '@count emisores',
  ],
  config_export: [
    'id',
    'label',
    'uuid',
    'cuit_emisor',
    'domicilio_fiscal',
    'ingresos_brutos',
    'condicion_iva',
    'certificate_path_homologacion',
    'private_key_path_homologacion',
    'certificate_path_production',
    'private_key_path_production',
    'notes',
    'enabled',
  ],
)]
class ArcaEmitter extends ConfigEntityBase implements ArcaEmitterInterface {

  protected $id;

  protected $label;

  protected $cuit_emisor = '';

  protected $certificate_path_homologacion = '';

  protected $private_key_path_homologacion = '';

  protected $certificate_path_production = '';

  protected $private_key_path_production = '';

  protected $notes = '';

  protected $enabled = TRUE;

  /**
   * {@inheritdoc}
   */
  public function getCuitEmisor(): string {
    return (string) $this->cuit_emisor;
  }

  /**
   * {@inheritdoc}
   */
  public function getCertificatePathHomologacion(): string {
    return (string) $this->certificate_path_homologacion;
  }

  /**
   * {@inheritdoc}
   */
  public function getPrivateKeyPathHomologacion(): string {
    return (string) $this->private_key_path_homologacion;
  }

  /**
   * {@inheritdoc}
   */
  public function getCertificatePathProduction(): string {
    return (string) $this->certificate_path_production;
  }

  /**
   * {@inheritdoc}
   */
  public function getPrivateKeyPathProduction(): string {
    return (string) $this->private_key_path_production;
  }

  /**
   * {@inheritdoc}
   */
  public function getNotes(): string {
    return (string) $this->notes;
  }

  /**
   * {@inheritdoc}
   */
  public function getDomicilioFiscal(): string {
    return (string) $this->domicilio_fiscal;
  }

  /**
   * {@inheritdoc}
   */
  public function getIngresosBrutos(): string {
    return (string) $this->ingresos_brutos;
  }

  /**
   * {@inheritdoc}
   */
  public function getCondicionIva(): string {
    return (string) $this->condicion_iva;
  }

  /**
   * {@inheritdoc}
   */
  public function isEnabled(): bool {
    return (bool) $this->enabled;
  }

}
