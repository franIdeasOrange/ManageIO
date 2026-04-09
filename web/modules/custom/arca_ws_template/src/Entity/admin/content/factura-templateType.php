<?php

declare(strict_types=1);

namespace Drupal\arca_ws_template\Entity;

use Drupal\Core\Config\Entity\ConfigEntityBundleBase;
use Drupal\Core\Entity\Attribute\ConfigEntityType;
use Drupal\Core\Entity\EntityDeleteForm;
use Drupal\Core\Entity\Routing\AdminHtmlRouteProvider;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\arca_ws_template\/admin/content/factura-templateTypeListBuilder;
use Drupal\arca_ws_template\Form\/admin/content/factura-templateTypeForm;

/**
 * Defines the factura_template type configuration entity.
 */
#[ConfigEntityType(
  id: 'FacturaTemplate_type',
  label: new TranslatableMarkup('factura_template type'),
  label_collection: new TranslatableMarkup('factura_template types'),
  label_singular: new TranslatableMarkup('factura_template type'),
  label_plural: new TranslatableMarkup('factura_templates types'),
  config_prefix: 'FacturaTemplate_type',
  entity_keys: [
    'id' => 'id',
    'label' => 'label',
    'uuid' => 'uuid',
  ],
  handlers: [
    'list_builder' => /admin/content/factura-templateTypeListBuilder::class,
    'route_provider' => [
      'html' => AdminHtmlRouteProvider::class,
    ],
    'form' => [
      'add' => /admin/content/factura-templateTypeForm::class,
      'edit' => /admin/content/factura-templateTypeForm::class,
      'delete' => EntityDeleteForm::class,
    ],
  ],
  links: [
    'add-form' => '/admin/structure/FacturaTemplate_types/add',
    'edit-form' => '/admin/structure/FacturaTemplate_types/manage/{FacturaTemplate_type}',
    'delete-form' => '/admin/structure/FacturaTemplate_types/manage/{FacturaTemplate_type}/delete',
    'collection' => '/admin/structure/FacturaTemplate_types',
  ],
  admin_permission: 'administer FacturaTemplate types',
  bundle_of: 'FacturaTemplate',
  label_count: [
    'singular' => '@count factura_template type',
    'plural' => '@count factura_templates types',
  ],
  config_export: [
    'id',
    'label',
    'uuid',
  ],
)]
final class /admin/content/factura-templateType extends ConfigEntityBundleBase {

  /**
   * The machine name of this factura_template type.
   */
  protected string $id;

  /**
   * The human-readable name of the factura_template type.
   */
  protected string $label;

}
