<?php

declare(strict_types=1);

namespace Drupal\arca_ws\Entity;

use Drupal\arca_ws\ArcaServiceInterface;
use Drupal\Core\Config\Entity\ConfigEntityBase;
use Drupal\Core\Entity\Attribute\ConfigEntityType;
use Drupal\Core\Entity\EntityDeleteForm;
use Drupal\Core\Entity\Routing\AdminHtmlRouteProvider;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\arca_ws\Form\ArcaServiceForm;
use Drupal\arca_ws\ArcaServiceListBuilder;

/**
 * Definición de un servicio ARCA (nombre WSAA + endpoints de negocio).
 */
#[ConfigEntityType(
  id: 'arca_service',
  label: new TranslatableMarkup('Servicio ARCA'),
  label_collection: new TranslatableMarkup('Servicios ARCA'),
  label_singular: new TranslatableMarkup('servicio ARCA'),
  label_plural: new TranslatableMarkup('servicios ARCA'),
  entity_keys: [
    'id' => 'id',
    'label' => 'label',
    'uuid' => 'uuid',
  ],
  handlers: [
    'list_builder' => ArcaServiceListBuilder::class,
    'form' => [
      'add' => ArcaServiceForm::class,
      'edit' => ArcaServiceForm::class,
      'delete' => EntityDeleteForm::class,
    ],
    'route_provider' => ['html' => AdminHtmlRouteProvider::class],
  ],
  links: [
    'add-form' => '/admin/config/services/arca-ws/services/add',
    'edit-form' => '/admin/config/services/arca-ws/services/manage/{arca_service}',
    'delete-form' => '/admin/config/services/arca-ws/services/manage/{arca_service}/delete',
    'collection' => '/admin/config/services/arca-ws/services',
  ],
  admin_permission: 'administer arca ws',
  label_count: [
    'singular' => '@count servicio',
    'plural' => '@count servicios',
  ],
  config_export: [
    'id',
    'label',
    'uuid',
    'wsaa_service',
    'endpoint_homologacion',
    'endpoint_production',
    'enabled',
  ],
)]
class ArcaService extends ConfigEntityBase implements ArcaServiceInterface {

  /**
   * El ID de máquina del servicio.
   *
   * @var string
   */
  protected $id;

  /**
   * Etiqueta administrativa.
   *
   * @var string
   */
  protected $label;

  /**
   * Nombre del servicio en WSAA (ej. wsfe, ws_sr_constancia_inscripcion).
   *
   * @var string
   */
  protected $wsaa_service = '';

  /**
   * URL del servicio de negocio en homologación.
   *
   * @var string
   */
  protected $endpoint_homologacion = '';

  /**
   * URL del servicio de negocio en producción.
   *
   * @var string
   */
  protected $endpoint_production = '';

  /**
   * Si el servicio está habilitado para uso.
   *
   * @var bool
   */
  protected $enabled = TRUE;

  /**
   * {@inheritdoc}
   */
  public function getWsaaService(): string {
    return (string) $this->wsaa_service;
  }

  /**
   * {@inheritdoc}
   */
  public function setWsaaService(string $wsaa_service): ArcaServiceInterface {
    $this->wsaa_service = $wsaa_service;
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getEndpointHomologacion(): string {
    return (string) $this->endpoint_homologacion;
  }

  /**
   * {@inheritdoc}
   */
  public function setEndpointHomologacion(string $url): ArcaServiceInterface {
    $this->endpoint_homologacion = $url;
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getEndpointProduction(): string {
    return (string) $this->endpoint_production;
  }

  /**
   * {@inheritdoc}
   */
  public function setEndpointProduction(string $url): ArcaServiceInterface {
    $this->endpoint_production = $url;
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function isEnabled(): bool {
    return (bool) $this->enabled;
  }

  /**
   * {@inheritdoc}
   */
  public function setEnabled(bool $enabled): ArcaServiceInterface {
    $this->enabled = $enabled;
    return $this;
  }

}
