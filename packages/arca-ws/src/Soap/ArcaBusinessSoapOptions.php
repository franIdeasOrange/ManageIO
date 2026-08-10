<?php

declare(strict_types=1);

namespace Drupal\arca_ws\Soap;

/**
 * Opciones comunes para SoapClient contra WS de negocio ARCA (binding SOAP 1.1).
 */
final class ArcaBusinessSoapOptions {

  /**
   * Opciones SSL para conexiones HTTPS a endpoints AFIP/ARCA desde PHP (OpenSSL 3+).
   *
   * Varios hosts legacy (p. ej. servicios1.afip.gov.ar para WSFEv1) negocian TLS con
   * grupos Diffie-Hellman que OpenSSL 3 rechaza con el nivel de seguridad por defecto
   * (“dh key too small”), lo que hace fallar la descarga del WSDL con
   * “failed to load external entity”. SECLEVEL=1 es el mismo criterio que suele usarse
   * con curl/OpenSSL para seguir interoperando hasta que el servidor actualice criptografía.
   *
   * @return array<string, mixed>
   */
  public static function sslStreamOptions(): array {
    return [
      'crypto_method' => STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT,
      'ciphers' => 'DEFAULT@SECLEVEL=1',
      'verify_peer' => TRUE,
      'verify_peer_name' => TRUE,
    ];
  }

  /**
   * @return array<string, mixed>
   */
  public static function forEndpoint(string $location): array {
    $location = rtrim($location, '/');

    return [
      'soap_version' => SOAP_1_1,
      'location' => $location,
      'trace' => TRUE,
      'exceptions' => TRUE,
      'cache_wsdl' => WSDL_CACHE_NONE,
      'stream_context' => stream_context_create([
        'ssl' => self::sslStreamOptions(),
      ]),
    ];
  }

}
