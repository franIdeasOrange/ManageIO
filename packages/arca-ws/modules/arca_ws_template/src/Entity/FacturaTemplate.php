<?php

declare(strict_types=1);

namespace Drupal\arca_ws_template\Entity;

use Drupal\arca_ws_template\FacturaTemplateAccessControlHandler;
use Drupal\arca_ws_template\FacturaTemplateInterface;
use Drupal\arca_ws_template\FacturaTemplateListBuilder;
use Drupal\arca_ws_template\Form\FacturaTemplateForm;
use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\ContentEntityDeleteForm;
use Drupal\Core\Entity\EntityChangedTrait;
use Drupal\Core\Entity\EntityPublishedTrait;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Entity\Routing\AdminHtmlRouteProvider;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\views\EntityViewsData;

/**
 * Plantilla de factura reutilizable por cliente.
 */
#[ContentEntityType(
  id: 'factura_template',
  label: new TranslatableMarkup('Plantilla de factura'),
  label_collection: new TranslatableMarkup('Plantillas de factura'),
  label_singular: new TranslatableMarkup('plantilla de factura'),
  label_plural: new TranslatableMarkup('plantillas de factura'),
  entity_keys: [
    'id' => 'id',
    'uuid' => 'uuid',
    'bundle' => 'bundle',
    'label' => 'label',
    'published' => 'status',
  ],
  handlers: [
    'access' => FacturaTemplateAccessControlHandler::class,
    'list_builder' => FacturaTemplateListBuilder::class,
    'views_data' => EntityViewsData::class,
    'form' => [
      'default' => FacturaTemplateForm::class,
      'add' => FacturaTemplateForm::class,
      'edit' => FacturaTemplateForm::class,
      'delete' => ContentEntityDeleteForm::class,
    ],
    'route_provider' => [
      'html' => AdminHtmlRouteProvider::class,
    ],
  ],
  links: [
    'canonical' => '/admin/content/factura-template/{factura_template}',
    'add-page' => '/admin/content/factura-template/add',
    'add-form' => '/admin/content/factura-template/add/{factura_template_type}',
    'edit-form' => '/admin/content/factura-template/{factura_template}/edit',
    'delete-form' => '/admin/content/factura-template/{factura_template}/delete',
    'collection' => '/admin/content/factura-template',
  ],
  bundle_entity_type: 'factura_template_type',
  bundle_label: new TranslatableMarkup('Tipo de plantilla'),
  base_table: 'factura_template',
  translatable: FALSE,
  field_ui_base_route: 'entity.factura_template_type.edit_form',
  admin_permission: 'administer factura templates',
  collection_permission: 'access factura template overview',
  label_count: [
    'singular' => '@count plantilla',
    'plural' => '@count plantillas',
  ],
)]
class FacturaTemplate extends ContentEntityBase implements FacturaTemplateInterface {

  use EntityChangedTrait;
  use EntityPublishedTrait;

  /**
   * {@inheritdoc}
   */
  public function isFiscalTarget(): bool {
    if (!$this->hasField('field_comprobante_type') || $this->get('field_comprobante_type')->isEmpty()) {
      return FALSE;
    }
    return $this->get('field_comprobante_type')->target_id === 'comprobante';
  }

  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type): array {
    $fields = parent::baseFieldDefinitions($entity_type);
    $fields += static::publishedBaseFieldDefinitions($entity_type);

    $fields['label'] = BaseFieldDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Nombre'))
      ->setDescription(new TranslatableMarkup('Nombre interno de la plantilla (p. ej. cliente + servicio).'))
      ->setRequired(TRUE)
      ->setSetting('max_length', 255)
      ->setDisplayOptions('form', [
        'type' => 'string_textfield',
        'weight' => -20,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayOptions('view', [
        'label' => 'hidden',
        'type' => 'string',
        'weight' => -20,
      ])
      ->setDisplayConfigurable('view', TRUE);

    $fields['status']
      ->setLabel(new TranslatableMarkup('Activa'))
      ->setDisplayOptions('form', [
        'type' => 'boolean_checkbox',
        'weight' => 50,
        'settings' => ['display_label' => TRUE],
      ])
      ->setDisplayConfigurable('form', TRUE);

    $fields['created'] = BaseFieldDefinition::create('created')
      ->setLabel(new TranslatableMarkup('Creada'));

    $fields['changed'] = BaseFieldDefinition::create('changed')
      ->setLabel(new TranslatableMarkup('Actualizada'));

    $fields['field_arca_emitter'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(new TranslatableMarkup('Emisor'))
      ->setDescription(new TranslatableMarkup('CUIT / emisor ARCA con el que se facturará.'))
      ->setRequired(TRUE)
      ->setSetting('target_type', 'arca_emitter')
      ->setDisplayOptions('form', [
        'type' => 'options_select',
        'weight' => -15,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['field_comprobante_type'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(new TranslatableMarkup('Tipo de comprobante'))
      ->setDescription(new TranslatableMarkup('Fiscal o no fiscal.'))
      ->setRequired(TRUE)
      ->setSetting('target_type', 'comprobante_type')
      ->setDisplayOptions('form', [
        'type' => 'options_select',
        'weight' => -14,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['field_arca_cbte_tipo'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(new TranslatableMarkup('Tipo de comprobante ARCA'))
      ->setDescription(new TranslatableMarkup('P. ej. Factura C. Obligatorio si el destino es fiscal.'))
      ->setSetting('target_type', 'taxonomy_term')
      ->setSetting('handler', 'default:taxonomy_term')
      ->setSetting('handler_settings', [
        'target_bundles' => ['arca_cbte_tipo' => 'arca_cbte_tipo'],
        'auto_create' => FALSE,
      ])
      ->setDisplayOptions('form', [
        'type' => 'options_select',
        'weight' => -13,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['field_arca_doc_tipo'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(new TranslatableMarkup('Tipo de documento del receptor'))
      ->setRequired(TRUE)
      ->setSetting('target_type', 'taxonomy_term')
      ->setSetting('handler', 'default:taxonomy_term')
      ->setSetting('handler_settings', [
        'target_bundles' => ['arca_doc_tipo' => 'arca_doc_tipo'],
        'auto_create' => FALSE,
      ])
      ->setDisplayOptions('form', [
        'type' => 'options_select',
        'weight' => -12,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['field_arca_doc_nro'] = BaseFieldDefinition::create('string')
      ->setLabel(new TranslatableMarkup('CUIT / documento del receptor'))
      ->setRequired(TRUE)
      ->setSetting('max_length', 32)
      ->setDisplayOptions('form', [
        'type' => 'string_textfield',
        'weight' => -11,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['field_arca_receptor_razon'] = BaseFieldDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Razón social del receptor'))
      ->setRequired(TRUE)
      ->setSetting('max_length', 255)
      ->setDisplayOptions('form', [
        'type' => 'string_textfield',
        'weight' => -10,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['field_arca_receptor_domicilio'] = BaseFieldDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Domicilio del receptor'))
      ->setSetting('max_length', 255)
      ->setDisplayOptions('form', [
        'type' => 'string_textfield',
        'weight' => -9,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['field_arca_iva_cond_receptor'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(new TranslatableMarkup('Condición de IVA del receptor'))
      ->setDescription(new TranslatableMarkup('Obligatoria para comprobantes fiscales.'))
      ->setSetting('target_type', 'taxonomy_term')
      ->setSetting('handler', 'default:taxonomy_term')
      ->setSetting('handler_settings', [
        'target_bundles' => ['arca_condicion_iva_receptor' => 'arca_condicion_iva_receptor'],
        'auto_create' => FALSE,
      ])
      ->setDisplayOptions('form', [
        'type' => 'options_select',
        'weight' => -8,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['field_billing_type'] = BaseFieldDefinition::create('list_string')
      ->setLabel(new TranslatableMarkup('Tipo de facturación'))
      ->setRequired(TRUE)
      ->setSetting('allowed_values', [
        'corriente' => 'Corriente',
        'vencido' => 'Vencido',
      ])
      ->setDefaultValue('vencido')
      ->setDisplayOptions('form', [
        'type' => 'options_select',
        'weight' => -7,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['field_billing_frequency'] = BaseFieldDefinition::create('list_string')
      ->setLabel(new TranslatableMarkup('Frecuencia de facturación'))
      ->setRequired(TRUE)
      ->setSetting('allowed_values', [
        'mensual' => 'Mensual',
      ])
      ->setDefaultValue('mensual')
      ->setDisplayOptions('form', [
        'type' => 'options_select',
        'weight' => -6,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['field_arca_imp_total'] = BaseFieldDefinition::create('decimal')
      ->setLabel(new TranslatableMarkup('Importe total'))
      ->setRequired(TRUE)
      ->setSetting('precision', 20)
      ->setSetting('scale', 4)
      ->setDisplayOptions('form', [
        'type' => 'number',
        'weight' => -5,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['field_arca_detalle'] = BaseFieldDefinition::create('string_long')
      ->setLabel(new TranslatableMarkup('Detalle / descripción'))
      ->setDescription(new TranslatableMarkup('Placeholders: [periodo], [periodo_desde], [periodo_hasta], [mes], [mes_nombre], [anio].'))
      ->setRequired(TRUE)
      ->setDisplayOptions('form', [
        'type' => 'string_textarea',
        'weight' => -4,
        'settings' => ['rows' => 5],
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['field_arca_concepto'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(new TranslatableMarkup('Concepto AFIP'))
      ->setSetting('target_type', 'taxonomy_term')
      ->setSetting('handler', 'default:taxonomy_term')
      ->setSetting('handler_settings', [
        'target_bundles' => ['arca_concepto' => 'arca_concepto'],
        'auto_create' => FALSE,
      ])
      ->setDisplayOptions('form', [
        'type' => 'options_select',
        'weight' => -3,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['field_arca_servicio_rubro'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(new TranslatableMarkup('Rubro de servicio'))
      ->setSetting('target_type', 'taxonomy_term')
      ->setSetting('handler', 'default:taxonomy_term')
      ->setSetting('handler_settings', [
        'target_bundles' => ['arca_servicio_rubro' => 'arca_servicio_rubro'],
        'auto_create' => FALSE,
      ])
      ->setDisplayOptions('form', [
        'type' => 'options_select',
        'weight' => -2,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    return $fields;
  }

}
