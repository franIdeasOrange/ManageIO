<?php

declare(strict_types=1);

namespace Drupal\arca_ws\Wsfe;

use Drupal\arca_ws\Soap\ArcaBusinessSoapOptions;

/**
 * Implementación SOAP de WSFEv1 (operaciones usadas en pruebas + emisión CAE).
 */
final class WsfeClient implements WsfeClientInterface {

  private ?\SoapClient $lastClient = NULL;

  /**
   * {@inheritdoc}
   */
  public function fedummy(string $serviceEndpointUrl): array {
    $client = $this->bindSoapClient($serviceEndpointUrl);
    $result = $client->__soapCall('FEDummy', []);

    return [
      'result' => $result,
      'last_request' => (string) $client->__getLastRequest(),
      'last_response' => (string) $client->__getLastResponse(),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function feCompUltimoAutorizado(
    string $serviceEndpointUrl,
    string $token,
    string $sign,
    string $cuitRepresentada,
    int $ptoVta,
    int $cbteTipo,
  ): array {
    $client = $this->bindSoapClient($serviceEndpointUrl);
    $params = [
      'Auth' => $this->authParams($token, $sign, $cuitRepresentada),
      'PtoVta' => $ptoVta,
      'CbteTipo' => $cbteTipo,
    ];
    $result = $client->__soapCall('FECompUltimoAutorizado', [$params]);

    return [
      'result' => $result,
      'last_request' => (string) $client->__getLastRequest(),
      'last_response' => (string) $client->__getLastResponse(),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function fecaeSolicitar(
    string $serviceEndpointUrl,
    string $token,
    string $sign,
    string $cuitRepresentada,
    array $feCAEReq,
  ): array {
    $client = $this->bindSoapClient($serviceEndpointUrl);
    $params = [
      'Auth' => $this->authParams($token, $sign, $cuitRepresentada),
      'FeCAEReq' => $feCAEReq,
    ];
    $result = $client->__soapCall('FECAESolicitar', [$params]);

    return [
      'result' => $result,
      'last_request' => (string) $client->__getLastRequest(),
      'last_response' => (string) $client->__getLastResponse(),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getLastSoapClient(): ?\SoapClient {
    return $this->lastClient;
  }

  /**
   * {@inheritdoc}
   */
  public function parseUltimoAutorizadoBusinessErrors(mixed $soapWrapper): array {
    if (!is_object($soapWrapper)) {
      return [];
    }
    $inner = $soapWrapper->FECompUltimoAutorizadoResult ?? NULL;

    return $this->parseErrorsFromInnerResult(is_object($inner) ? $inner : NULL);
  }

  /**
   * {@inheritdoc}
   */
  public function parseFECAESolicitarBusinessErrors(mixed $soapWrapper): array {
    if (!is_object($soapWrapper)) {
      return [];
    }
    $inner = $soapWrapper->FECAESolicitarResult ?? NULL;

    return $this->parseErrorsFromInnerResult(is_object($inner) ? $inner : NULL);
  }

  private function bindSoapClient(string $serviceEndpointUrl): \SoapClient {
    $location = rtrim($serviceEndpointUrl, '/');
    $wsdl = $location . '?WSDL';
    $this->lastClient = new \SoapClient($wsdl, ArcaBusinessSoapOptions::forEndpoint($location));

    return $this->lastClient;
  }

  /**
   * @return array{Token: string, Sign: string, Cuit: int}
   */
  private function authParams(string $token, string $sign, string $cuitRepresentada): array {
    return [
      'Token' => $token,
      'Sign' => $sign,
      'Cuit' => (int) preg_replace('/\D/', '', $cuitRepresentada),
    ];
  }

  /**
   * @return list<string>
   */
  private function parseErrorsFromInnerResult(?object $inner): array {
    if ($inner === NULL) {
      return [];
    }
    $errors = $inner->Errors ?? NULL;
    if (!is_object($errors)) {
      return [];
    }
    $errs = $errors->Err ?? NULL;
    if ($errs === NULL) {
      return [];
    }
    if (!is_array($errs)) {
      $errs = [$errs];
    }
    $out = [];
    foreach ($errs as $err) {
      if (!is_object($err)) {
        continue;
      }
      $code = isset($err->Code) ? (string) $err->Code : '';
      $msg = isset($err->Msg) ? (string) $err->Msg : '';
      $line = trim($code !== '' ? $code . ': ' . $msg : $msg);
      if ($line !== '') {
        $out[] = $line;
      }
    }

    return $out;
  }

}
