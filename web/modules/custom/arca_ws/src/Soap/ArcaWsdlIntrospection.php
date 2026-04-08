<?php

declare(strict_types=1);

namespace Drupal\arca_ws\Soap;

/**
 * Lee el WSDL del endpoint y expone firma de métodos SOAP (pista para parámetros).
 */
final class ArcaWsdlIntrospection {

  /**
   * Resumen legible: métodos SOAP y un recorte de tipos XSD.
   *
   * @throws \SoapFault|\RuntimeException
   */
  public static function formatSummary(string $serviceEndpoint, int $timeoutSeconds = 10): string {
    if (!class_exists(\SoapClient::class)) {
      throw new \RuntimeException('La extensión PHP soap no está disponible.');
    }

    $location = rtrim($serviceEndpoint, '/');
    if ($location === '') {
      throw new \RuntimeException('El endpoint está vacío.');
    }
    $wsdl = $location . '?WSDL';

    $prevTimeout = ini_get('default_socket_timeout');
    ini_set('default_socket_timeout', (string) $timeoutSeconds);
    try {
      $client = new \SoapClient($wsdl, [
        'soap_version' => SOAP_1_2,
        'location' => $location,
        'trace' => FALSE,
        'exceptions' => TRUE,
        'cache_wsdl' => WSDL_CACHE_NONE,
        'connection_timeout' => $timeoutSeconds,
        'stream_context' => stream_context_create([
          'http' => ['timeout' => $timeoutSeconds],
          'ssl' => ArcaBusinessSoapOptions::sslStreamOptions(),
        ]),
      ]);

      $functions = $client->__getFunctions();
      $types = $client->__getTypes();

      $out = "Endpoint: " . $location . "\n";
      $out .= "WSDL: " . $wsdl . "\n\n";
      $out .= "=== Métodos (firma según PHP SoapClient) ===\n";
      $out .= implode("\n", $functions);
      $out .= "\n\n";
      $out .= "=== Tipos XSD (recorte: primeros 50; el WSDL puede traer muchos más) ===\n";
      if ($types === []) {
        $out .= "(Sin tipos expuestos por el driver.)\n";
      }
      else {
        $slice = array_slice($types, 0, 50);
        $out .= implode("\n\n---\n\n", $slice);
        $total = count($types);
        if ($total > 50) {
          $out .= "\n\n… Total de fragmentos de tipo: " . $total . " (mostrados 50).\n";
        }
      }

      $out .= "\n\n";
      $out .= 'Nota: la firma indica el nombre del método y la forma del mensaje; los nombres exactos de campos para `__soapCall` dependen del WSDL. ';
      $out .= 'Completá «Parámetros adicionales» con clave=valor según el manual oficial del servicio.';

      return $out;
    }
    finally {
      ini_set('default_socket_timeout', $prevTimeout !== FALSE ? $prevTimeout : '60');
    }
  }

}
