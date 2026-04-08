<?php

declare(strict_types=1);

namespace Drupal\arca_ws\Wsaa;

use Drupal\arca_ws\Soap\ArcaBusinessSoapOptions;

/**
 * Obtiene token y sign desde WSAA (loginCms) firmando un TRA con el certificado.
 *
 * Paridad con Drupal 7 (`sigecon-sya-econtable/.../arca_ws/includes/arca_ws.wsaa.inc`):
 * el cliente SOAP de **WSAA** usa **SOAP 1.2**. El WS de negocio (padrón, etc.) en D7 usa
 * SOAP 1.1 — ver `arca_ws.padron_n4.inc`.
 */
final class WsaaTicketClient {

  /**
   * Solicita credenciales de acceso al WS de negocio indicado.
   *
   * @return array{token: string, sign: string, expires_at: int, response_xml: string, last_request: string, last_response: string}
   *
   * @throws \RuntimeException
   * @throws \SoapFault
   */
  public static function login(
    string $wsaaServiceUrl,
    string $wsaaServiceName,
    string $certificateRealpath,
    string $privateKeyRealpath,
    ?string $privateKeyPassphrase,
    string $temporaryDirectory,
  ): array {
    if (!class_exists(\SoapClient::class)) {
      throw new \RuntimeException('La extensión PHP soap es obligatoria para WSAA.');
    }

    $tra = self::buildTraXml($wsaaServiceName);
    $uniq = uniqid('arca_ws_', TRUE);
    $traFile = $temporaryDirectory . \DIRECTORY_SEPARATOR . $uniq . '_tra.xml';
    $cmsFile = $traFile . '.cms';
    try {
      file_put_contents($traFile, $tra);
      // Sin passphrase: debe ser string file://… Un array de un solo elemento provoca
      // «Key array must be of the form array(0 => key, 1 => phrase)» en OpenSSL.
      $keySpec = ($privateKeyPassphrase !== NULL && $privateKeyPassphrase !== '')
        ? ['file://' . $privateKeyRealpath, $privateKeyPassphrase]
        : 'file://' . $privateKeyRealpath;
      if (!@openssl_pkcs7_sign($traFile, $cmsFile, 'file://' . $certificateRealpath, $keySpec, [], \PKCS7_BINARY)) {
        $errs = [];
        while ($m = openssl_error_string()) {
          $errs[] = $m;
        }
        throw new \RuntimeException('No se pudo firmar el TRA (openssl): ' . implode('; ', $errs));
      }
      $smime = (string) file_get_contents($cmsFile);
      $cmsBase64 = self::extractPkcs7Base64FromSmime($smime);

      $wsdl = self::wsdlUrl($wsaaServiceUrl);
      $location = self::serviceLocationUrl($wsaaServiceUrl);

      $lastRequest = '';
      $lastResponse = '';
      $client = new \SoapClient($wsdl, [
        'soap_version' => SOAP_1_2,
        'location' => $location,
        'trace' => TRUE,
        'exceptions' => TRUE,
        'cache_wsdl' => WSDL_CACHE_NONE,
        'stream_context' => stream_context_create([
          'ssl' => ArcaBusinessSoapOptions::sslStreamOptions(),
        ]),
      ]);

      $response = $client->loginCms(['in0' => $cmsBase64]);
      $lastRequest = (string) $client->__getLastRequest();
      $lastResponse = (string) $client->__getLastResponse();

      $xml = '';
      if (is_object($response) && isset($response->loginCmsReturn)) {
        $xml = (string) $response->loginCmsReturn;
      }
      elseif (is_string($response)) {
        $xml = $response;
      }

      $parsed = self::parseCredentialsXml($xml);
      return [
        'token' => $parsed['token'],
        'sign' => $parsed['sign'],
        'expires_at' => $parsed['expires_at'],
        'response_xml' => $xml,
        'last_request' => $lastRequest,
        'last_response' => $lastResponse,
      ];
    }
    finally {
      @unlink($traFile);
      @unlink($cmsFile);
    }
  }

  private static function buildTraXml(string $serviceName): string {
    $tz = new \DateTimeZone('America/Argentina/Buenos_Aires');
    $uniqueId = (string) random_int(1, 2147483640);
    $generation = new \DateTime('-10 minutes', $tz);
    $expiration = new \DateTime('+10 minutes', $tz);
    $gen = $generation->format('c');
    $exp = $expiration->format('c');

    return '<?xml version="1.0" encoding="UTF-8"?>'
      . '<loginTicketRequest version="1.0">'
      . '<header>'
      . '<uniqueId>' . htmlspecialchars($uniqueId, ENT_XML1 | ENT_COMPAT, 'UTF-8') . '</uniqueId>'
      . '<generationTime>' . htmlspecialchars($gen, ENT_XML1 | ENT_COMPAT, 'UTF-8') . '</generationTime>'
      . '<expirationTime>' . htmlspecialchars($exp, ENT_XML1 | ENT_COMPAT, 'UTF-8') . '</expirationTime>'
      . '</header>'
      . '<service>' . htmlspecialchars($serviceName, ENT_XML1 | ENT_COMPAT, 'UTF-8') . '</service>'
      . '</loginTicketRequest>';
  }

  private static function wsdlUrl(string $configuredUrl): string {
    return self::serviceLocationUrl($configuredUrl) . '?wsdl';
  }

  private static function serviceLocationUrl(string $configuredUrl): string {
    $trimmed = trim($configuredUrl);
    return preg_replace('#\?.*$#', '', $trimmed) ?? $trimmed;
  }

  private static function extractPkcs7Base64FromSmime(string $smime): string {
    if (preg_match('/Content-Transfer-Encoding:\s*base64\r?\n\r?\n([\s\S]+?)(\r?\n\r?\n|\r?\n--|\z)/i', $smime, $m)) {
      return preg_replace('/\s+/', '', $m[1]) ?? '';
    }
    if (preg_match('/-----BEGIN PKCS7-----([\s\S]+?)-----END PKCS7-----/', $smime, $m)) {
      return preg_replace('/\s+/', '', $m[1]) ?? '';
    }
    throw new \RuntimeException('No se pudo extraer el CMS en Base64 a partir de la salida de openssl_pkcs7_sign.');
  }

  /**
   * @return array{token: string, sign: string, expires_at: int}
   */
  /**
   * Parsea el XML de loginTicketResponse (o TA guardado en archivo) y devuelve credenciales.
   *
   * @return array{token: string, sign: string, expires_at: int}
   */
  public static function parseLoginTicketXml(string $xml): array {
    return self::parseCredentialsXml($xml);
  }

  private static function parseCredentialsXml(string $xml): array {
    $dom = new \DOMDocument();
    if ($xml === '' || !@$dom->loadXML($xml)) {
      throw new \RuntimeException('Respuesta WSAA inválida o vacía: ' . substr($xml, 0, 800));
    }
    $token = '';
    $sign = '';
    foreach ($dom->getElementsByTagName('token') as $node) {
      $token = trim($node->textContent);
      break;
    }
    foreach ($dom->getElementsByTagName('sign') as $node) {
      $sign = trim($node->textContent);
      break;
    }
    if ($token === '' || $sign === '') {
      throw new \RuntimeException('La respuesta WSAA no contiene token/sign. Contenido: ' . substr($xml, 0, 1200));
    }

    $expiresAt = time() + 11 * 3600;
    foreach ($dom->getElementsByTagName('header') as $header) {
      foreach ($header->getElementsByTagName('expirationTime') as $node) {
        $expText = trim($node->textContent);
        if ($expText !== '') {
          try {
            $expiresAt = (new \DateTimeImmutable($expText))->getTimestamp();
          }
          catch (\Exception) {
            // Conservar reserva de 11 h.
          }
        }
        break 2;
      }
    }

    return ['token' => $token, 'sign' => $sign, 'expires_at' => $expiresAt];
  }

}
