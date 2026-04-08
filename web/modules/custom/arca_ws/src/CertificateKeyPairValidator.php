<?php

declare(strict_types=1);

namespace Drupal\arca_ws;

/**
 * Verifica localmente (OpenSSL) que un PEM de certificado corresponda a la clave privada.
 *
 * ARCA/AFIP no ofrece un endpoint HTTP dedicado solo para esta comprobación; la misma
 * validación ocurre al firmar el TRA para WSAA. Esta clase falla antes con un mensaje claro.
 */
final class CertificateKeyPairValidator {

  /**
   * Comprueba que certificado y clave sean pareja criptográfica.
   *
   * @param string|null $passphrase
   *   NULL o cadena vacía si la clave no tiene passphrase.
   *
   * @throws \RuntimeException
   *   Si el PEM no es válido, la clave no abre, o no corresponden al certificado.
   */
  public static function assertPemKeyPair(
    string $certificateRealpath,
    string $privateKeyRealpath,
    ?string $passphrase,
  ): void {
    if (!extension_loaded('openssl')) {
      throw new \RuntimeException('La extensión OpenSSL de PHP no está disponible.');
    }

    $certPem = @file_get_contents($certificateRealpath);
    if ($certPem === FALSE || $certPem === '') {
      throw new \RuntimeException('No se pudo leer el archivo de certificado.');
    }
    $keyPem = @file_get_contents($privateKeyRealpath);
    if ($keyPem === FALSE || $keyPem === '') {
      throw new \RuntimeException('No se pudo leer el archivo de clave privada.');
    }

    $cert = openssl_x509_read($certPem);
    if ($cert === FALSE) {
      self::fail('El certificado no es un PEM X.509 válido (o está corrupto).');
    }

    $key = ($passphrase !== NULL && $passphrase !== '')
      ? openssl_pkey_get_private($keyPem, $passphrase)
      : openssl_pkey_get_private($keyPem);

    if ($key === FALSE) {
      self::fail('La clave privada no es válida, o la passphrase no coincide (si la clave está cifrada).');
    }

    $ok = openssl_x509_check_private_key($cert, $key);
    if ($ok !== TRUE) {
      throw new \RuntimeException(
        'El certificado (.pem) y la clave privada (.key) no forman pareja: no coinciden criptográficamente. ' .
        'Subí el PEM y la clave obtenidos en el mismo trámite (mismo CSR) en ARCA/AFIP, y que correspondan al mismo ambiente (homologación vs producción).'
      );
    }
  }

  private static function fail(string $message): never {
    $tail = [];
    while ($m = openssl_error_string()) {
      $tail[] = $m;
    }
    if ($tail !== []) {
      $message .= ' OpenSSL: ' . implode('; ', $tail);
    }
    throw new \RuntimeException($message);
  }

}
