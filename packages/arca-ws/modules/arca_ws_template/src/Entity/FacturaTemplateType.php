<?php

declare(strict_types=1);

namespace Drupal\arca_ws_template\Entity;

use Drupal\arca_ws_template\FacturaTemplateTypeInterface;
use Drupal\arca_ws_template\FacturaTemplateTypeListBuilder;
use Drupal\arca_ws_template\Form\FacturaTemplateTypeForm;
use Drupal\Core\Config\Entity\ConfigEntityBundleBase;
use Drupal\Core\Entity\Attribute\ConfigEntityType;
use Drupal\Core\Entity\EntityDeleteForm;
use Drupal\Core\Entity\Routing\AdminHtmlRouteProvider;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Defines the factura template type configuration entity.
 */
#[ConfigEntityType(
  id: 'factura_template_type',
  label: new TranslatableMarkup('Tipo de plantilla de factura'),
  label_collection: new TranslatableMarkup('Tipos de plantilla de factura'),
  label_singular: new TranslatableMarkup('tipo de plantilla'),
  label_plural: new TranslatableMarkup('tipos de plantilla'),
  entity_keys: [
    'id' => 'id',
    'label' => 'label',
  ],
  handlers: [
    'list_builder' => FacturaTemplateTypeListBuilder::class,
    'form' => [
      'add' => FacturaTemplateTypeForm::class,
      'edit' => FacturaTemplateTypeForm::class,
      'delete' => EntityDeleteForm::class,
    ],
    'route_provider' => [
      'html' => AdminHtmlRouteProvider::class,
    ],
  ],
  links: [
    'add-form' => '/admin/structure/factura-template-types/add',
    'edit-form' => '/admin/structure/factura-template-types/manage/{factura_template_type}',
    'delete-form' => '/admin/structure/factura-template-types/manage/{factura_template_type}/delete',
    'collection' => '/admin/structure/factura-template-types',
  ],
  admin_permission: 'administer factura templates',
  bundle_of: 'factura_template',
  config_prefix: 'type',
  config_export: [
    'id',
    'label',
    'uuid',
    'description',
  ],
)]
class FacturaTemplateType extends ConfigEntityBundleBase implements FacturaTemplateTypeInterface {

  /**
   * The machine name.
   */
  protected $id;

  /**
   * The human-readable label.
   */
  protected $label;

  /**
   * Optional description.
   */
  protected $description = '';

}
