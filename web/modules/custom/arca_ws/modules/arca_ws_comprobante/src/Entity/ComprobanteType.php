<?php

declare(strict_types=1);

namespace Drupal\arca_ws_comprobante\Entity;

use Drupal\arca_ws_comprobante\ComprobanteTypeInterface;
use Drupal\arca_ws_comprobante\Form\ComprobanteTypeDeleteForm;
use Drupal\arca_ws_comprobante\Form\ComprobanteTypeForm;
use Drupal\arca_ws_comprobante\ComprobanteTypeListBuilder;
use Drupal\arca_ws_comprobante\ComprobanteTypeAccessControlHandler;
use Drupal\Core\Config\Entity\ConfigEntityBundleBase;
use Drupal\Core\Entity\Attribute\ConfigEntityType;
use Drupal\Core\Entity\Routing\AdminHtmlRouteProvider;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Defines bundle settings for comprobante entities.
 */
#[ConfigEntityType(
  id: 'comprobante_type',
  label: new TranslatableMarkup('Comprobante type'),
  label_collection: new TranslatableMarkup('Comprobante types'),
  label_singular: new TranslatableMarkup('comprobante type'),
  label_plural: new TranslatableMarkup('comprobante types'),
  config_prefix: 'type',
  entity_keys: [
    'id' => 'id',
    'label' => 'label',
    'uuid' => 'uuid',
  ],
  handlers: [
    'access' => ComprobanteTypeAccessControlHandler::class,
    'list_builder' => ComprobanteTypeListBuilder::class,
    'form' => [
      'add' => ComprobanteTypeForm::class,
      'edit' => ComprobanteTypeForm::class,
      'delete' => ComprobanteTypeDeleteForm::class,
    ],
    'route_provider' => [
      'html' => AdminHtmlRouteProvider::class,
    ],
  ],
  admin_permission: 'administer comprobante types',
  bundle_of: 'comprobante',
  label_count: [
    'singular' => '@count comprobante type',
    'plural' => '@count comprobante types',
  ],
  links: [
    'add-form' => '/admin/structure/comprobante-types/add',
    'edit-form' => '/admin/structure/comprobante-types/manage/{comprobante_type}',
    'delete-form' => '/admin/structure/comprobante-types/manage/{comprobante_type}/delete',
    'collection' => '/admin/structure/comprobante-types',
  ],
  config_export: [
    'id',
    'label',
    'uuid',
    'description',
  ],
)]
class ComprobanteType extends ConfigEntityBundleBase implements ComprobanteTypeInterface {

  /**
   * Machine name.
   *
   * @var string
   */
  protected $id;

  /**
   * Human label.
   *
   * @var string
   */
  protected $label;

  /**
   * Optional description.
   *
   * @var string|null
   */
  protected $description = NULL;

  /**
   * {@inheritdoc}
   */
  public function getDescription(): string {
    return $this->description ?? '';
  }

  /**
   * {@inheritdoc}
   */
  public function setDescription($description): static {
    $this->description = $description !== NULL && $description !== '' ? (string) $description : NULL;
    return $this;
  }

}
