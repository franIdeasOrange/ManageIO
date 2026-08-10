<?php

declare(strict_types=1);

namespace Drupal\arca_ws_comprobante;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Entity\EntityAccessControlHandler;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Session\AccountInterface;

/**
 * Access rules for comprobante entities (per-bundle permissions).
 */
class ComprobanteAccessControlHandler extends EntityAccessControlHandler {

  /**
   * {@inheritdoc}
   */
  protected function checkAccess(EntityInterface $entity, $operation, AccountInterface $account) {
    if ($account->hasPermission('administer comprobantes')) {
      return AccessResult::allowed()->cachePerPermissions()->addCacheableDependency($entity);
    }

    $bundle = $entity->bundle();
    return match ($operation) {
      'view' => $this->viewAccess($entity, $account, $bundle),
      'update' => $this->updateAccess($entity, $account, $bundle),
      'delete' => $this->deleteAccess($entity, $account, $bundle),
      default => parent::checkAccess($entity, $operation, $account),
    };
  }

  /**
   * {@inheritdoc}
   */
  protected function checkCreateAccess(AccountInterface $account, array $context, $entity_bundle = NULL) {
    if ($account->hasPermission('administer comprobantes')) {
      return AccessResult::allowed()->cachePerPermissions();
    }
    if ($entity_bundle && $account->hasPermission("create $entity_bundle comprobante")) {
      return AccessResult::allowed()->cachePerPermissions();
    }
    return AccessResult::neutral()->cachePerPermissions();
  }

  /**
   * View access for a comprobante.
   */
  protected function viewAccess(EntityInterface $entity, AccountInterface $account, string $bundle): AccessResult {
    /** @var \Drupal\arca_ws_comprobante\ComprobanteInterface $entity */
    if ($entity->isPublished()) {
      return AccessResult::allowedIfHasPermission($account, "view $bundle comprobante")
        ->cachePerPermissions()
        ->addCacheableDependency($entity);
    }
    if ($account->hasPermission("view own unpublished $bundle comprobante")
      && (int) $entity->getOwnerId() === (int) $account->id()) {
      return AccessResult::allowed()->cachePerPermissions()->cachePerUser()->addCacheableDependency($entity);
    }
    if ($account->hasPermission("edit any $bundle comprobante")) {
      return AccessResult::allowed()->cachePerPermissions()->addCacheableDependency($entity);
    }
    if ($account->hasPermission("edit own $bundle comprobante")
      && (int) $entity->getOwnerId() === (int) $account->id()) {
      return AccessResult::allowed()->cachePerPermissions()->cachePerUser()->addCacheableDependency($entity);
    }
    return AccessResult::forbidden()->cachePerPermissions()->addCacheableDependency($entity);
  }

  /**
   * Update access.
   */
  protected function updateAccess(EntityInterface $entity, AccountInterface $account, string $bundle): AccessResult {
    if ($account->hasPermission("edit any $bundle comprobante")) {
      return AccessResult::allowed()->cachePerPermissions()->addCacheableDependency($entity);
    }
    if ($account->hasPermission("edit own $bundle comprobante")
      && (int) $entity->getOwnerId() === (int) $account->id()) {
      return AccessResult::allowed()->cachePerPermissions()->cachePerUser()->addCacheableDependency($entity);
    }
    return AccessResult::forbidden()->cachePerPermissions()->addCacheableDependency($entity);
  }

  /**
   * Delete access.
   */
  protected function deleteAccess(EntityInterface $entity, AccountInterface $account, string $bundle): AccessResult {
    if ($account->hasPermission("delete any $bundle comprobante")) {
      return AccessResult::allowed()->cachePerPermissions()->addCacheableDependency($entity);
    }
    if ($account->hasPermission("delete own $bundle comprobante")
      && (int) $entity->getOwnerId() === (int) $account->id()) {
      return AccessResult::allowed()->cachePerPermissions()->cachePerUser()->addCacheableDependency($entity);
    }
    return AccessResult::forbidden()->cachePerPermissions()->addCacheableDependency($entity);
  }

}
