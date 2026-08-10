<?php

declare(strict_types=1);

namespace Drupal\arca_ws\Wsaa;

use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\StreamWrapper\StreamWrapperManagerInterface;
use Drupal\Core\State\StateInterface;
use Psr\Log\LoggerInterface;

/**
 * Obtiene token/sign WSAA (TA) con caché en State y en disco, por emisor.
 */
final class ArcaWsaaTicketResolver {

  public function __construct(
    protected StateInterface $state,
    protected StreamWrapperManagerInterface $streamWrapperManager,
    protected FileSystemInterface $fileSystem,
    protected LoggerInterface $logger,
  ) {}

  /**
   * @param array<string, mixed> &$logLines
   *   Líneas de texto para el detalle de «Probar» u otra UI.
   *
   * @return array{token: string, sign: string, last_request: string, last_response: string, _status_line: string}
   */
  public function resolveLoginTicket(
    string $environment,
    string $wsaaUrl,
    string $wsaaServiceName,
    string $cuitEmisor11,
    string $certRealpath,
    string $keyRealpath,
    ?string $privateKeyPassphrase,
    array &$logLines,
  ): array {
    $service = strtolower(trim($wsaaServiceName));
    $cuit = preg_replace('/\D/', '', $cuitEmisor11) ?? '';
    $cacheKey = 'arca_ws.wsaa_ta.' . hash('sha256', $environment . '|' . $service . '|' . $cuit . '|' . $certRealpath . '|' . $keyRealpath);
    $cached = $this->state->get($cacheKey);
    $slackSeconds = 120;
    $taDir = $this->getTaCacheDirectoryRealpath();
    $arcaPrivateRoot = $this->getPrivateArcaWsRootRealpath();
    $taSearchDirs = $this->uniqueExistingDirs([$taDir, $arcaPrivateRoot]);

    if (is_array($cached) && isset($cached['token'], $cached['sign'], $cached['expires']) && is_numeric($cached['expires'])) {
      if (time() + $slackSeconds < (int) $cached['expires']) {
        $until = date('c', (int) $cached['expires']);
        return [
          'token' => (string) $cached['token'],
          'sign' => (string) $cached['sign'],
          'last_request' => '',
          'last_response' => '(Reutilización de TA en caché del sitio; sin nueva llamada loginCms. Vencimiento según ARCA aprox.: ' . $until . ')',
          '_status_line' => 'WSAA: se reutiliza el ticket de acceso (TA) guardado en el sitio (vigente hasta aprox. ' . $until . ').',
        ];
      }
    }

    $fromDisk = WsaaTaFileCache::tryLoadValid($taSearchDirs, $environment, $service, $certRealpath, $keyRealpath, $cuit, $slackSeconds);
    if ($fromDisk !== NULL) {
      $this->persistWsaaTaState($cacheKey, $fromDisk['token'], $fromDisk['sign'], $fromDisk['expires_at']);
      $until = date('c', $fromDisk['expires_at']);
      $logLines[] = 'WSAA: TA leído desde archivo en disco (' . basename($fromDisk['source_file']) . '), alineado con caché tipo pyafipws/D7; sincronizado con State.';
      return [
        'token' => $fromDisk['token'],
        'sign' => $fromDisk['sign'],
        'last_request' => '',
        'last_response' => '(TA desde archivo ' . $fromDisk['source_file'] . '; vencimiento XML aprox.: ' . $until . ')',
        '_status_line' => 'WSAA: ticket reutilizado desde archivo (vigente hasta aprox. ' . $until . ').',
      ];
    }

    try {
      $fresh = WsaaTicketClient::login(
        $wsaaUrl,
        $wsaaServiceName,
        $certRealpath,
        $keyRealpath,
        $privateKeyPassphrase,
        $this->fileSystem->getTempDirectory(),
      );
    }
    catch (\SoapFault $e) {
      if ($this->isWsaaTaAlreadyValidFault($e)) {
        $resolved = $this->resolveTaWhenAlreadyValidFault(
          $e,
          $taSearchDirs,
          $environment,
          $service,
          $certRealpath,
          $keyRealpath,
          $cuit,
          $cacheKey,
          $cached,
          $logLines,
        );
        if ($resolved !== NULL) {
          return $resolved;
        }
        throw new \RuntimeException(
          'WSAA no puede emitir un TA nuevo porque ARCA indica que este certificado ya tiene uno vigente para este servicio, ' .
          'y este sitio no tiene token/sign guardados (ni en State ni en archivos bajo `private://arca_ws/`). ' .
          'Drupal 7 guardaba `private://arca_ws/ta_homo_<servicio>.xml` (o `ta_prod_…`); este módulo también busca esos nombres y los `TA-*.xml` bajo `private://arca_ws/ta/`. ' .
          'Podés copiar un TA válido ahí o esperar a que venza el TA en ARCA (~12 h) y volver a probar.',
        );
      }
      throw $e;
    }

    $this->persistWsaaTaState($cacheKey, $fresh['token'], $fresh['sign'], $fresh['expires_at']);
    WsaaTaFileCache::save($taDir, $environment, $service, $certRealpath, $keyRealpath, $cuit, $fresh['response_xml']);

    return [
      'token' => $fresh['token'],
      'sign' => $fresh['sign'],
      'last_request' => $fresh['last_request'],
      'last_response' => $fresh['last_response'],
      '_status_line' => 'WSAA: nuevo loginCms correcto; TA guardado en State y en `private://arca_ws/ta/` hasta aprox. ' . date('c', $fresh['expires_at']) . '.',
    ];
  }

  private function isWsaaTaAlreadyValidFault(\SoapFault $e): bool {
    $haystack = strtolower($e->getMessage() . ' ' . ($e->faultstring ?? ''));
    return str_contains($haystack, 'ta valido')
      || str_contains($haystack, 'ta válido')
      || str_contains($haystack, 'ya posee');
  }

  private function persistWsaaTaState(string $cacheKey, string $token, string $sign, int $expiresAt): void {
    $this->state->set($cacheKey, [
      'token' => $token,
      'sign' => $sign,
      'expires' => $expiresAt,
      'saved_at' => time(),
    ]);
  }

  private function getTaCacheDirectoryRealpath(): string {
    $uri = 'private://arca_ws/ta';
    if (!$this->fileSystem->prepareDirectory($uri, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS)) {
      $this->logger->warning('No se pudo preparar el directorio de caché de TA ARCA en @uri.', ['@uri' => $uri]);

      return '';
    }
    $wrapper = $this->streamWrapperManager->getViaUri($uri);
    if ($wrapper === NULL) {
      return '';
    }
    $real = $wrapper->realpath();
    if ($real === FALSE || $real === NULL || $real === '') {
      return '';
    }

    return $real;
  }

  private function getPrivateArcaWsRootRealpath(): string {
    $uri = 'private://arca_ws';
    if (!$this->fileSystem->prepareDirectory($uri, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS)) {
      return '';
    }
    $wrapper = $this->streamWrapperManager->getViaUri($uri);
    if ($wrapper === NULL) {
      return '';
    }
    $real = $wrapper->realpath();
    if ($real === FALSE || $real === NULL || $real === '') {
      return '';
    }

    return $real;
  }

  /**
   * @param list<string> $dirs
   *
   * @return list<string>
   */
  private function uniqueExistingDirs(array $dirs): array {
    $out = [];
    foreach ($dirs as $d) {
      $d = trim((string) $d);
      if ($d === '' || !is_dir($d)) {
        continue;
      }
      if (in_array($d, $out, TRUE)) {
        continue;
      }
      $out[] = $d;
    }

    return $out;
  }

  /**
   * @param mixed $cached
   *
   * @return array{token: string, sign: string, last_request: string, last_response: string, _status_line: string}|null
   */
  private function resolveTaWhenAlreadyValidFault(
    \SoapFault $e,
    array $taSearchDirs,
    string $environment,
    string $service,
    string $certReal,
    string $keyReal,
    string $cuitEmisor11,
    string $cacheKey,
    mixed $cached,
    array &$logLines,
  ): ?array {
    $fromDisk = WsaaTaFileCache::tryLoadValid($taSearchDirs, $environment, $service, $certReal, $keyReal, $cuitEmisor11, 120);
    if ($fromDisk !== NULL) {
      $this->persistWsaaTaState($cacheKey, $fromDisk['token'], $fromDisk['sign'], $fromDisk['expires_at']);
      $until = date('c', $fromDisk['expires_at']);
      $logLines[] = 'Nota: WSAA respondió «ya posee TA válido»; se recuperó el TA desde archivo en disco (' . basename($fromDisk['source_file']) . ').';

      return [
        'token' => $fromDisk['token'],
        'sign' => $fromDisk['sign'],
        'last_request' => '',
        'last_response' => 'Fault WSAA: ' . $e->getMessage() . ' | TA tomado de archivo; vencimiento XML aprox.: ' . $until,
        '_status_line' => 'WSAA: TA reutilizado desde archivo (ARCA rechazó loginCms repetido).',
      ];
    }

    $fromDiskLax = WsaaTaFileCache::tryLoadIgnoringExpiry($taSearchDirs, $environment, $service, $certReal, $keyReal, $cuitEmisor11);
    if ($fromDiskLax !== NULL) {
      $this->persistWsaaTaState($cacheKey, $fromDiskLax['token'], $fromDiskLax['sign'], $fromDiskLax['expires_at']);
      $until = date('c', $fromDiskLax['expires_at']);
      $logLines[] = 'Nota: WSAA respondió «ya posee TA válido»; se usó un TA en disco aunque la fecha del XML parezca vencida (reloj/zona o criterio local distinto al de ARCA).';

      return [
        'token' => $fromDiskLax['token'],
        'sign' => $fromDiskLax['sign'],
        'last_request' => '',
        'last_response' => 'Fault WSAA: ' . $e->getMessage() . ' | TA tomado de archivo (sin exigir fecha de expiración del XML). Vencimiento en XML: ' . $until,
        '_status_line' => 'WSAA: TA desde archivo (reutilización forzada tras fault de TA ya válido).',
      ];
    }

    if (is_array($cached) && isset($cached['token'], $cached['sign'])) {
      $logLines[] = 'Nota: WSAA indicó que ya existe un TA válido para este certificado y servicio; se usa el último TA guardado en este sitio (State), aunque la fecha local de vencimiento haya pasado.';
      $until = isset($cached['expires']) && is_numeric($cached['expires'])
        ? date('c', (int) $cached['expires'])
        : 'desconocido';

      return [
        'token' => (string) $cached['token'],
        'sign' => (string) $cached['sign'],
        'last_request' => '',
        'last_response' => 'Fault WSAA (TA ya válido en ARCA): ' . $e->getMessage() . ' | Caché State hasta aprox.: ' . $until,
        '_status_line' => 'WSAA: TA reutilizado desde State tras respuesta «ya posee TA válido».',
      ];
    }

    return NULL;
  }

}
