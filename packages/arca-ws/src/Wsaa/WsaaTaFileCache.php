<?php

declare(strict_types=1);

namespace Drupal\arca_ws\Wsaa;

/**
 * Persistencia del TA en disco: nombres pyafipws, Drupal 11 y legado Drupal 7.
 *
 * El hash del archivo principal incluye el **CUIT emisor** para no colisionar cuando
 * el mismo certificado representa varios CUIT en AFIP.
 */
final class WsaaTaFileCache {

  /**
   * Archivo preferido (ambiente + servicio + cert + clave + CUIT emisor).
   */
  public static function primaryFilename(
    string $environment,
    string $service,
    string $certRealpath,
    string $keyRealpath,
    string $cuitEmisor11,
  ): string {
    $service = strtolower(trim($service));
    $cuit = preg_replace('/\D/', '', $cuitEmisor11) ?? '';
    $hash = hash('md5', $environment . '|' . $service . '|' . $certRealpath . '|' . $keyRealpath . '|' . $cuit);

    return 'TA-' . $hash . '.xml';
  }

  /**
   * Compatibilidad: hash previo a multi-emisor (sin CUIT en el nombre).
   */
  public static function legacyPrimaryFilenameWithoutCuit(
    string $environment,
    string $service,
    string $certRealpath,
    string $keyRealpath,
  ): string {
    $service = strtolower(trim($service));
    $hash = hash('md5', $environment . '|' . $service . '|' . $certRealpath . '|' . $keyRealpath);

    return 'TA-' . $hash . '.xml';
  }

  /**
   * Mismo criterio que pyafipws / muchos clientes viejos (sin ambiente en el hash).
   */
  public static function pyafipwsLegacyFilename(string $service, string $certRealpath, string $keyRealpath): string {
    $service = strtolower(trim($service));
    $hash = hash('md5', $service . $certRealpath . $keyRealpath);

    return 'TA-' . $hash . '.xml';
  }

  /**
   * Igual que Drupal 7 `arca_ws_get_ta_cache_uri`: ta_homo_servicio.xml / ta_prod_servicio.xml.
   */
  public static function drupal7LegacyFilename(string $environment, string $service): string {
    $service_safe = preg_replace('/[^a-z0-9_]+/i', '_', strtolower(trim($service)));
    $service_safe = trim($service_safe, '_');
    if ($service_safe === '') {
      $service_safe = 'default';
    }
    $env = ($environment === 'production') ? 'prod' : 'homo';

    return 'ta_' . $env . '_' . $service_safe . '.xml';
  }

  /**
   * @param list<string> $directoryRealpaths
   *
   * @return array{token: string, sign: string, expires_at: int, source_file: string}|null
   */
  public static function tryLoadValid(
    array $directoryRealpaths,
    string $environment,
    string $service,
    string $certRealpath,
    string $keyRealpath,
    string $cuitEmisor11,
    int $slackSeconds = 120,
  ): ?array {
    foreach (self::normalizeDirs($directoryRealpaths) as $dir) {
      foreach (self::candidatePathsForDirectory($dir, $environment, $service, $certRealpath, $keyRealpath, $cuitEmisor11) as $path) {
        $loaded = self::loadParsedFile($path, $slackSeconds, requireNotExpired: TRUE);
        if ($loaded !== NULL) {
          return $loaded;
        }
      }
    }

    return NULL;
  }

  /**
   * @param list<string> $directoryRealpaths
   *
   * @return array{token: string, sign: string, expires_at: int, source_file: string}|null
   */
  public static function tryLoadIgnoringExpiry(
    array $directoryRealpaths,
    string $environment,
    string $service,
    string $certRealpath,
    string $keyRealpath,
    string $cuitEmisor11,
  ): ?array {
    foreach (self::normalizeDirs($directoryRealpaths) as $dir) {
      foreach (self::candidatePathsForDirectory($dir, $environment, $service, $certRealpath, $keyRealpath, $cuitEmisor11) as $path) {
        $loaded = self::loadParsedFile($path, slackSeconds: 0, requireNotExpired: FALSE);
        if ($loaded !== NULL) {
          return $loaded;
        }
      }
    }

    return NULL;
  }

  public static function save(
    string $directoryRealpath,
    string $environment,
    string $service,
    string $certRealpath,
    string $keyRealpath,
    string $cuitEmisor11,
    string $loginTicketResponseXml,
  ): void {
    if ($directoryRealpath === '' || !is_dir($directoryRealpath)) {
      return;
    }
    $primary = $directoryRealpath . '/' . self::primaryFilename($environment, $service, $certRealpath, $keyRealpath, $cuitEmisor11);
    file_put_contents($primary, $loginTicketResponseXml);
    @chmod($primary, 0600);
  }

  /**
   * @param list<string> $directoryRealpaths
   *
   * @return list<string>
   */
  private static function normalizeDirs(array $directoryRealpaths): array {
    $seen = [];
    foreach ($directoryRealpaths as $d) {
      $d = trim((string) $d);
      if ($d === '' || !is_dir($d)) {
        continue;
      }
      if (isset($seen[$d])) {
        continue;
      }
      $seen[$d] = TRUE;
    }

    return array_keys($seen);
  }

  /**
   * @return list<string>
   */
  private static function candidatePathsForDirectory(
    string $directoryRealpath,
    string $environment,
    string $service,
    string $certRealpath,
    string $keyRealpath,
    string $cuitEmisor11,
  ): array {
    $names = [
      self::primaryFilename($environment, $service, $certRealpath, $keyRealpath, $cuitEmisor11),
      self::legacyPrimaryFilenameWithoutCuit($environment, $service, $certRealpath, $keyRealpath),
      self::pyafipwsLegacyFilename($service, $certRealpath, $keyRealpath),
      self::drupal7LegacyFilename($environment, $service),
    ];
    $out = [];
    foreach (array_unique($names) as $name) {
      $out[] = $directoryRealpath . '/' . $name;
    }

    return $out;
  }

  /**
   * @return array{token: string, sign: string, expires_at: int, source_file: string}|null
   */
  private static function loadParsedFile(string $path, int $slackSeconds, bool $requireNotExpired): ?array {
    if (!is_readable($path) || (int) @filesize($path) === 0) {
      return NULL;
    }
    $xml = (string) file_get_contents($path);
    try {
      $parsed = WsaaTicketClient::parseLoginTicketXml($xml);
    }
    catch (\Throwable) {
      return NULL;
    }
    if ($requireNotExpired && time() + $slackSeconds >= $parsed['expires_at']) {
      return NULL;
    }

    return [
      'token' => $parsed['token'],
      'sign' => $parsed['sign'],
      'expires_at' => $parsed['expires_at'],
      'source_file' => $path,
    ];
  }

}
