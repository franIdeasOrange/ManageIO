<?php

declare(strict_types=1);

namespace Drupal\arca_ws_comprobante\Wsfe;

use Drupal\arca_ws\ArcaEmitterInterface;
use Drupal\arca_ws\ArcaServiceInterface;
use Drupal\arca_ws\CertificateKeyPairValidator;
use Drupal\arca_ws\Wsaa\ArcaWsaaTicketResolver;
use Drupal\arca_ws\Wsfe\WsfeClientInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\StreamWrapper\StreamWrapperManagerInterface;
use Drupal\Core\State\StateInterface;
use Psr\Log\LoggerInterface;
use Drupal\arca_ws_comprobante\NoFiscal\NoFiscalSequenceAssigner;

/**
 * Solicita CAE vía WSFE al guardar un comprobante y escribe el resultado en los campos.
 */
final class ComprobanteWsfeIssuer {

  /**
   * IDs de objeto (spl_object_id) para los que no debe ejecutarse WSFE en este guardado.
   *
   * @var array<int, true>
   */
  private static array $skipObjectIds = [];

  /**
   * Omite la emisión WSFE una vez para esta instancia de entidad (importaciones, scripts).
   */
  public static function skipOnceForEntity(ContentEntityInterface $entity): void {
    self::$skipObjectIds[spl_object_id($entity)] = TRUE;
  }

  public function __construct(
    protected ConfigFactoryInterface $configFactory,
    protected StateInterface $state,
    protected StreamWrapperManagerInterface $streamWrapperManager,
    protected EntityTypeManagerInterface $entityTypeManager,
    protected LoggerInterface $logger,
    protected WsfeClientInterface $wsfeClient,
    protected ArcaWsaaTicketResolver $wsaaTicketResolver,
  ) {}

  /**
   * Ejecuta emisión si corresponde y muta la entidad antes del guardado en storage.
   */
  public function applyOnPresave(ContentEntityInterface $entity): void {
    if ($entity->getEntityTypeId() !== 'comprobante') {
      return;
    }
    if ($entity->bundle() === NoFiscalSequenceAssigner::BUNDLE_NO_FISCAL) {
      return;
    }
    $oid = spl_object_id($entity);
    if (isset(self::$skipObjectIds[$oid])) {
      unset(self::$skipObjectIds[$oid]);
      return;
    }
    if (!$entity->hasField('field_arca_emitter')) {
      return;
    }
    if ($entity->hasField('field_arca_cae') && !$entity->get('field_arca_cae')->isEmpty()) {
      $cae = trim((string) $entity->get('field_arca_cae')->value);
      if ($cae !== '') {
        return;
      }
    }

    if ($entity->get('field_arca_emitter')->isEmpty()) {
      $this->setFiscalMessage($entity, 'R', 'Falta el emisor fiscal (campo field_arca_emitter).');
      return;
    }

    $emitterId = $entity->get('field_arca_emitter')->target_id;
    if ($emitterId === NULL || $emitterId === '') {
      $this->setFiscalMessage($entity, 'R', 'Falta el emisor fiscal (referencia vacía).');
      return;
    }

    /** @var \Drupal\arca_ws\ArcaEmitterInterface|null $emitter */
    $emitter = $this->entityTypeManager->getStorage('arca_emitter')->load($emitterId);
    if (!$emitter instanceof ArcaEmitterInterface || !$emitter->isEnabled()) {
      $this->setFiscalMessage($entity, 'R', 'El emisor fiscal no existe o está deshabilitado.');
      return;
    }

    $arcaService = $this->loadWsfeArcaService();
    if ($arcaService === NULL) {
      $this->setFiscalMessage($entity, 'R', 'No hay un servicio ARCA WSFE habilitado (wsaa_service = wsfe).');
      return;
    }

    $validationMsg = $this->validateComprobanteFields($entity);
    if ($validationMsg !== NULL) {
      $this->setFiscalMessage($entity, 'R', $validationMsg);
      return;
    }

    $cuitEmisor = preg_replace('/\D/', '', $emitter->getCuitEmisor()) ?? '';
    if (strlen($cuitEmisor) !== 11) {
      $this->setFiscalMessage($entity, 'R', 'El CUIT del emisor debe tener 11 dígitos.');
      return;
    }

    $docReceptor = preg_replace('/\D/', '', (string) $entity->get('field_arca_doc_nro')->value) ?? '';
    if ($docReceptor === $cuitEmisor) {
      $this->setFiscalMessage(
        $entity,
        'R',
        'El CUIT/documento del receptor no puede coincidir con el CUIT del emisor (AFIP error 10069).',
      );
      return;
    }

    $config = $this->configFactory->get('arca_ws.settings');
    $environment = (string) $config->get('environment');

    try {
      $ctx = $this->buildConnectionContext((string) $emitterId, $emitter, $arcaService, $environment, $cuitEmisor);
    }
    catch (\Throwable $e) {
      $this->logger->error('ARCA comprobante presave: @m', ['@m' => $e->getMessage()]);
      $this->setFiscalMessage($entity, 'R', $e->getMessage());
      return;
    }

    $logScratch = [];
    try {
      $wsaa = $this->wsaaTicketResolver->resolveLoginTicket(
        $environment,
        $ctx['wsaaUrl'],
        $arcaService->getWsaaService(),
        $cuitEmisor,
        $ctx['certReal'],
        $ctx['keyReal'],
        $ctx['passphrase'] !== '' ? $ctx['passphrase'] : NULL,
        $logScratch,
      );
      unset($wsaa['_status_line']);

      $ptoVta = (int) $entity->get('field_arca_pto_vta')->value;
      $cbteTipo = (int) $entity->get('field_arca_cbte_tipo')->value;

      $ultimo = $this->wsfeClient->feCompUltimoAutorizado(
        $ctx['endpoint'],
        $wsaa['token'],
        $wsaa['sign'],
        $cuitEmisor,
        $ptoVta,
        $cbteTipo,
      );
      $ultimoErrs = $this->wsfeClient->parseUltimoAutorizadoBusinessErrors($ultimo['result'] ?? NULL);
      $ultimoBody = (string) ($ultimo['last_response'] ?? '');
      if ($ultimoErrs === [] && (str_contains($ultimoBody, 'LoginFault') || str_contains($ultimoBody, 'notAuthorized') || str_contains($ultimoBody, 'NotAuthorized'))) {
        $ultimoErrs[] = 'Posible rechazo de autenticación en WSFE (revisar certificado y TA).';
      }
      if ($ultimoErrs !== []) {
        $this->setFiscalMessage($entity, 'R', 'FECompUltimoAutorizado: ' . implode(' | ', $ultimoErrs));
        return;
      }

      $ultimoNro = $this->extractUltimoCbteNro($ultimo['result'] ?? NULL);
      $nextNro = $ultimoNro + 1;

      $cbteFch = $this->resolveCbteFchYmd($entity);
      try {
        $feCAEReq = ComprobanteFeCAEReqBuilder::build($entity, $nextNro, $cbteFch);
      }
      catch (\InvalidArgumentException $e) {
        $this->setFiscalMessage($entity, 'R', $e->getMessage());
        return;
      }

      $fecae = $this->wsfeClient->fecaeSolicitar(
        $ctx['endpoint'],
        $wsaa['token'],
        $wsaa['sign'],
        $cuitEmisor,
        $feCAEReq,
      );

      $fecaeErrs = $this->wsfeClient->parseFECAESolicitarBusinessErrors($fecae['result'] ?? NULL);
      $fecaeBody = (string) ($fecae['last_response'] ?? '');
      if ($fecaeErrs === [] && (str_contains($fecaeBody, 'LoginFault') || str_contains($fecaeBody, 'notAuthorized') || str_contains($fecaeBody, 'NotAuthorized'))) {
        $fecaeErrs[] = 'Posible rechazo de autenticación en WSFE (revisar certificado y TA).';
      }
      if ($fecaeErrs !== []) {
        $this->setFiscalMessage($entity, 'R', 'FECAESolicitar: ' . implode(' | ', $fecaeErrs));
        return;
      }

      $det = $this->extractFecaeDetResponse($fecae['result'] ?? NULL);
      if ($det === NULL) {
        $this->setFiscalMessage($entity, 'R', 'FECAESolicitar no devolvió detalle de comprobante reconocible.');
        return;
      }

      $this->applyDetToEntity($entity, $det, $nextNro);
    }
    catch (\SoapFault $e) {
      $this->logger->error('ARCA comprobante SOAP: @m', ['@m' => $e->getMessage()]);
      $this->setFiscalMessage($entity, 'R', 'SOAP: ' . $e->getMessage());
    }
    catch (\Throwable $e) {
      $this->logger->error('ARCA comprobante: @m', ['@m' => $e->getMessage()]);
      $this->setFiscalMessage($entity, 'R', $e->getMessage());
    }
  }

  private function loadWsfeArcaService(): ?ArcaServiceInterface {
    $storage = $this->entityTypeManager->getStorage('arca_service');
    $candidates = $storage->loadMultiple();
    $best = NULL;
    foreach ($candidates as $row) {
      if (!$row instanceof ArcaServiceInterface || !$row->isEnabled()) {
        continue;
      }
      if (strtolower(trim($row->getWsaaService())) !== 'wsfe') {
        continue;
      }
      if ($row->id() === 'wsfe') {
        return $row;
      }
      $best ??= $row;
    }

    return $best;
  }

  /**
   * @return array{wsaaUrl: string, endpoint: string, certReal: string, keyReal: string, passphrase: string}
   */
  private function buildConnectionContext(
    string $emitterConfigId,
    ArcaEmitterInterface $emitter,
    ArcaServiceInterface $arcaService,
    string $environment,
    string $cuitEmisor11,
  ): array {
    $config = $this->configFactory->get('arca_ws.settings');
    if (strlen($cuitEmisor11) !== 11) {
      throw new \RuntimeException('El CUIT del emisor debe tener 11 dígitos.');
    }

    if ($environment === 'production') {
      $wsaaUrl = (string) $config->get('wsaa_endpoint_production');
      $certPath = trim((string) $emitter->getCertificatePathProduction());
      $keyPath = trim((string) $emitter->getPrivateKeyPathProduction());
      $envLabel = 'producción';
      $endpoint = trim((string) $arcaService->getEndpointProduction());
    }
    else {
      $wsaaUrl = (string) $config->get('wsaa_endpoint_homologacion');
      $certPath = trim((string) $emitter->getCertificatePathHomologacion());
      $keyPath = trim((string) $emitter->getPrivateKeyPathHomologacion());
      $envLabel = 'homologación';
      $endpoint = trim((string) $arcaService->getEndpointHomologacion());
    }

    if ($wsaaUrl === '') {
      throw new \RuntimeException('Falta la URL WSAA para el ambiente seleccionado.');
    }
    if ($certPath === '' || $keyPath === '') {
      throw new \RuntimeException('Configurá certificado y clave para ' . $envLabel . ' en el emisor fiscal.');
    }
    if ($endpoint === '') {
      throw new \RuntimeException('Configurá el endpoint WSFE para ' . $envLabel . ' en el servicio ARCA.');
    }

    $certReal = $this->resolvePath($certPath);
    $keyReal = $this->resolvePath($keyPath);
    if (!is_readable($certReal) || !is_readable($keyReal)) {
      throw new \RuntimeException('No se pueden leer certificado o clave en: ' . $certReal . ' / ' . $keyReal);
    }

    $pass = (string) $this->state->get('arca_ws.emitter.' . $emitterConfigId . '.passphrase', '');
    if ($pass === '') {
      $pass = (string) $this->state->get('arca_ws.certificate_passphrase', '');
    }
    $passphrase = $pass !== '' ? $pass : '';

    CertificateKeyPairValidator::assertPemKeyPair(
      $certReal,
      $keyReal,
      $passphrase !== '' ? $passphrase : NULL,
    );

    return [
      'wsaaUrl' => $wsaaUrl,
      'endpoint' => $endpoint,
      'certReal' => $certReal,
      'keyReal' => $keyReal,
      'passphrase' => $passphrase,
    ];
  }

  private function resolvePath(string $path): string {
    $path = trim($path);
    if ($path === '') {
      return $path;
    }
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

  private function validateComprobanteFields(ContentEntityInterface $entity): ?string {
    $needed = [
      'field_arca_pto_vta',
      'field_arca_cbte_tipo',
      'field_arca_doc_tipo',
      'field_arca_doc_nro',
      'field_arca_imp_total',
    ];
    foreach ($needed as $f) {
      if (!$entity->hasField($f) || $entity->get($f)->isEmpty()) {
        return 'Completá el campo fiscal obligatorio: ' . $f . '.';
      }
    }

    $cbteTipo = (int) $entity->get('field_arca_cbte_tipo')->value;
    if ($cbteTipo === 6) {
      foreach (['field_arca_imp_neto', 'field_arca_imp_iva'] as $f) {
        if (!$entity->hasField($f) || $entity->get($f)->isEmpty()) {
          return 'Para Factura B (tipo 6) completá: ' . $f . '.';
        }
      }
    }

    $docNro = preg_replace('/\D/', '', (string) $entity->get('field_arca_doc_nro')->value) ?? '';
    if (strlen($docNro) < 1) {
      return 'El documento del receptor (field_arca_doc_nro) no es válido.';
    }

    $docTipo = (int) $entity->get('field_arca_doc_tipo')->value;
    if ($docTipo === 80 && strlen($docNro) !== 11) {
      return 'Con DocTipo 80 (CUIT) el número debe tener 11 dígitos (field_arca_doc_nro).';
    }

    if ($entity->hasField('field_arca_iva_cond_receptor') && $entity->get('field_arca_iva_cond_receptor')->isEmpty()) {
      return 'Elegí la condición IVA del receptor (RG 5.616 / WSFE CondicionIVAReceptorId).';
    }

    $concepto = ComprobanteFeCAEReqBuilder::conceptoAfipId($entity);
    if (in_array($concepto, [2, 3], TRUE)) {
      foreach (['field_arca_fch_serv_desde' => 'inicio', 'field_arca_fch_serv_hasta' => 'fin'] as $field => $label) {
        if (!$entity->hasField($field) || $entity->get($field)->isEmpty()) {
          return 'Concepto servicios o productos y servicios (2 o 3): completá la fecha de ' . $label . ' del período facturado (' . $field . ' → WSFE FchServDesde/FchServHasta).';
        }
      }
      $rawDesde = (string) $entity->get('field_arca_fch_serv_desde')->value;
      $rawHasta = (string) $entity->get('field_arca_fch_serv_hasta')->value;
      $tsDesde = strtotime(substr($rawDesde, 0, 10));
      $tsHasta = strtotime(substr($rawHasta, 0, 10));
      if ($tsDesde === FALSE || $tsHasta === FALSE || $tsDesde > $tsHasta) {
        return 'El período de servicio debe tener fechas válidas y la fecha desde no puede ser posterior a la fecha hasta.';
      }
      if (!$entity->hasField('field_arca_fch_vto_pago') || $entity->get('field_arca_fch_vto_pago')->isEmpty()) {
        return 'Con período de servicio (FchServDesde/Hasta) AFIP exige la fecha de vencimiento del pago — completá field_arca_fch_vto_pago (WSFE FchVtoPago, error 10035).';
      }
    }

    return NULL;
  }

  private function resolveCbteFchYmd(ContentEntityInterface $entity): string {
    if ($entity->hasField('field_arca_cbte_fch') && !$entity->get('field_arca_cbte_fch')->isEmpty()) {
      $raw = $entity->get('field_arca_cbte_fch')->value;
      if (is_string($raw) && preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $raw, $m)) {
        return $m[1] . $m[2] . $m[3];
      }
    }

    return date('Ymd');
  }

  private function extractUltimoCbteNro(mixed $ultimoResult): int {
    if (!is_object($ultimoResult)) {
      throw new \RuntimeException('Respuesta inválida de FECompUltimoAutorizado.');
    }
    $inner = $ultimoResult->FECompUltimoAutorizadoResult ?? NULL;
    if (!is_object($inner) || !property_exists($inner, 'CbteNro')) {
      throw new \RuntimeException('FECompUltimoAutorizado no devolvió CbteNro.');
    }

    return (int) $inner->CbteNro;
  }

  private function extractFecaeDetResponse(mixed $wrapper): ?object {
    if (!is_object($wrapper)) {
      return NULL;
    }
    $inner = $wrapper->FECAESolicitarResult ?? NULL;
    if (!is_object($inner)) {
      return NULL;
    }
    $det = $inner->FeDetResp ?? NULL;
    if (!is_object($det)) {
      return NULL;
    }
    $resp = $det->FECAEDetResponse ?? NULL;
    if (is_array($resp)) {
      $first = $resp[0] ?? NULL;

      return is_object($first) ? $first : NULL;
    }

    return is_object($resp) ? $resp : NULL;
  }

  private function applyDetToEntity(ContentEntityInterface $entity, object $det, int $expectedCbteNro): void {
    $resultado = isset($det->Resultado) ? strtoupper(trim((string) $det->Resultado)) : '';
    $cae = isset($det->CAE) ? trim((string) $det->CAE) : '';
    $caeVto = isset($det->CAEFchVto) ? trim((string) $det->CAEFchVto) : '';
    $obsText = $this->formatObservaciones($det->Observaciones ?? NULL);

    if ($entity->hasField('field_arca_resultado')) {
      $entity->set('field_arca_resultado', $resultado !== '' ? $resultado : 'R');
    }
    if ($entity->hasField('field_arca_observaciones')) {
      $finalObs = $obsText;
      if ($finalObs === '' && $resultado !== 'A') {
        $finalObs = 'Comprobante no autorizado por AFIP (sin detalle en Observaciones).';
      }
      $entity->set('field_arca_observaciones', $finalObs);
    }

    if ($resultado !== 'A' || $cae === '') {
      return;
    }

    if ($entity->hasField('field_arca_cae')) {
      $entity->set('field_arca_cae', $cae);
    }
    if ($entity->hasField('field_arca_cae_vto')) {
      $entity->set('field_arca_cae_vto', $caeVto);
    }
    if ($entity->hasField('field_arca_cbte_nro')) {
      $entity->set('field_arca_cbte_nro', $expectedCbteNro);
    }
  }

  private function formatObservaciones(mixed $obs): string {
    if ($obs === NULL) {
      return '';
    }
    if (is_string($obs)) {
      return trim($obs);
    }
    if (!is_object($obs)) {
      return '';
    }
    $lines = [];
    $list = $obs->Obs ?? NULL;
    if ($list === NULL) {
      return '';
    }
    if (!is_array($list)) {
      $list = [$list];
    }
    foreach ($list as $o) {
      if (!is_object($o)) {
        continue;
      }
      $code = isset($o->Code) ? (string) $o->Code : '';
      $msg = isset($o->Msg) ? (string) $o->Msg : '';
      $line = trim($code !== '' ? $code . ': ' . $msg : $msg);
      if ($line !== '') {
        $lines[] = $line;
      }
    }

    return implode("\n", $lines);
  }

  private function setFiscalMessage(ContentEntityInterface $entity, string $code, string $message): void {
    if ($entity->hasField('field_arca_resultado')) {
      $entity->set('field_arca_resultado', $code);
    }
    if ($entity->hasField('field_arca_observaciones')) {
      $entity->set('field_arca_observaciones', $message);
    }
  }

}
