<?php

declare(strict_types=1);

namespace Drupal\arca_ws_comprobante\Plugin\Action;

use Drupal\arca_ws_comprobante\ComprobanteArcaResponseFields;
use Drupal\arca_ws_comprobante\Wsfe\ComprobanteWsfeIssuer;
use Drupal\Core\Action\Attribute\Action;
use Drupal\Core\Action\Plugin\Action\EntityActionBase;
use Drupal\Core\Access\AccessResult;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Duplica un comprobante copiando todos los campos y vaciando la respuesta ARCA/WSFE.
 */
#[Action(
  id: 'arca_ws_comprobante_duplicate_without_arca_response',
  label: new TranslatableMarkup('Duplicar comprobante (sin CAE ni respuesta ARCA)'),
  category: new TranslatableMarkup('Comprobante'),
  type: 'comprobante',
)]
final class DuplicateComprobanteWithoutArcaResponse extends EntityActionBase {

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager,
    protected LoggerInterface $logger,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition, $entity_type_manager);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('entity_type.manager'),
      $container->get('logger.channel.arca_ws_comprobante'),
    );
  }

  public function execute($entity = NULL): void {
    if (!$entity instanceof ContentEntityInterface || $entity->getEntityTypeId() !== 'comprobante') {
      return;
    }

    $duplicate = $entity->createDuplicate();
    ComprobanteArcaResponseFields::clearFromEntity($duplicate);

    $label = trim((string) $duplicate->label());
    if ($label !== '') {
      $duplicate->set('label', $label . ' (copia)');
    }
    else {
      $duplicate->set('label', (string) $this->t('Copia de comprobante @id', ['@id' => (string) $entity->id()]));
    }

    ComprobanteWsfeIssuer::skipOnceForEntity($duplicate);
    try {
      $duplicate->save();
    }
    catch (\Throwable $e) {
      $this->logger->error('Duplicar comprobante falló: @message', [
        '@message' => $e->getMessage(),
      ]);
      \Drupal::messenger()->addError($this->t('No se pudo guardar la copia. Revisá los permisos y los datos del comprobante.'));
      return;
    }

    \Drupal::messenger()->addStatus($this->t('Se guardó una copia en borrador. Ajustá el período u otros datos y volvé a guardar para solicitar CAE.'));
  }

  public function access($object, ?AccountInterface $account = NULL, $return_as_object = FALSE) {
    $account = $account ?? \Drupal::currentUser();
    if (!$object instanceof ContentEntityInterface || $object->getEntityTypeId() !== 'comprobante') {
      $result = AccessResult::forbidden();
      return $return_as_object ? $result : $result->isAllowed();
    }

    $handler = $this->entityTypeManager->getAccessControlHandler('comprobante');
    $update = $object->access('update', $account, TRUE);
    $create = $handler->createAccess($object->bundle(), $account, [], TRUE);
    // createAccess() puede quedar neutral si no hay hooks que concedan; el permiso explícito de alta debe alcanzar.
    if ($create->isNeutral()) {
      $bundle = $object->bundle();
      $mayCreate = $account->hasPermission('administer comprobantes')
        || $account->hasPermission("create {$bundle} comprobante");
      $create = $mayCreate ? AccessResult::allowed()->cachePerPermissions() : AccessResult::forbidden()->cachePerPermissions();
    }

    $result = $update->andIf($create);

    return $return_as_object ? $result : $result->isAllowed();
  }

}
