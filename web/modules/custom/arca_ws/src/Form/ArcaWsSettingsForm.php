<?php

declare(strict_types=1);

namespace Drupal\arca_ws\Form;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\TypedConfigManagerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Configuración global ARCA (solo ambiente y URLs WSAA).
 *
 * CUIT emisor y certificados se configuran en la pestaña Emisores.
 */
final class ArcaWsSettingsForm extends ConfigFormBase {

  public function __construct(
    ConfigFactoryInterface $config_factory,
    TypedConfigManagerInterface $typed_config,
  ) {
    parent::__construct($config_factory, $typed_config);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): ArcaWsSettingsForm {
    return new static(
      $container->get('config.factory'),
      $container->get('config.typed'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'arca_ws_settings_form';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['arca_ws.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('arca_ws.settings');

    $form['environment'] = [
      '#type' => 'radios',
      '#title' => $this->t('Ambiente'),
      '#options' => [
        'homologacion' => $this->t('Homologación'),
        'production' => $this->t('Producción'),
      ],
      '#default_value' => $config->get('environment'),
      '#required' => TRUE,
      '#description' => $this->t('Define qué URL WSAA y qué endpoints de negocio (por servicio) usa el sitio. Los certificados y el CUIT emisor se eligen por <strong>emisor fiscal</strong> en la pestaña Emisores.'),
    ];

    $form['wsaa_endpoint_homologacion'] = [
      '#type' => 'url',
      '#title' => $this->t('WSAA homologación'),
      '#default_value' => $config->get('wsaa_endpoint_homologacion'),
      '#required' => TRUE,
    ];

    $form['wsaa_endpoint_production'] = [
      '#type' => 'url',
      '#title' => $this->t('WSAA producción'),
      '#default_value' => $config->get('wsaa_endpoint_production'),
      '#required' => TRUE,
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->config('arca_ws.settings')
      ->set('environment', $form_state->getValue('environment'))
      ->set('wsaa_endpoint_homologacion', $form_state->getValue('wsaa_endpoint_homologacion'))
      ->set('wsaa_endpoint_production', $form_state->getValue('wsaa_endpoint_production'))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
