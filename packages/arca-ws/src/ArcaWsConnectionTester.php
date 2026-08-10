<?php

declare(strict_types=1);

namespace Drupal\arca_ws;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\StreamWrapper\StreamWrapperManagerInterface;
use Drupal\Core\State\StateInterface;
use Drupal\arca_ws\Soap\ArcaBusinessSoapOptions;
use Drupal\arca_ws\Wsaa\ArcaWsaaTicketResolver;
use Drupal\arca_ws\Wsfe\WsfeClientInterface;
use Drupal\arca_ws\Wsfe\WsfeProbeFeCAEReqBuilder;
use Psr\Log\LoggerInterface;

/**
 * Ejecuta prueba WSAA + llamadas de verificación según el servicio (padrón, WSFEv1, etc.).
 */
final class ArcaWsConnectionTester {

  public function __construct(
    protected ConfigFactoryInterface $configFactory,
    protected StateInterface $state,
    protected StreamWrapperManagerInterface $streamWrapperManager,
    protected LoggerInterface $logger,
    protected WsfeClientInterface $wsfeClient,
    protected ArcaWsaaTicketResolver $wsaaTicketResolver,
  ) {}

  /**
   * Prueba el servicio usando el ambiente global, el emisor elegido y el servicio de negocio.
   *
   * @param string $cuitContribuyente
   *   CUIT sin guiones (11 dígitos). Obligatorio en UI para todo servicio; se envía
   *   a ARCA en consultas tipo getPersona cuando el WS lo admite.
   * @param array<string, scalar> $extraParams
   *   Pares clave-valor opcionales (p. ej. tags extra de getPersona_v2). No pueden
   *   reemplazar token, sign ni cuit del emisor: esos campos los fija siempre la prueba.
   */
  public function probeService(ArcaServiceInterface $entity, ArcaEmitterInterface $emitter, string $cuitContribuyente, array $extraParams = []): ArcaProbeResult {
    $config = $this->configFactory->get('arca_ws.settings');
    $environment = (string) $config->get('environment');
    $cuit = preg_replace('/\D/', '', $emitter->getCuitEmisor()) ?? '';

    $lines = [];
    try {
      $cuitContribuyente = preg_replace('/\D/', '', $cuitContribuyente) ?? '';
      if (strlen($cuitContribuyente) !== 11) {
        throw new \RuntimeException('El CUIT del contribuyente a consultar debe tener 11 dígitos.');
      }

      if (!$emitter->isEnabled()) {
        throw new \RuntimeException('El emisor fiscal seleccionado está deshabilitado.');
      }

      if (strlen($cuit) !== 11) {
        throw new \RuntimeException('Configurá un CUIT emisor válido (11 dígitos) en el perfil de emisor fiscal.');
      }

      if ($environment === 'production') {
        $wsaaUrl = (string) $config->get('wsaa_endpoint_production');
        $certPath = trim((string) $emitter->getCertificatePathProduction());
        $keyPath = trim((string) $emitter->getPrivateKeyPathProduction());
        $envLabel = 'producción';
      }
      else {
        $wsaaUrl = (string) $config->get('wsaa_endpoint_homologacion');
        $certPath = trim((string) $emitter->getCertificatePathHomologacion());
        $keyPath = trim((string) $emitter->getPrivateKeyPathHomologacion());
        $envLabel = 'homologación';
      }

      if ($wsaaUrl === '') {
        throw new \RuntimeException('Falta la URL WSAA para el ambiente seleccionado.');
      }
      if ($certPath === '' || $keyPath === '') {
        throw new \RuntimeException('Configurá certificado y clave para ' . $envLabel . ' en el emisor «' . $emitter->label() . '».');
      }

      $endpoint = $environment === 'production'
        ? trim((string) $entity->getEndpointProduction())
        : trim((string) $entity->getEndpointHomologacion());

      if ($endpoint === '') {
        throw new \RuntimeException('Configurá el endpoint de negocio para ' . $envLabel . ' en este servicio.');
      }

      $certReal = $this->resolvePath($certPath);
      $keyReal = $this->resolvePath($keyPath);
      if (!is_readable($certReal) || !is_readable($keyReal)) {
        throw new \RuntimeException('No se pueden leer certificado o clave en: ' . $certReal . ' / ' . $keyReal);
      }

      $emitterId = $emitter->id();
      $pass = (string) $this->state->get('arca_ws.emitter.' . $emitterId . '.passphrase', '');
      if ($pass === '') {
        $pass = (string) $this->state->get('arca_ws.certificate_passphrase', '');
      }
      $passphrase = $pass !== '' ? $pass : '';

      CertificateKeyPairValidator::assertPemKeyPair(
        $certReal,
        $keyReal,
        $passphrase !== '' ? $passphrase : NULL,
      );
      $lines[] = 'Emisor fiscal: «' . $emitter->label() . '» (CUIT ' . $cuit . ').';
      $lines[] = 'Comprobación local: el certificado PEM y la clave privada forman pareja (OpenSSL).';
      $lines[] = '';

      $lines[] = 'Paso 1 — WSAA: ticket para «' . $entity->getWsaaService() . '» (' . $envLabel . ')…';

      $wsaa = $this->wsaaTicketResolver->resolveLoginTicket(
        $environment,
        $wsaaUrl,
        $entity->getWsaaService(),
        $cuit,
        $certReal,
        $keyReal,
        $passphrase !== '' ? $passphrase : NULL,
        $lines,
      );

      $lines[] = $wsaa['_status_line'];
      unset($wsaa['_status_line']);
      $lines[] = '';
      if ($extraParams !== []) {
        if ($this->serviceSupportsWsfeProbe($entity)) {
          $lines[] = 'Parámetros adicionales (WSFEv1): PtoVta y CbteTipo para FECompUltimoAutorizado (por defecto 1 y 6). En **homologación**, FECAE_prueba=1 agrega FECAESolicitar; el comprador (DocNro) debe ser **distinto** del emisor: usá el CUIT del formulario o DocNro=… / CuitReceptor=… en parámetros adicionales.';
        }
        else {
          $lines[] = 'Parámetros adicionales (se mezclan en el cuerpo SOAP; la prueba siempre impone token, sign, CUIT del emisor e idPersona):';
        }
        $lines[] = print_r($extraParams, TRUE);
        $lines[] = '';
      }

      $wsaaName = strtolower(trim($entity->getWsaaService()));
      $lastBusinessRequest = '';
      $lastBusinessResponse = '';

      if ($this->serviceSupportsWsfeProbe($entity)) {
        $lines[] = 'Nota WSFEv1: Auth.Cuit es el **CUIT del emisor fiscal** elegido. El CUIT del formulario no se usa en FEDummy ni FECompUltimoAutorizado. Con FECAE_prueba=1 el comprador es DocTipo 80 / DocNro: **distinto** del emisor (formulario o parámetros DocNro / CuitReceptor).';
        $lines[] = '';
        $lines[] = 'Paso 2 — WSFEv1: FEDummy (estado AppServer / DbServer / AuthServer)…';
        try {
          $feDummy = $this->wsfeClient->fedummy($endpoint);
        }
        catch (\SoapFault $e) {
          $this->throwSoapFaultFromWsfeClient($e, 'FEDummy falló.');
        }
        $lines[] = 'FEDummy OK.';
        if (isset($feDummy['result'])) {
          $lines[] = '';
          $lines[] = 'Respuesta FEDummy (resumen):';
          $lines[] = print_r($feDummy['result'], TRUE);
        }
        $lastBusinessRequest = $feDummy['last_request'] ?? '';
        $lastBusinessResponse = $feDummy['last_response'] ?? '';

        $ptoVta = $this->intExtraParam($extraParams, ['PtoVta', 'pto_vta', 'ptovta'], 1);
        $cbteTipo = $this->intExtraParam($extraParams, ['CbteTipo', 'cbte_tipo', 'cbteTipo'], 6);
        $lines[] = '';
        $lines[] = 'Paso 3 — WSFEv1: FECompUltimoAutorizado (PtoVta=' . $ptoVta . ', CbteTipo=' . $cbteTipo . ')…';
        try {
          $ultimo = $this->wsfeClient->feCompUltimoAutorizado(
            $endpoint,
            $wsaa['token'],
            $wsaa['sign'],
            $cuit,
            $ptoVta,
            $cbteTipo,
          );
        }
        catch (\SoapFault $e) {
          $this->throwSoapFaultFromWsfeClient($e, 'FECompUltimoAutorizado falló.');
        }
        $lastBusinessRequest = $ultimo['last_request'] ?? $lastBusinessRequest;
        $lastBusinessResponse = $ultimo['last_response'] ?? $lastBusinessResponse;
        $feErrs = $this->wsfeClient->parseUltimoAutorizadoBusinessErrors($ultimo['result'] ?? NULL);
        $respBody = (string) ($ultimo['last_response'] ?? '');
        if ($feErrs === [] && (str_contains($respBody, 'LoginFault') || str_contains($respBody, 'notAuthorized') || str_contains($respBody, 'NotAuthorized'))) {
          $feErrs[] = 'La respuesta SOAP del WSFE parece contener un rechazo de autenticación (p. ej. token inválido o computador no autorizado). Revisá el XML en «Última respuesta» abajo.';
        }
        if ($feErrs !== []) {
          throw new \RuntimeException(
            'FECompUltimoAutorizado devolvió errores de negocio o de autenticación: ' . implode(' | ', $feErrs),
          );
        }
        $lines[] = 'FECompUltimoAutorizado OK.';
        $lines[] = '';
        $lines[] = 'Respuesta (resumen):';
        $lines[] = $this->trimDetail(print_r($ultimo['result'], TRUE), 8000);

        $baseSummary = 'Prueba correcta: WSAA, FEDummy y FECompUltimoAutorizado en ambiente de ' . $envLabel . ' (PtoVta ' . $ptoVta . ', CbteTipo ' . $cbteTipo . ').';
        $wantFecaeProbe = $this->truthyExtraParam($extraParams, ['FECAE_prueba', 'fecae_prueba']);
        if ($wantFecaeProbe) {
          if ($environment === 'production') {
            throw new \RuntimeException(
              'FECAE_prueba está deshabilitado en ambiente Producción. Usá homologación para esta prueba o implementá emisión real fuera del formulario «Probar».',
            );
          }
          $lines[] = '';
          $lines[] = 'Paso 4 — WSFEv1: FECAESolicitar (prueba homologación; comprobante real en el entorno de prueba AFIP)…';
          $ultimoNro = $this->wsfeExtractUltimoCbteNro($ultimo['result'] ?? NULL);
          $nextNro = $ultimoNro + 1;
          $cuitReceptor = $this->resolveCuitReceptorParaFecaePrueba($extraParams, $cuitContribuyente, $cuit);
          $feCAEReq = WsfeProbeFeCAEReqBuilder::build(
            $ptoVta,
            $cbteTipo,
            $nextNro,
            $cuitReceptor,
            $extraParams,
          );
          $lines[] = 'Se solicita CAE para comprobante n.º ' . $nextNro . ' (último autorizado en AFIP: ' . $ultimoNro . '). Comprador: DocTipo 80, DocNro = ' . $cuitReceptor . ' (no puede ser el emisor ' . $cuit . ').';
          $lines[] = '';
          $lines[] = 'FeCAEReq enviado (resumen):';
          $lines[] = $this->trimDetail(print_r($feCAEReq, TRUE), 6000);
          try {
            $fecae = $this->wsfeClient->fecaeSolicitar(
              $endpoint,
              $wsaa['token'],
              $wsaa['sign'],
              $cuit,
              $feCAEReq,
            );
          }
          catch (\SoapFault $e) {
            $this->throwSoapFaultFromWsfeClient($e, 'FECAESolicitar falló.');
          }
          $lastBusinessRequest = $fecae['last_request'] ?? $lastBusinessRequest;
          $lastBusinessResponse = $fecae['last_response'] ?? $lastBusinessResponse;
          $fecaeErrs = $this->wsfeClient->parseFECAESolicitarBusinessErrors($fecae['result'] ?? NULL);
          $respFecae = (string) ($fecae['last_response'] ?? '');
          if ($fecaeErrs === [] && (str_contains($respFecae, 'LoginFault') || str_contains($respFecae, 'notAuthorized') || str_contains($respFecae, 'NotAuthorized'))) {
            $fecaeErrs[] = 'La respuesta SOAP del WSFE parece contener un rechazo de autenticación. Revisá el XML en «Última respuesta» abajo.';
          }
          if ($fecaeErrs !== []) {
            throw new \RuntimeException(
              'FECAESolicitar devolvió errores de negocio o de autenticación: ' . implode(' | ', $fecaeErrs),
            );
          }
          $lines[] = '';
          $lines[] = 'FECAESolicitar completado sin Errors/Err en FECAESolicitarResult.';
          $lines[] = '';
          $lines[] = 'Respuesta FECAESolicitar (resumen):';
          $lines[] = $this->trimDetail(print_r($fecae['result'], TRUE), 12000);
          $summary = 'Prueba correcta: WSAA, FEDummy, FECompUltimoAutorizado y FECAESolicitar en homologación (PtoVta ' . $ptoVta . ', CbteTipo ' . $cbteTipo . ', comprobante ' . $nextNro . ').';
        }
        else {
          if ($environment !== 'production') {
            $lines[] = '';
            $lines[] = 'Sugerencia (homologación): agregá FECAE_prueba=1 para probar emisión; el comprador (DocNro) debe ser distinto de la CUIT representada — usá otro CUIT en el formulario o DocNro=… / CuitReceptor=… en parámetros adicionales.';
          }
          $summary = $baseSummary;
        }
      }
      else {
        $lines[] = 'Paso 2 — WS de negocio: llamando método dummy…';

        $dummy = $this->callDummy($endpoint, $wsaa['token'], $wsaa['sign'], $cuit, $extraParams);
        $lines[] = 'dummy OK (' . $dummy['variant'] . ').';
        if (isset($dummy['result'])) {
          $lines[] = '';
          $lines[] = 'Respuesta dummy (resumen):';
          $lines[] = print_r($dummy['result'], TRUE);
        }

        $lastBusinessRequest = $dummy['request'] ?? '';
        $lastBusinessResponse = $dummy['response'] ?? '';

        if ($this->serviceSupportsGetPersonaProbe($wsaaName)) {
          $lines[] = '';
          $lines[] = 'Paso 3 — Consulta de prueba: getPersona / getPersona_v2 (CUIT contribuyente ' . $cuitContribuyente . ')…';
          $consulta = $this->callGetPersona($endpoint, $wsaa['token'], $wsaa['sign'], $cuit, $cuitContribuyente, $extraParams);
          $lines[] = $consulta['method'] . ' OK.';
          $lines[] = '';
          $lines[] = 'Respuesta consulta (resumen, puede truncarse):';
          $lines[] = $this->trimDetail(print_r($consulta['result'], TRUE), 8000);
          $lastBusinessRequest = $consulta['request'] ?? $lastBusinessRequest;
          $lastBusinessResponse = $consulta['response'] ?? $lastBusinessResponse;
          $summary = 'Prueba correcta: WSAA, dummy y ' . $consulta['method'] . ' en ambiente de ' . $envLabel . ' (CUIT consultado: ' . $cuitContribuyente . ').';
        }
        else {
          $lines[] = '';
          $lines[] = 'Nota: este servicio (' . $entity->getWsaaService() . ') no ejecuta getPersona en la prueba; solo dummy. El CUIT del formulario queda disponible por si se amplía la prueba.';
          $summary = 'Prueba correcta: WSAA y dummy en ambiente de ' . $envLabel . '.';
        }
      }

      $detail = implode("\n", $lines);
      $detail .= "\n\n--- Detalle WSAA (última respuesta SOAP, truncado si es muy largo) ---\n";
      $detail .= $this->trimDetail($wsaa['last_response']);
      $detail .= "\n\n--- Última petición/respuesta relevante del WS de negocio ---\n";
      $detail .= $this->trimDetail($lastBusinessRequest);
      $detail .= "\n---\n";
      $detail .= $this->trimDetail($lastBusinessResponse);

      return new ArcaProbeResult(TRUE, $summary, $detail);
    }
    catch (\SoapFault $e) {
      $this->logger->error('ARCA probe SOAP: @m', ['@m' => $e->getMessage()]);
      $detail = implode("\n", $lines);
      $detail .= "\n\n" . $this->formatSoapFaultForDetail($e);
      $summaryMsg = $this->soapFaultSummaryLine($e);
      return new ArcaProbeResult(
        FALSE,
        'Error SOAP al contactar ARCA. Revisá certificado, autorización del servicio y endpoints. ' . $summaryMsg,
        $detail,
      );
    }
    catch (\Throwable $e) {
      $this->logger->error('ARCA probe: @m', ['@m' => $e->getMessage()]);
      $detail = implode("\n", $lines);
      $detail .= "\n\nExcepción: " . $e->getMessage();
      if ($e->getPrevious() instanceof \SoapFault) {
        $detail .= "\n\n(Causa SOAP subyacente)\n" . $this->formatSoapFaultForDetail($e->getPrevious());
      }
      $summary = $e->getMessage();
      if (strlen($summary) > 450) {
        $summary = substr($summary, 0, 450) . '… (el texto completo está en el detalle técnico).';
      }

      return new ArcaProbeResult(FALSE, $summary, $detail);
    }
  }

  /**
   * @return array{variant: string, result: mixed, request?: string, response?: string}
   */
  /**
   * @param array<string, scalar> $extraParams
   */
  private function callDummy(string $endpoint, string $token, string $sign, string $cuit, array $extraParams = []): array {
    $location = rtrim($endpoint, '/');
    $wsdl = $location . '?WSDL';

    $client = new \SoapClient($wsdl, ArcaBusinessSoapOptions::forEndpoint($location));

    $withCreds = array_merge($extraParams, [
      'token' => $token,
      'sign' => $sign,
      'cuitRepresentada' => $cuit,
    ]);

    // Padrón / constancia (personaServiceA*): el WSDL define dummy como secuencia vacía — sin credenciales.
    // Otros WS (p. ej. facturación) a veces documentan dummy con cuerpo; se intenta después.
    $attempts = [
      [
        'label' => 'dummy sin argumentos (SOAP 1.1, document/literal vacío)',
        'call' => static function () use ($client) {
          return $client->__soapCall('dummy', []);
        },
      ],
      [
        'label' => 'dummy con elemento vacío (stdClass)',
        'call' => static function () use ($client) {
          return $client->__soapCall('dummy', [new \stdClass()]);
        },
      ],
      [
        'label' => 'dummy con token, sign, cuitRepresentada (compat. otros manuales)',
        'call' => static function () use ($client, $withCreds) {
          return $client->__soapCall('dummy', [$withCreds]);
        },
      ],
    ];

    $lastFault = NULL;
    foreach ($attempts as $attempt) {
      try {
        $result = $attempt['call']();
        return [
          'variant' => $attempt['label'],
          'result' => $result,
          'request' => $client->__getLastRequest(),
          'response' => $client->__getLastResponse(),
        ];
      }
      catch (\SoapFault $e) {
        $lastFault = $e;
      }
    }
    if ($lastFault !== NULL) {
      $this->throwSoapFaultWithHttpContext($lastFault, $client, 'No se pudo invocar dummy tras varios intentos.');
    }
    throw new \RuntimeException('No se pudo invocar dummy.');
  }

  /**
   * Servicios ARCA de consulta de persona/padrón que exponen getPersona en la prueba.
   */
  private function serviceSupportsGetPersonaProbe(string $wsaaService): bool {
    $known = [
      'ws_sr_constancia_inscripcion',
      'ws_sr_padron_a4',
      'ws_sr_padron_a5',
      'ws_sr_padron_a10',
      'ws_sr_padron_a13',
      'ws_sr_padron_a100',
    ];
    return in_array(strtolower(trim($wsaaService)), $known, TRUE);
  }

  /**
   * WSFEv1 (facturación electrónica RG 4.291): FEDummy + FECompUltimoAutorizado en la prueba.
   */
  private function serviceSupportsWsfeProbe(ArcaServiceInterface $entity): bool {
    if (strtolower($entity->id()) === 'wsfe') {
      return TRUE;
    }

    return strtolower(trim($entity->getWsaaService())) === 'wsfe';
  }

  /**
   * @param array<string, scalar> $extraParams
   */
  private function intExtraParam(array $extraParams, array $keys, int $default): int {
    foreach ($keys as $key) {
      if (!array_key_exists($key, $extraParams)) {
        continue;
      }
      $v = $extraParams[$key];
      if (is_int($v) || is_float($v)) {
        return (int) $v;
      }
      if (is_string($v) && $v !== '' && ctype_digit($v)) {
        return (int) $v;
      }
    }

    return $default;
  }

  /**
   * @param array<string, scalar> $extraParams
   */
  private function truthyExtraParam(array $extraParams, array $keys): bool {
    $want = array_map(strtolower(...), $keys);
    foreach ($extraParams as $ek => $ev) {
      if (!in_array(strtolower((string) $ek), $want, TRUE)) {
        continue;
      }
      if (is_bool($ev)) {
        return $ev;
      }
      if (is_int($ev) || is_float($ev)) {
        return ((float) $ev) != 0.0;
      }
      $v = strtolower(trim((string) $ev));

      return in_array($v, ['1', 'true', 'yes', 'si', 'sí'], TRUE);
    }

    return FALSE;
  }

  private function wsfeExtractUltimoCbteNro(mixed $ultimoResult): int {
    if (!is_object($ultimoResult)) {
      throw new \RuntimeException('No se pudo leer el resultado de FECompUltimoAutorizado (objeto esperado).');
    }
    $inner = $ultimoResult->FECompUltimoAutorizadoResult ?? NULL;
    if (!is_object($inner) || !property_exists($inner, 'CbteNro')) {
      throw new \RuntimeException('FECompUltimoAutorizado no devolvió CbteNro; revisá PtoVta, CbteTipo y la habilitación del punto de venta en AFIP.');
    }

    return (int) $inner->CbteNro;
  }

  /**
   * CUIT receptor (DocTipo 80) para la prueba FECAESolicitar; no puede coincidir con el emisor (error AFIP 10069).
   *
   * @param array<string, scalar> $extraParams
   */
  private function resolveCuitReceptorParaFecaePrueba(
    array $extraParams,
    string $cuitContribuyenteForm,
    string $cuitRepresentada,
  ): string {
    $fromExtra = $this->elevenDigitCuitFromExtra($extraParams, [
      'DocNro', 'docnro', 'DocNroReceptor', 'CuitReceptor', 'cuit_receptor', 'CUITReceptor',
    ]);
    $raw = $fromExtra !== '' ? $fromExtra : $cuitContribuyenteForm;
    $digits = preg_replace('/\D/', '', $raw) ?? '';
    if (strlen($digits) !== 11) {
      throw new \RuntimeException(
        'FECAE_prueba: el CUIT del comprador debe tener 11 dígitos. Usá el campo del formulario o DocNro=… / CuitReceptor=… en parámetros adicionales.',
      );
    }
    if ($digits === $cuitRepresentada) {
      throw new \RuntimeException(
        'El CUIT del comprador (DocNro) no puede ser el mismo que la CUIT representada del emisor; AFIP responde con el error 10069. ' .
        'Agregá por ejemplo DocNro=20XXXXXXXXX (un CUIT de tercero válido) en parámetros adicionales, o cambiá el CUIT del formulario por uno distinto al emisor.',
      );
    }

    return $digits;
  }

  /**
   * @param array<string, scalar> $extraParams
   */
  private function elevenDigitCuitFromExtra(array $extraParams, array $keyNames): string {
    $want = array_map(strtolower(...), $keyNames);
    foreach ($extraParams as $ek => $ev) {
      if (!in_array(strtolower((string) $ek), $want, TRUE)) {
        continue;
      }
      $digits = preg_replace('/\D/', '', (string) $ev) ?? '';
      if (strlen($digits) === 11) {
        return $digits;
      }
    }

    return '';
  }

  /**
   * @param array<string, scalar> $extraParams
   */
  private function callGetPersona(string $endpoint, string $token, string $sign, string $cuitRepresentada, string $cuitContribuyente, array $extraParams = []): array {
    $location = rtrim($endpoint, '/');
    $wsdl = $location . '?WSDL';

    $client = new \SoapClient($wsdl, ArcaBusinessSoapOptions::forEndpoint($location));

    $params = array_merge($extraParams, [
      'token' => $token,
      'sign' => $sign,
      'cuitRepresentada' => $cuitRepresentada,
      'idPersona' => $cuitContribuyente,
    ]);

    $methods = ['getPersona', 'getPersona_v2'];
    $lastFault = NULL;
    foreach ($methods as $method) {
      try {
        $result = $client->__soapCall($method, [$params]);
        return [
          'method' => $method,
          'result' => $result,
          'request' => $client->__getLastRequest(),
          'response' => $client->__getLastResponse(),
        ];
      }
      catch (\SoapFault $e) {
        $lastFault = $e;
      }
    }

    // Último intento: idPersona como entero (algunos WSDL).
    $paramsInt = array_merge($extraParams, [
      'token' => $token,
      'sign' => $sign,
      'cuitRepresentada' => $cuitRepresentada,
      'idPersona' => (int) $cuitContribuyente,
    ]);
    foreach ($methods as $method) {
      try {
        $result = $client->__soapCall($method, [$paramsInt]);
        return [
          'method' => $method . ' (idPersona int)',
          'result' => $result,
          'request' => $client->__getLastRequest(),
          'response' => $client->__getLastResponse(),
        ];
      }
      catch (\SoapFault $e) {
        $lastFault = $e;
      }
    }

    if ($lastFault !== NULL) {
      $this->throwSoapFaultWithHttpContext($lastFault, $client, 'No se pudo invocar getPersona ni getPersona_v2.');
    }
    throw new \RuntimeException('No se pudo invocar getPersona ni getPersona_v2.');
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

  private function trimDetail(string $text, int $max = 12000): string {
    if (strlen($text) <= $max) {
      return $text;
    }
    return substr($text, 0, $max) . "\n… (truncado)";
  }

  /**
   * @throws \RuntimeException
   */
  private function throwSoapFaultFromWsfeClient(\SoapFault $fault, string $contextLabel): never {
    $client = $this->wsfeClient->getLastSoapClient();
    if ($client !== NULL) {
      $this->throwSoapFaultWithHttpContext($fault, $client, $contextLabel);
    }
    throw new \RuntimeException(
      $contextLabel . "\n\n" . $this->formatSoapFaultForDetail($fault),
      0,
      $fault,
    );
  }

  private function soapFaultSummaryLine(\SoapFault $e): string {
    $parts = [];
    $msg = trim($e->getMessage());
    if ($msg !== '') {
      $parts[] = 'Mensaje: ' . $msg;
    }
    $code = isset($e->faultcode) ? trim((string) $e->faultcode) : '';
    if ($code !== '') {
      $parts[] = 'Código: ' . $code;
    }
    $str = isset($e->faultstring) ? trim((string) $e->faultstring) : '';
    if ($str !== '' && $str !== $msg) {
      $parts[] = 'Fault string: ' . $str;
    }
    if ($parts === []) {
      $parts[] = 'Mensaje SOAP vacío (a veces indica desajuste de versión SOAP: estos WS suelen requerir SOAP 1.1).';
    }

    return implode(' ', $parts);
  }

  private function formatSoapFaultForDetail(\SoapFault $e): string {
    $out = ['SOAP fault (detalle):'];
    $out[] = '- getMessage(): ' . ($e->getMessage() !== '' ? $e->getMessage() : '(vacío)');
    $out[] = '- faultcode: ' . (isset($e->faultcode) ? (string) $e->faultcode : '(no definido)');
    $out[] = '- faultstring: ' . (isset($e->faultstring) ? (string) $e->faultstring : '(no definido)');
    if (isset($e->detail)) {
      $detail = $e->detail;
      if (is_object($detail) || is_array($detail)) {
        $out[] = '- detail: ' . print_r($detail, TRUE);
      }
      else {
        $out[] = '- detail: ' . (string) $detail;
      }
    }
    if (property_exists($e, 'faultactor') && $e->faultactor !== NULL && $e->faultactor !== '') {
      $out[] = '- faultactor: ' . (string) $e->faultactor;
    }

    return implode("\n", $out);
  }

  /**
   * Convierte un SoapFault en RuntimeException con cuerpo HTTP para diagnóstico (faults vacíos).
   *
   * @throws \RuntimeException
   */
  private function throwSoapFaultWithHttpContext(\SoapFault $fault, \SoapClient $client, string $contextLabel): never {
    $req = '';
    $res = '';
    try {
      $req = (string) $client->__getLastRequest();
      $res = (string) $client->__getLastResponse();
    }
    catch (\Throwable) {
    }
    $soapBlock = $this->formatSoapFaultForDetail($fault);
    $msg = trim($fault->getMessage());
    $fc = isset($fault->faultcode) ? trim((string) $fault->faultcode) : '';
    $fs = isset($fault->faultstring) ? trim((string) $fault->faultstring) : '';
    $empty = ($msg === '' && $fc === '' && $fs === '');
    $hint = '';
    if ($empty) {
      $hint = "\n\nNota: ARCA devolvió un fault SOAP sin mensaje ni código. En persona/padrón eso es típico si el cliente habla **SOAP 1.2** con un servicio cuyo WSDL declara binding **SOAP 1.1**. "
        . 'Este módulo usa **SOAP 1.1** para el WS de negocio (como el Drupal 7 de referencia). Si seguís viendo fault vacío: `drush cr`, reiniciá PHP-FPM (OPcache) o el contenedor DDEV, y comprobá que el código desplegado sea el actual.';
    }
    $bizHint = $this->guidanceForPadronRepresentacionFault($msg . ' ' . $fs . ' ' . $res);
    throw new \RuntimeException(
      $contextLabel . $hint . $bizHint . "\n\n" . $soapBlock . "\n\n--- Última petición HTTP SOAP ---\n"
      . $this->trimDetail($req, 8000) . "\n\n--- Última respuesta HTTP SOAP ---\n" . $this->trimDetail($res, 8000),
      0,
      $fault,
    );
  }

  /**
   * Texto de ayuda cuando ARCA indica que el TA no autoriza la CUIT representada.
   */
  private function guidanceForPadronRepresentacionFault(string $haystack): string {
    $t = strtolower($haystack);
    if (!str_contains($t, 'no le permite actuar')
      && !str_contains($t, 'en representacion de la cuit')
      && !str_contains($t, 'en representación de la cuit')) {
      return '';
    }

    return "\n\n--- Qué significa (no es un bug del módulo) ---\n"
      . "ARCA valida que el **ticket WSAA** (token/sign) permita actuar en nombre de la **CUIT representada** que envía el sitio en el SOAP (`cuitRepresentada`). "
      . "Ese rechazo aparece cuando ese número **no es** el CUIT asociado a tu **certificado** en ese ambiente, o cuando **no tenés delegación** registrada en ARCA para representar a esa CUIT.\n\n"
      . "**En Drupal:** el **emisor fiscal** elegido en «Probar» (pestaña **Emisores**) debe tener el **CUIT** y **certificado** con los que diste de alta la autorización del servicio en ARCA.\n\n"
      . "**No confundir:** en **Probar servicio**, el **CUIT del contribuyente a consultar** es solo **idPersona** (a quién consultás en padrón). El **CUIT del emisor** es el de la razón social que actúa ante ARCA en esa llamada.\n";
  }

}
