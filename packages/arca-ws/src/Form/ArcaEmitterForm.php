<?php

declare(strict_types=1);

namespace Drupal\arca_ws\Form;

use Drupal\arca_ws\CertificateKeyPairValidator;
use Drupal\arca_ws\Entity\ArcaEmitter;
use Drupal\Core\Entity\EntityForm;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StreamWrapper\StreamWrapperManagerInterface;
use Drupal\Core\State\StateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Alta/edición de emisor fiscal (CUIT + certificados).
 */
final class ArcaEmitterForm extends EntityForm {

  public function __construct(
    protected StateInterface $state,
    protected StreamWrapperManagerInterface $streamWrapperManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('state'),
      $container->get('stream_wrapper_manager'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function form(array $form, FormStateInterface $form_state): array {
    $form = parent::form($form, $form_state);
    /** @var \Drupal\arca_ws\Entity\ArcaEmitter $entity */
    $entity = $this->entity;

    $form['label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Nombre visible'),
      '#maxlength' => 255,
      '#default_value' => $entity->label(),
      '#required' => TRUE,
    ];

    $form['id'] = [
      '#type' => 'machine_name',
      '#default_value' => $entity->id(),
      '#machine_name' => [
        'exists' => [ArcaEmitter::class, 'load'],
        'source' => ['label'],
      ],
      '#disabled' => !$entity->isNew(),
    ];

    $form['cuit_emisor'] = [
      '#type' => 'textfield',
      '#title' => $this->t('CUIT emisor'),
      '#description' => $this->t('CUIT de la razón social que emite (11 dígitos, sin guiones). En WSFE es <code>Auth.Cuit</code>.'),
      '#default_value' => $entity->getCuitEmisor(),
      '#required' => TRUE,
      '#maxlength' => 13,
    ];

    $form['domicilio_fiscal'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Domicilio fiscal / comercial'),
      '#description' => $this->t('Se muestra en el PDF del comprobante (similar al comprobante en papel AFIP).'),
      '#default_value' => $entity->getDomicilioFiscal(),
      '#rows' => 2,
    ];

    $form['ingresos_brutos'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Ingresos brutos'),
      '#description' => $this->t('Número o leyenda de IIBB para el PDF (p. ej. mismo CUIT o jurisdicción).'),
      '#default_value' => $entity->getIngresosBrutos(),
      '#maxlength' => 128,
    ];

    $form['condicion_iva'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Condición frente al IVA (emisor)'),
      '#description' => $this->t('Texto tal como debe figurar en el comprobante (p. ej. Responsable Monotributo).'),
      '#default_value' => $entity->getCondicionIva(),
      '#maxlength' => 128,
    ];

    $form['certs_homologacion'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Certificados — homologación'),
    ];
    $form['certs_homologacion']['certificate_path_homologacion'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Ruta certificado (PEM) — homologación'),
      '#default_value' => $entity->getCertificatePathHomologacion(),
    ];
    $form['certs_homologacion']['private_key_path_homologacion'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Ruta clave privada — homologación'),
      '#default_value' => $entity->getPrivateKeyPathHomologacion(),
    ];

    $form['certs_production'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Certificados — producción'),
    ];
    $form['certs_production']['certificate_path_production'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Ruta certificado (PEM) — producción'),
      '#default_value' => $entity->getCertificatePathProduction(),
    ];
    $form['certs_production']['private_key_path_production'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Ruta clave privada — producción'),
      '#default_value' => $entity->getPrivateKeyPathProduction(),
    ];

    $form['certificate_passphrase'] = [
      '#type' => 'password',
      '#title' => $this->t('Passphrase del certificado (opcional)'),
      '#description' => $this->t('Por emisor, en State API (no se exporta). Dejar vacío para conservar el valor actual.'),
    ];

    $form['notes'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Notas internas'),
      '#default_value' => $entity->getNotes(),
      '#rows' => 3,
    ];

    $form['enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Emisor habilitado'),
      '#default_value' => $entity->isEnabled(),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);
    foreach ([
      'certificate_path_homologacion',
      'private_key_path_homologacion',
      'certificate_path_production',
      'private_key_path_production',
      'notes',
      'domicilio_fiscal',
      'ingresos_brutos',
      'condicion_iva',
    ] as $key) {
      $form_state->setValue($key, trim((string) ($form_state->getValue($key) ?? '')));
    }
    $cuit = preg_replace('/\D/', '', (string) $form_state->getValue('cuit_emisor'));
    if (strlen($cuit) !== 11) {
      $form_state->setErrorByName('cuit_emisor', $this->t('Ingrese un CUIT válido (11 dígitos).'));
    }
    else {
      $form_state->setValue('cuit_emisor', $cuit);
    }

    $path_keys = [
      'certificate_path_homologacion',
      'private_key_path_homologacion',
      'certificate_path_production',
      'private_key_path_production',
    ];
    foreach ($path_keys as $key) {
      $path = trim((string) $form_state->getValue($key));
      if ($path !== '') {
        $resolved = $this->resolvePath($path);
        if (!is_readable($resolved)) {
          $form_state->setErrorByName($key, $this->t('No se puede leer el archivo en @path.', ['@path' => $resolved]));
        }
      }
    }

    /** @var \Drupal\arca_ws\Entity\ArcaEmitter $entity */
    $entity = $this->entity;
    $emitterId = $entity->isNew() ? (string) $form_state->getValue('id') : $entity->id();
    $passInput = (string) $form_state->getValue('certificate_passphrase');
    $effectivePass = $passInput !== '' ? $passInput : (string) $this->state->get('arca_ws.emitter.' . $emitterId . '.passphrase', '');
    $passForOpenssl = $effectivePass !== '' ? $effectivePass : NULL;

    $pair_specs = [
      ['certificate_path_homologacion', 'private_key_path_homologacion'],
      ['certificate_path_production', 'private_key_path_production'],
    ];
    $errors = $form_state->getErrors();
    foreach ($pair_specs as [$certKey, $keyKey]) {
      $cp = trim((string) $form_state->getValue($certKey));
      $kp = trim((string) $form_state->getValue($keyKey));
      if ($cp === '' || $kp === '') {
        continue;
      }
      if (isset($errors[$certKey]) || isset($errors[$keyKey])) {
        continue;
      }
      try {
        CertificateKeyPairValidator::assertPemKeyPair(
          $this->resolvePath($cp),
          $this->resolvePath($kp),
          $passForOpenssl,
        );
      }
      catch (\RuntimeException $e) {
        $form_state->setErrorByName($certKey, $this->t('@msg', ['@msg' => $e->getMessage()]));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state): int {
    $status = parent::save($form, $form_state);
    /** @var \Drupal\arca_ws\Entity\ArcaEmitter $entity */
    $entity = $this->entity;
    $pass = (string) $form_state->getValue('certificate_passphrase');
    if ($pass !== '') {
      $this->state->set('arca_ws.emitter.' . $entity->id() . '.passphrase', $pass);
    }
    $this->messenger()->addStatus($this->t('Emisor guardado.'));
    $form_state->setRedirectUrl($entity->toUrl('collection'));
    return $status;
  }

  private function resolvePath(string $path): string {
    if (str_starts_with($path, '/') || (strlen($path) > 2 && ctype_alpha($path[0]) && $path[1] === ':')) {
      return $path;
    }
    $uri = 'private://' . ltrim(str_replace('\\', '/', $path), '/');
    if ($this->streamWrapperManager->isValidUri($uri)) {
      $wrapper = $this->streamWrapperManager->getViaUri($uri);
      if ($wrapper !== NULL) {
        $real = $wrapper->realpath();
        if ($real !== FALSE && $real !== NULL) {
          return $real;
        }
      }
    }
    return $path;
  }

}
