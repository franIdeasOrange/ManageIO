<?php

declare(strict_types=1);

namespace Drupal\arca_ws\Wsfe;

/**
 * Cliente técnico WSFEv1 (facturación electrónica RG 4.291).
 *
 * Recibe credenciales WSAA ya obtenidas; no gestiona el TA.
 */
interface WsfeClientInterface {

  /**
   * @return array{result: mixed, last_request: string, last_response: string}
   *
   * @throws \SoapFault
   */
  public function fedummy(string $serviceEndpointUrl): array;

  /**
   * @param string $cuitRepresentada
   *   CUIT sin guiones (11 dígitos).
   *
   * @return array{result: mixed, last_request: string, last_response: string}
   *
   * @throws \SoapFault
   */
  public function feCompUltimoAutorizado(
    string $serviceEndpointUrl,
    string $token,
    string $sign,
    string $cuitRepresentada,
    int $ptoVta,
    int $cbteTipo,
  ): array;

  /**
   * Solicita CAE(s) vía `FECAESolicitar` (cuerpo `FeCAEReq` según WSDL/COMPG).
   *
   * @param array<string, mixed> $feCAEReq
   *   Solo el nodo `FeCAEReq` (p. ej. `FeCabReq`, `FeDetReq`); `Auth` lo arma el cliente.
   *
   * @return array{result: mixed, last_request: string, last_response: string}
   *
   * @throws \SoapFault
   */
  public function fecaeSolicitar(
    string $serviceEndpointUrl,
    string $token,
    string $sign,
    string $cuitRepresentada,
    array $feCAEReq,
  ): array;

  public function getLastSoapClient(): ?\SoapClient;

  /**
   * Errores de negocio en FECompUltimoAutorizadoResult (Errors/Err).
   *
   * @return list<string>
   */
  public function parseUltimoAutorizadoBusinessErrors(mixed $soapWrapper): array;

  /**
   * Errores de negocio en FECAESolicitarResult (Errors/Err).
   *
   * @return list<string>
   */
  public function parseFECAESolicitarBusinessErrors(mixed $soapWrapper): array;

}
