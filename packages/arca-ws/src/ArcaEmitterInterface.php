<?php

declare(strict_types=1);

namespace Drupal\arca_ws;

/**
 * Perfil de emisor fiscal (CUIT + certificados) para WSAA / WS de negocio.
 */
interface ArcaEmitterInterface {

  public function getCuitEmisor(): string;

  public function getCertificatePathHomologacion(): string;

  public function getPrivateKeyPathHomologacion(): string;

  public function getCertificatePathProduction(): string;

  public function getPrivateKeyPathProduction(): string;

  public function getNotes(): string;

  /**
   * Domicilio fiscal / comercial del emisor (impreso en PDF del comprobante).
   */
  public function getDomicilioFiscal(): string;

  /**
   * Número de ingresos brutos o texto equivalente para el PDF.
   */
  public function getIngresosBrutos(): string;

  /**
   * Condición frente al IVA del emisor (leyenda en PDF).
   */
  public function getCondicionIva(): string;

  public function isEnabled(): bool;

}
