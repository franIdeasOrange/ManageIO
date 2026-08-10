<?php

declare(strict_types=1);

namespace Drupal\arca_ws;

use Drupal\Core\Config\Entity\ConfigEntityInterface;

/**
 * Configuración de un servicio de negocio ARCA (WSAA + endpoint).
 */
interface ArcaServiceInterface extends ConfigEntityInterface {

  public function getWsaaService(): string;

  public function setWsaaService(string $wsaa_service): self;

  public function getEndpointHomologacion(): string;

  public function setEndpointHomologacion(string $url): self;

  public function getEndpointProduction(): string;

  public function setEndpointProduction(string $url): self;

  public function isEnabled(): bool;

  public function setEnabled(bool $enabled): self;

}
