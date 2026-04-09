<?php

declare(strict_types=1);

namespace Drupal\arca_ws_template\Entity;

use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\ContentEntityDeleteForm;
use Drupal\Core\Entity\EntityChangedTrait;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Entity\Form\DeleteMultipleForm;
use Drupal\Core\Entity\Routing\AdminHtmlRouteProvider;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\arca_ws_template\/admin/content/factura-templateAccessControlHandler;
use Drupal\arca_ws_template\/admin/content/factura-templateInterface;
use Drupal\arca_ws_template\/admin/content/factura-templateListBuilder;
use Drupal\arca_ws_template\Form\/admin/content/factura-templateForm;
use Drupal\views\EntityViewsData;

/**
 * Defines the factura_template entity class.
 */
#[ContentEntityType(
  id: 'FacturaTemplate',
  label: new TranslatableMarkup('factura_template'),
  label_collection: new TranslatableMarkup('factura_templates'),
  label_singular: new TranslatableMarkup('factura_template'),
  label_plural: new TranslatableMarkup('factura_templates'),
  entity_keys: [
    'id' => 'id',
    'bundle' => 'bundle',
    'label' => 'label',
    'published' => 'status',
    'uuid' => 'uuid',
  ],
  handlers: [
    'list_builder' => /admin/content/factura-templateListBuilder::class,
    'views_data' => EntityViewsData::class,
    'access' => /admin/content/factura-templateAccessControlHandler::class,
    'form' => [
      'add' => /admin/content/factura-templateForm::class,
      'edit' => /admin/content/factura-templateForm::class,
      'delete' => ContentEntityDeleteForm::class,
      'delete-multiple-confirm' => DeleteMultipleForm::class,
    ],
    'route_provider' => [
      'html' => AdminHtmlRouteProvider::class,
    ],
  ],
  links: [
    'collection' => '/admin/content/FacturaTemplate',
    'add-form' => '/yes/add/{FacturaTemplate_type}',
    'add-page' => '/yes/add',
    'canonical' => '/yes/{FacturaTemplate}',
    'edit-form' => '/yes/{FacturaTemplate}/edit',
    'delete-form' => '/yes/{FacturaTemplate}/delete',
    'delete-multiple-form' => '/admin/content/FacturaTemplate/delete-multiple',
  ],
  admin_permission: 'administer FacturaTemplate types',
  bundle_entity_type: 'FacturaTemplate_type',
  bundle_label: new TranslatableMarkup('factura_template type'),
  base_table: 'FacturaTemplate',
  label_count: [
    'singular' => '@count factura_templates',
    'plural' => '@count factura_templates',
  ],
  field_ui_base_route: 'entity.FacturaTemplate_type.edit_form',
)]
class /admin/content/factura-template extends ContentEntityBase implements /admin/content/factura-templateInterface {

  use EntityChangedTrait;

  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type): array {

    $fields = parent::baseFieldDefinitions($entity_type);

    $fields['label'] = BaseFieldDefinition::create('string')
      ->setLabel(t('Label'))
      ->setRequired(TRUE)
      ->setSetting('max_length', 255)
      ->setDisplayOptions('form', [
        'type' => 'string_textfield',
        'weight' => -5,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayOptions('view', [
        'label' => 'hidden',
        'type' => 'string',
        'weight' => -5,
      ])
      ->setDisplayConfigurable('view', TRUE);

    $fields['status'] = BaseFieldDefinition::create('boolean')
      ->setLabel(t('Status'))
      ->setDefaultValue(TRUE)
      ->setSetting('on_label', 'Enabled')
      ->setDisplayOptions('form', [
        'type' => 'boolean_checkbox',
        'settings' => [
          'display_label' => FALSE,
        ],
        'weight' => 0,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayOptions('view', [
        'type' => 'boolean',
        'label' => 'above',
        'weight' => 0,
        'settings' => [
          'format' => 'enabled-disabled',
        ],
      ])
      ->setDisplayConfigurable('view', TRUE);

    $fields['created'] = BaseFieldDefinition::create('created')
      ->setLabel(t('Authored on'))
      ->setDescription(t('The time that the factura_template was created.'))
      ->setDisplayOptions('view', [
        'label' => 'above',
        'type' => 'timestamp',
        'weight' => 20,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayOptions('form', [
        'type' => 'datetime_timestamp',
        'weight' => 20,
      ])
      ->setDisplayConfigurable('view', TRUE);

    $fields['changed'] = BaseFieldDefinition::create('changed')
      ->setLabel(t('Changed'))
      ->setDescription(t('The time that the factura_template was last edited.'));

    return $fields;
  }

}
