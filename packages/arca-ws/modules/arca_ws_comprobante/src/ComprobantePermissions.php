<?php

declare(strict_types=1);

namespace Drupal\arca_ws_comprobante;

use Drupal\arca_ws_comprobante\Entity\ComprobanteType;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Entity\BundlePermissionHandlerTrait;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Dynamic permissions per comprobante type (bundle).
 */
class ComprobantePermissions implements ContainerInjectionInterface {

  use BundlePermissionHandlerTrait;
  use StringTranslationTrait;

  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager'),
    );
  }

  /**
   * Builds permissions for each comprobante type.
   */
  public function comprobanteTypePermissions(): array {
    return $this->generatePermissions(
      $this->entityTypeManager->getStorage('comprobante_type')->loadMultiple(),
      [$this, 'buildPermissions']
    );
  }

  /**
   * Permissions for one type.
   */
  protected function buildPermissions(ComprobanteType $type): array {
    $id = $type->id();
    $params = ['%type_name' => $type->label()];
    return [
      "create $id comprobante" => [
        'title' => $this->t('%type_name: Create comprobantes', $params),
      ],
      "view $id comprobante" => [
        'title' => $this->t('%type_name: View published comprobantes', $params),
      ],
      "view own unpublished $id comprobante" => [
        'title' => $this->t('%type_name: View own unpublished comprobantes', $params),
      ],
      "edit own $id comprobante" => [
        'title' => $this->t('%type_name: Edit own comprobantes', $params),
      ],
      "edit any $id comprobante" => [
        'title' => $this->t('%type_name: Edit any comprobantes', $params),
      ],
      "delete own $id comprobante" => [
        'title' => $this->t('%type_name: Delete own comprobantes', $params),
      ],
      "delete any $id comprobante" => [
        'title' => $this->t('%type_name: Delete any comprobantes', $params),
      ],
    ];
  }

}
