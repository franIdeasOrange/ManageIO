<?php

declare(strict_types=1);

namespace Drupal\arca_ws_comprobante\EventSubscriber;

use Drupal\entity_print\Event\PrintCssAlterEvent;
use Drupal\entity_print\Event\PrintEvents;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Registra el CSS del PDF en el pipeline de Entity Print (entity_print_css).
 *
 * Las librerías #attached del view del comprobante no se fusionan ahí; sin esto
 * Dompdf (o la vista HTML de depuración) no recibe arca_ws_comprobante/comprobante_pdf.
 *
 * @see \Drupal\entity_print\Asset\AssetCollector::getCssLibraries()
 */
final class ComprobanteEntityPrintCssSubscriber implements EventSubscriberInterface {

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      PrintEvents::CSS_ALTER => 'onCssAlter',
    ];
  }

  public function onCssAlter(PrintCssAlterEvent $event): void {
    foreach ($event->getEntities() as $entity) {
      if ($entity->getEntityTypeId() === 'comprobante') {
        $event->getBuild()[] = 'arca_ws_comprobante/comprobante_pdf';
        return;
      }
    }
  }

}
