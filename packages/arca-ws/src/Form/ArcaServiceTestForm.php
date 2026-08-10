<?php

declare(strict_types=1);

namespace Drupal\arca_ws\Form;

use Drupal\arca_ws\ArcaProbeParams;
use Drupal\arca_ws\ArcaWsConnectionTester;
use Drupal\arca_ws\Soap\ArcaWsdlIntrospection;
use Drupal\Component\Utility\Html;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Link;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\State\StateInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Ejecuta prueba WSAA + llamadas de verificación (dummy y, si aplica, consulta con CUIT).
 */
final class ArcaServiceTestForm extends FormBase {

  protected ArcaWsConnectionTester $connectionTester;

  protected StateInterface $state;

  protected EntityStorageInterface $emitterStorage;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $instance = parent::create($container);
    $instance->connectionTester = $container->get('arca_ws.connection_tester');
    $instance->state = $container->get('state');
    $instance->emitterStorage = $container->get('entity_type.manager')->getStorage('arca_emitter');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'arca_service_test_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $entity = $this->getRouteMatch()->getParameter('arca_service');
    $isWsfe = $entity !== NULL
      && (strtolower((string) $entity->id()) === 'wsfe' || strtolower(trim($entity->getWsaaService())) === 'wsfe');

    $probePrefix = 'arca_ws.probe_form.' . ($entity !== NULL ? $entity->id() : 'none');
    $emitters = $this->loadEnabledEmitters();
    $emitterOptions = [];
    foreach ($emitters as $em) {
      $emitterOptions[$em->id()] = $em->label() . ' (' . $em->getCuitEmisor() . ')';
    }
    $savedEmitterId = (string) $this->state->get($probePrefix . '.emitter', '');
    $defaultEmitter = $emitters[$savedEmitterId] ?? reset($emitters);
    $defaultCuitConsulta = $defaultEmitter !== FALSE && $defaultEmitter !== NULL
      ? $defaultEmitter->getCuitEmisor()
      : '';

    $submittedCuit = $form_state->getValue('cuit_contribuyente');
    if (is_string($submittedCuit) && $submittedCuit !== '') {
      $cuitFieldDefault = $submittedCuit;
    }
    else {
      $cleanSaved = preg_replace('/\D/', '', (string) $this->state->get($probePrefix . '.cuit', ''));
      $cuitFieldDefault = strlen($cleanSaved) === 11 ? $cleanSaved : $defaultCuitConsulta;
    }
    $submittedExtra = $form_state->getValue('extra_params');
    $extraFieldDefault = $submittedExtra !== NULL
      ? (string) $submittedExtra
      : (string) $this->state->get($probePrefix . '.extra_params', '');

    $form['intro'] = [
      '#type' => 'item',
      '#title' => $entity !== NULL ? $entity->label() : $this->t('Servicio'),
      '#markup' => '<p>' . $this->t('Se usará el <strong>ambiente</strong> y las <strong>URLs WSAA</strong> de la pestaña General, el <strong>emisor fiscal</strong> elegido abajo (certificado + CUIT emisor) y el <strong>endpoint de negocio</strong> de este servicio.') . '</p>'
        . '<p>' . $this->t('El endpoint ya incluye la URL de conexión: el módulo puede <strong>descargar el WSDL</strong> (con <code>?WSDL</code>) y mostrar los <strong>nombres de métodos y tipos</strong> que expone PHP. Eso orienta qué parámetros puede esperar cada operación; la fuente de verdad sigue siendo el <strong>manual oficial</strong> de ARCA para cada web service.') . '</p>',
    ];

    if ($emitterOptions === []) {
      $form['no_emitters'] = [
        '#type' => 'markup',
        '#markup' => '<p class="messages messages--error">' . $this->t('No hay emisores fiscales habilitados. @link antes de ejecutar la prueba.', [
          '@link' => Link::createFromRoute($this->t('Creá al menos uno en Emisores'), 'entity.arca_emitter.collection')->toString(),
        ]) . '</p>',
      ];
    }

    $submittedEmitter = $form_state->getValue('arca_emitter');
    $emitterDefault = is_string($submittedEmitter) && $submittedEmitter !== ''
      ? $submittedEmitter
      : ($savedEmitterId !== '' && isset($emitterOptions[$savedEmitterId]) ? $savedEmitterId : array_key_first($emitterOptions));

    $form['arca_emitter'] = [
      '#type' => 'select',
      '#title' => $this->t('Emisor fiscal'),
      '#description' => $this->t('CUIT y certificados definidos en la pestaña Emisores. Se recuerda la última elección al ejecutar la prueba.'),
      '#options' => $emitterOptions,
      '#default_value' => $emitterDefault !== NULL ? $emitterDefault : '',
      '#required' => $emitterOptions !== [],
      '#access' => $emitterOptions !== [],
    ];

    $form['cuit_contribuyente'] = [
      '#type' => 'textfield',
      '#title' => $this->t('CUIT del contribuyente a consultar'),
      '#description' => $isWsfe
        ? $this->t('Sin guiones; 11 dígitos. En <strong>WSFEv1</strong> el <code>Auth.Cuit</code> es el CUIT del <strong>emisor fiscal</strong> elegido; este campo es el contribuyente/consulta u otro CUIT según la prueba. Se recuerda el último valor.')
        : $this->t('Sin guiones; 11 dígitos. En servicios de padrón o constancia de inscripción, este CUIT se usa en la prueba (p. ej. <code>getPersona</code>). En otros servicios el campo sigue siendo obligatorio por uniformidad; la prueba actual puede usar solo <code>dummy</code>. Se recuerda el último valor usado al ejecutar la prueba.'),
      '#required' => TRUE,
      '#maxlength' => 13,
      '#default_value' => $cuitFieldDefault,
    ];

    $form['extra_params'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Parámetros adicionales (opcional)'),
      '#description' => $isWsfe
        ? $this->t('Para <strong>WSFEv1</strong>: <code>PtoVta=1</code>, <code>CbteTipo=6</code> (Factura B) u <code>11</code> (Factura C). En <strong>homologación</strong>: <code>FECAE_prueba=1</code> ejecuta <code>FECAESolicitar</code>. El comprador (DocNro) debe ser <strong>distinto</strong> del CUIT del emisor: otro CUIT en el formulario o <code>DocNro=…</code> / <code>CuitReceptor=…</code>. Opcional: importes y <code>CbteFch=YYYYMMDD</code>. Líneas <code>clave=valor</code>; <code>#</code> comentario.')
        : $this->t('Un par por línea: <code>clave=valor</code>. Líneas vacías o que empiezan con <code>#</code> se ignoran. Valores reconocidos: <code>true</code>, <code>false</code>, números o texto. Se mezclan con las llamadas a <code>dummy</code> y <code>getPersona</code>; <strong>no podés sobrescribir</strong> <code>token</code>, <code>sign</code>, <code>cuitRepresentada</code> ni <code>idPersona</code> (los fija la prueba). Los valores se guardan al ejecutar la prueba.'),
      '#rows' => 6,
      '#default_value' => $extraFieldDefault,
    ];

    $preview = $form_state->get('wsdl_preview');
    if (is_string($preview) && $preview !== '') {
      $form['wsdl_preview_box'] = [
        '#type' => 'details',
        '#title' => $this->t('Vista del WSDL (métodos y tipos)'),
        '#open' => TRUE,
        '#weight' => 15,
      ];
      $form['wsdl_preview_box']['text'] = [
        '#type' => 'textarea',
        '#title' => $this->t('Contenido'),
        '#default_value' => $preview,
        '#rows' => min(30, max(10, substr_count($preview, "\n"))),
        '#attributes' => ['readonly' => 'readonly', 'style' => 'font-family: monospace; font-size: 11px; width: 100%;'],
      ];
    }

    $form['actions'] = ['#type' => 'actions', '#weight' => 20];
    $form['actions']['wsdl_introspect'] = [
      '#type' => 'submit',
      '#value' => $this->t('Cargar firma desde WSDL'),
      '#submit' => [[$this, 'submitWsdlIntrospect']],
      '#limit_validation_errors' => [],
      '#weight' => -5,
    ];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Ejecutar prueba'),
      '#button_type' => 'primary',
      '#disabled' => $emitterOptions === [],
    ];
    $form['actions']['cancel'] = [
      '#type' => 'link',
      '#title' => $this->t('Volver al listado'),
      '#url' => Url::fromRoute('entity.arca_service.collection'),
      '#attributes' => ['class' => ['button']],
    ];

    $probe = $form_state->get('probe_result');
    if ($probe !== NULL) {
      $detailEscaped = Html::escape($probe->detail);
      $form['result'] = [
        '#type' => 'details',
        '#title' => $probe->success ? $this->t('Resultado: correcto') : $this->t('Resultado: error'),
        '#open' => TRUE,
        '#weight' => 50,
      ];
      $form['result']['summary'] = [
        '#type' => 'markup',
        '#markup' => '<p>' . Html::escape($probe->summary) . '</p>',
      ];
      // Markup fijo: un textarea con #default_value no se actualizaba tras el POST porque
      // Drupal conservaba el user_input del envío anterior en result[detail].
      $form['result']['detail'] = [
        '#type' => 'item',
        '#title' => $this->t('Detalle técnico'),
        '#markup' => '<pre class="arca-ws-probe-detail" style="font-family: monospace; font-size: 12px; white-space: pre-wrap; max-height: 480px; overflow: auto; padding: 12px; border: 1px solid #ccc; background: #fafafa; line-height: 1.35;">' . $detailEscaped . '</pre>',
      ];
    }

    return $form;
  }

  /**
   * Descarga WSDL del endpoint configurado y muestra métodos/tipos.
   */
  public function submitWsdlIntrospect(array &$form, FormStateInterface $form_state): void {
    $entity = $this->getRouteMatch()->getParameter('arca_service');
    if ($entity === NULL) {
      return;
    }
    $config = $this->config('arca_ws.settings');
    $environment = (string) $config->get('environment');
    $endpoint = $environment === 'production'
      ? trim((string) $entity->getEndpointProduction())
      : trim((string) $entity->getEndpointHomologacion());
    if ($endpoint === '') {
      $this->messenger()->addError($this->t('Configurá el endpoint de negocio para el ambiente actual antes de cargar el WSDL.'));
      $form_state->setRebuild();
      return;
    }
    try {
      $summary = ArcaWsdlIntrospection::formatSummary($endpoint);
      $form_state->set('wsdl_preview', $summary);
      $this->messenger()->addStatus($this->t('Se obtuvo la firma desde el WSDL. Revisá el recuadro «Vista del WSDL».'));
    }
    catch (\Throwable $e) {
      $this->messenger()->addError($this->t('No se pudo leer el WSDL: @m', ['@m' => $e->getMessage()]));
    }
    $form_state->setRebuild();
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $cuit = preg_replace('/\D/', '', (string) $form_state->getValue('cuit_contribuyente'));
    if (strlen($cuit) !== 11) {
      $form_state->setErrorByName('cuit_contribuyente', $this->t('Ingresá un CUIT válido (11 dígitos, sin guiones).'));
    }
    else {
      $form_state->setValue('cuit_contribuyente', $cuit);
    }

    $emitterId = (string) $form_state->getValue('arca_emitter');
    if ($emitterId === '') {
      if ($this->loadEnabledEmitters() !== []) {
        $form_state->setErrorByName('arca_emitter', $this->t('Seleccioná un emisor fiscal.'));
      }
      return;
    }
    $emitter = $this->emitterStorage->load($emitterId);
    if ($emitter === NULL || !$emitter->isEnabled()) {
      $form_state->setErrorByName('arca_emitter', $this->t('El emisor seleccionado no existe o está deshabilitado.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $entity = $this->getRouteMatch()->getParameter('arca_service');
    $cuitConsulta = (string) $form_state->getValue('cuit_contribuyente');
    $extraRaw = (string) $form_state->getValue('extra_params', '');
    $extra = ArcaProbeParams::parseKeyValueText($extraRaw);
    $emitterId = (string) $form_state->getValue('arca_emitter');
    $emitter = $emitterId !== '' ? $this->emitterStorage->load($emitterId) : NULL;
    if ($entity !== NULL && $emitter !== NULL) {
      $probePrefix = 'arca_ws.probe_form.' . $entity->id();
      $this->state->set($probePrefix . '.cuit', $cuitConsulta);
      $this->state->set($probePrefix . '.extra_params', $extraRaw);
      $this->state->set($probePrefix . '.emitter', $emitterId);
    }
    if ($emitter === NULL) {
      $this->messenger()->addError($this->t('No se pudo cargar el emisor fiscal.'));
      $form_state->setRebuild();
      return;
    }
    $result = $this->connectionTester->probeService($entity, $emitter, $cuitConsulta, $extra);
    $form_state->set('probe_result', $result);
    $userInput = $form_state->getUserInput();
    unset($userInput['result']);
    $form_state->setUserInput($userInput);
    if ($result->success) {
      $this->messenger()->addStatus($result->summary);
    }
    else {
      $this->messenger()->addError($result->summary);
    }
    $form_state->setRebuild();
  }

  /**
   * @return array<string, \Drupal\arca_ws\Entity\ArcaEmitter>
   *   Clave = id de entidad.
   */
  private function loadEnabledEmitters(): array {
    $ids = $this->emitterStorage->getQuery()
      ->accessCheck(TRUE)
      ->condition('enabled', TRUE)
      ->sort('label')
      ->execute();
    if ($ids === []) {
      return [];
    }
    /** @var array<string, \Drupal\arca_ws\Entity\ArcaEmitter> $out */
    $out = $this->emitterStorage->loadMultiple($ids);

    return $out;
  }

}
