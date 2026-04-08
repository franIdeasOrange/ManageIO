<?php

declare(strict_types=1);

namespace Drupal\arca_ws_comprobante\Entity;

use Drupal\arca_ws_comprobante\ComprobanteAccessControlHandler;
use Drupal\arca_ws_comprobante\ComprobanteForm;
use Drupal\arca_ws_comprobante\ComprobanteInterface;
use Drupal\arca_ws_comprobante\ComprobanteListBuilder;
use Drupal\arca_ws_comprobante\Form\ComprobanteDeleteForm;
use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityChangedTrait;
use Drupal\Core\Entity\EntityPublishedTrait;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Entity\EntityViewBuilder;
use Drupal\Core\Entity\Routing\AdminHtmlRouteProvider;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\user\EntityOwnerTrait;
use Drupal\views\EntityViewsData;

/**
 * Content entity: comprobante (fieldable, one bundle per comprobante type).
 */
#[ContentEntityType(
  id: 'comprobante',
  label: new TranslatableMarkup('Comprobante'),
  label_collection: new TranslatableMarkup('Comprobantes'),
  label_singular: new TranslatableMarkup('comprobante'),
  label_plural: new TranslatableMarkup('comprobantes'),
  entity_keys: [
    'id' => 'id',
    'uuid' => 'uuid',
    'bundle' => 'bundle',
    'label' => 'label',
    'langcode' => 'langcode',
    'published' => 'status',
    'uid' => 'uid',
    'owner' => 'uid',
  ],
  handlers: [
    'access' => ComprobanteAccessControlHandler::class,
    'list_builder' => ComprobanteListBuilder::class,
    'view_builder' => EntityViewBuilder::class,
    'views_data' => EntityViewsData::class,
    'form' => [
      'default' => ComprobanteForm::class,
      'add' => ComprobanteForm::class,
      'edit' => ComprobanteForm::class,
      'delete' => ComprobanteDeleteForm::class,
    ],
    'route_provider' => [
      'html' => AdminHtmlRouteProvider::class,
    ],
  ],
  links: [
    'canonical' => '/admin/content/comprobante/{comprobante}',
    'add-page' => '/admin/content/comprobante/add',
    'add-form' => '/admin/content/comprobante/add/{comprobante_type}',
    'edit-form' => '/admin/content/comprobante/{comprobante}/edit',
    'delete-form' => '/admin/content/comprobante/{comprobante}/delete',
    'collection' => '/admin/content/comprobante',
  ],
  bundle_entity_type: 'comprobante_type',
  bundle_label: new TranslatableMarkup('Comprobante type'),
  base_table: 'comprobante',
  translatable: FALSE,
  field_ui_base_route: 'entity.comprobante_type.edit_form',
  permission_granularity: 'bundle',
  collection_permission: 'access comprobantes overview',
  label_count: [
    'singular' => '@count comprobante',
    'plural' => '@count comprobantes',
  ],
)]
class Comprobante extends ContentEntityBase implements ComprobanteInterface {

  use EntityChangedTrait;
  use EntityOwnerTrait;
  use EntityPublishedTrait;

  /**
   * {@inheritdoc}
   */
  public function preSave(EntityStorageInterface $storage) {
    parent::preSave($storage);
    if ($this->isNew() && !$this->getOwnerId()) {
      $this->setOwnerId(0);
    }
  }

  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type) {
    $fields = parent::baseFieldDefinitions($entity_type);
    $fields += static::ownerBaseFieldDefinitions($entity_type);

    $fields['label'] = BaseFieldDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Label'))
      ->setRequired(TRUE)
      ->setSetting('max_length', 255)
      ->setDisplayOptions('view', [
        'label' => 'hidden',
        'type' => 'string',
        'weight' => -10,
      ])
      ->setDisplayOptions('form', [
        'type' => 'string_textfield',
        'weight' => -10,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['uid']
      ->setRequired(TRUE)
      ->setLabel(new TranslatableMarkup('Author'))
      ->setDescription(new TranslatableMarkup('The user ID of the author.'))
      ->setDisplayOptions('view', [
        'label' => 'inline',
        'type' => 'author',
        'weight' => 0,
      ])
      ->setDisplayOptions('form', [
        'type' => 'entity_reference_autocomplete',
        'weight' => 5,
        'settings' => [
          'match_operator' => 'CONTAINS',
          'size' => 60,
          'placeholder' => '',
        ],
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['status'] = BaseFieldDefinition::create('boolean')
      ->setLabel(new TranslatableMarkup('Published'))
      ->setDefaultValue(TRUE)
      ->setDisplayOptions('form', [
        'type' => 'boolean_checkbox',
        'settings' => ['display_label' => TRUE],
        'weight' => 120,
      ])
      ->setDisplayConfigurable('form', TRUE);

    $fields['created'] = BaseFieldDefinition::create('created')
      ->setLabel(new TranslatableMarkup('Created'))
      ->setDescription(new TranslatableMarkup('The time the comprobante was created.'))
      ->setDisplayOptions('view', [
        'label' => 'inline',
        'type' => 'timestamp',
        'weight' => 10,
      ])
      ->setDisplayOptions('form', [
        'type' => 'datetime_timestamp',
        'weight' => 10,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['changed'] = BaseFieldDefinition::create('changed')
      ->setLabel(new TranslatableMarkup('Changed'))
      ->setDescription(new TranslatableMarkup('The time the comprobante was last edited.'));

    return $fields;
  }

}
