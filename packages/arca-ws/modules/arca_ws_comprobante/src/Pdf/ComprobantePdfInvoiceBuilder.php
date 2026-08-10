<?php

declare(strict_types=1);

namespace Drupal\arca_ws_comprobante\Pdf;

use Drupal\arca_ws\Entity\ArcaEmitter;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\taxonomy\TermInterface;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;

/**
 * Arma variables para el template PDF tipo comprobante AFIP (RG 4892 QR).
 */
final class ComprobantePdfInvoiceBuilder {

  /**
   * @var array<int, array{letter: string, name: string}>
   */
  private const CBTE_TIPO = [
    1 => ['letter' => 'A', 'name' => 'FACTURA'],
    2 => ['letter' => 'A', 'name' => 'NOTA DE DÉBITO'],
    3 => ['letter' => 'A', 'name' => 'NOTA DE CRÉDITO'],
    6 => ['letter' => 'B', 'name' => 'FACTURA'],
    7 => ['letter' => 'B', 'name' => 'NOTA DE DÉBITO'],
    8 => ['letter' => 'B', 'name' => 'NOTA DE CRÉDITO'],
    11 => ['letter' => 'C', 'name' => 'FACTURA'],
    12 => ['letter' => 'C', 'name' => 'NOTA DE DÉBITO'],
    13 => ['letter' => 'C', 'name' => 'NOTA DE CRÉDITO'],
    19 => ['letter' => 'E', 'name' => 'FACTURA'],
    20 => ['letter' => 'E', 'name' => 'NOTA DE DÉBITO'],
    21 => ['letter' => 'E', 'name' => 'NOTA DE CRÉDITO'],
    51 => ['letter' => 'M', 'name' => 'FACTURA'],
    52 => ['letter' => 'M', 'name' => 'NOTA DE DÉBITO'],
    53 => ['letter' => 'M', 'name' => 'NOTA DE CRÉDITO'],
  ];

  /**
   * @var array<int, string>
   */
  /**
   * Id de alícuota (AlicIva.Id) según tablas WSFE — texto como en comprobantes en papel.
   *
   * @see https://www.afip.gob.ar/fe/ayuda/tablas.asp (Tipos de IVA / alícuotas)
   */
  private const IVA_ALICUOTA_ID_LABEL = [
    1 => 'No gravado',
    2 => 'No gravado',
    3 => '0 %',
    4 => '10,5 %',
    5 => '21 %',
    6 => '27 %',
    8 => '5 %',
    9 => '2,5 %',
    10 => 'Exento',
    11 => 'No gravado',
    12 => 'No gravado',
  ];

  private const DOC_TIPO_LABEL = [
    80 => 'CUIT',
    86 => 'CUIL',
    87 => 'CDI',
    89 => 'Pasaporte',
    90 => 'CI Extranjera',
    91 => 'CI Bs. As.',
    92 => 'DNI',
    93 => 'SIN IDENTIFICAR',
    94 => 'Certificado Migración',
    95 => 'CI otra jurisdicción',
    96 => 'DNI',
    99 => 'Otro',
  ];

  /**
   * @return array<string, mixed>
   *   Variables para comprobante-pdf.html.twig.
   */
  public function build(ContentEntityInterface $entity): array {
    $emitter = $this->loadEmitter($entity);
    $cbteTipo = $this->intField($entity, 'field_arca_cbte_tipo');
    $isNoFiscal = $entity->bundle() === 'comprobante_no_fiscal';
    $tipoInfo = self::CBTE_TIPO[$cbteTipo] ?? ['letter' => '', 'name' => 'COMPROBANTE'];
    if ($isNoFiscal) {
      $tipoInfo = ['letter' => 'X', 'name' => 'COMPROBANTE NO FISCAL'];
    }
    $ptoVta = $this->intField($entity, 'field_arca_pto_vta');
    $nroCmp = $this->intField($entity, 'field_arca_cbte_nro');
    $docTipo = $this->intField($entity, 'field_arca_doc_tipo');
    $docNroRaw = $this->stringField($entity, 'field_arca_doc_nro', '');
    $impNeto = $this->floatField($entity, 'field_arca_imp_neto', 0.0);
    $impTotal = $this->floatField($entity, 'field_arca_imp_total', 0.0);
    $impTrib = $this->floatField($entity, 'field_arca_imp_trib', 0.0);
    $impTotConc = $this->floatField($entity, 'field_arca_imp_tot_conc', 0.0);
    $impOpEx = $this->floatField($entity, 'field_arca_imp_op_ex', 0.0);
    $monId = $this->stringField($entity, 'field_arca_mon_id', 'PES');
    $monCotiz = $this->floatField($entity, 'field_arca_mon_cotiz', 1.0);
    $cae = $this->stringField($entity, 'field_arca_cae', '');
    $caeVtoRaw = $this->stringField($entity, 'field_arca_cae_vto', '');
    $concepto = $this->conceptoLabel($entity);
    $ivaId = $this->intField($entity, 'field_arca_iva_id', 0);
    $ivaBase = $this->floatField($entity, 'field_arca_iva_base_imp', 0.0);
    $ivaImp = $this->floatField($entity, 'field_arca_iva_importe', 0.0);

    $fechaEmision = $this->formatDateField($entity, 'field_arca_cbte_fch');
    $periodoDesde = $this->formatDateField($entity, 'field_arca_fch_serv_desde');
    $periodoHasta = $this->formatDateField($entity, 'field_arca_fch_serv_hasta');
    $fchVtoPago = $this->formatDateField($entity, 'field_arca_fch_vto_pago');
    $showPeriodo = $periodoDesde !== '' || $periodoHasta !== '';

    $emitterRazon = $emitter?->label() ?? '';
    $emitterCuitFmt = $emitter ? $this->formatCuitDisplay($emitter->getCuitEmisor()) : '';
    $emitterDom = $emitter?->getDomicilioFiscal() ?? '';
    $emitterIva = $emitter?->getCondicionIva() ?? '';

    $receptorRazon = $this->stringField($entity, 'field_arca_receptor_razon', '');
    if ($receptorRazon === '') {
      $receptorRazon = $entity->label();
    }
    $receptorDom = '';
    if ($entity->hasField('field_arca_receptor_domicilio') && !$entity->get('field_arca_receptor_domicilio')->isEmpty()) {
      $receptorDom = trim(strip_tags((string) $entity->get('field_arca_receptor_domicilio')->value));
    }
    $condVenta = $this->stringField($entity, 'field_arca_condicion_venta', '');
    $docTipoLabel = self::DOC_TIPO_LABEL[$docTipo] ?? ('Tipo ' . (string) $docTipo);
    $receptorDocFmt = $this->formatDocReceptor($docTipo, $docNroRaw);

    $lineDesc = $this->lineDescription($entity);
    $qty = '1,00';
    $precioUnit = self::formatAmount($impNeto);
    $lineSubtotal = self::formatAmount($impNeto);

    $ivaSinDiscriminacionC = FALSE;
    $ivaRows = [];
    $claseC = $this->isComprobanteClaseC($cbteTipo);
    $ivaTieneMontos = $ivaBase >= 0.005 || $ivaImp >= 0.005;
    // Factura C / monotributo: no se discrimina IVA en el comprobante; evitar tabla “código 5 / 0,00”.
    if ($claseC && !$ivaTieneMontos) {
      $ivaSinDiscriminacionC = TRUE;
    }
    elseif ($ivaTieneMontos) {
      $ivaRows[] = [
        'alicuota' => $this->ivaAlicuotaLabel($ivaId),
        'base' => self::formatAmount($ivaBase),
        'importe' => self::formatAmount($ivaImp),
      ];
    }
    elseif ($ivaId > 0 && !$claseC) {
      $ivaRows[] = [
        'alicuota' => $this->ivaAlicuotaLabel($ivaId),
        'base' => self::formatAmount($ivaBase),
        'importe' => self::formatAmount($ivaImp),
      ];
    }

    $qrUri = $isNoFiscal ? NULL : $this->buildQrDataUri($entity, $emitter, $cae, $cbteTipo, $ptoVta, $nroCmp, $impTotal, $monId, $monCotiz, $docTipo, $docNroRaw);

    return [
      'copy_label' => $isNoFiscal ? 'NO FISCAL' : 'ORIGINAL',
      'letter' => $tipoInfo['letter'],
      'tipo_nombre' => $tipoInfo['name'],
      'emitter' => [
        'razon' => $emitterRazon,
        'domicilio' => $emitterDom,
        'cuit' => $emitterCuitFmt,
        'cond_iva' => $emitterIva !== '' ? $emitterIva : '—',
      ],
      'pto_vta' => str_pad((string) max(0, $ptoVta), 5, '0', STR_PAD_LEFT),
      'nro_cmp' => str_pad((string) max(0, $nroCmp), 8, '0', STR_PAD_LEFT),
      'fecha_emision' => $fechaEmision !== '' ? $fechaEmision : '—',
      'concepto_leyenda' => $concepto !== '' ? $concepto : '—',
      'show_servicio_period' => $showPeriodo,
      'periodo_desde' => $periodoDesde !== '' ? $periodoDesde : '—',
      'periodo_hasta' => $periodoHasta !== '' ? $periodoHasta : '—',
      'fch_vto_pago' => $fchVtoPago !== '' ? $fchVtoPago : '—',
      'receptor' => [
        'razon' => $receptorRazon,
        'doc_tipo' => $docTipoLabel,
        'cuit' => $receptorDocFmt,
        'cond_iva' => $this->termFieldLabel($entity, 'field_arca_iva_cond_receptor'),
        'domicilio' => $receptorDom !== '' ? $receptorDom : '—',
        'cond_venta' => $condVenta !== '' ? $condVenta : '—',
      ],
      'line_items' => [
        [
          'descripcion' => $lineDesc,
          'cantidad' => $qty,
          'um' => 'unidades',
          'precio' => $precioUnit,
          'bonif_pct' => '0,00',
          'imp_bonif' => self::formatAmount(0.0),
          'subtotal' => $lineSubtotal,
        ],
      ],
      'iva_rows' => $ivaRows,
      'iva_sin_discriminacion_c' => $ivaSinDiscriminacionC,
      'totals' => [
        'subtotal' => self::formatAmount($impNeto),
        'imp_tot_conc' => self::formatAmount($impTotConc),
        'imp_op_ex' => self::formatAmount($impOpEx),
        'tributos' => self::formatAmount($impTrib),
        'total' => self::formatAmount($impTotal),
      ],
      'cae' => $isNoFiscal ? 'NO APLICA' : ($cae !== '' ? $cae : '—'),
      'cae_vto' => $isNoFiscal ? 'NO APLICA' : $this->formatCaeVto($caeVtoRaw),
      'moneda' => $monId,
      'cotiz' => number_format($monCotiz, 6, ',', '.'),
      'resultado_ws' => $isNoFiscal ? 'NO FISCAL' : $this->stringField($entity, 'field_arca_resultado', ''),
      'qr_data_uri' => $qrUri,
    ];
  }

  /**
   * Factura / ND / NC clase C (WSFE CbteTipo 11, 12, 13).
   */
  private function isComprobanteClaseC(int $cbteTipo): bool {
    return in_array($cbteTipo, [11, 12, 13], TRUE);
  }

  /**
   * Leyenda de alícuota para el PDF (no el id numérico crudo).
   */
  private function ivaAlicuotaLabel(int $id): string {
    if ($id <= 0) {
      return '—';
    }
    return self::IVA_ALICUOTA_ID_LABEL[$id] ?? ('Alícuota (cód. AFIP ' . $id . ')');
  }

  private function loadEmitter(ContentEntityInterface $entity): ?ArcaEmitter {
    if (!$entity->hasField('field_arca_emitter') || $entity->get('field_arca_emitter')->isEmpty()) {
      return NULL;
    }
    $ref = $entity->get('field_arca_emitter')->entity;
    return $ref instanceof ArcaEmitter ? $ref : NULL;
  }

  private function lineDescription(ContentEntityInterface $entity): string {
    if ($entity->hasField('field_arca_detalle') && !$entity->get('field_arca_detalle')->isEmpty()) {
      $text = trim((string) $entity->get('field_arca_detalle')->value);
      if ($text !== '') {
        return $text;
      }
    }
    if ($entity->hasField('field_arca_observaciones') && !$entity->get('field_arca_observaciones')->isEmpty()) {
      $text = trim(strip_tags((string) $entity->get('field_arca_observaciones')->value));
      if ($text !== '') {
        return $text;
      }
    }
    $rubro = $this->termFieldLabel($entity, 'field_arca_servicio_rubro');
    if ($rubro !== '—' && $rubro !== '') {
      return $rubro;
    }
    return $entity->label();
  }

  private function conceptoLabel(ContentEntityInterface $entity): string {
    if ($entity->hasField('field_arca_concepto_ref') && !$entity->get('field_arca_concepto_ref')->isEmpty()) {
      $t = $entity->get('field_arca_concepto_ref')->entity;
      if ($t instanceof TermInterface) {
        return $t->getName();
      }
    }
    $c = $this->intField($entity, 'field_arca_concepto', 0);
    return match ($c) {
      1 => 'Productos',
      2 => 'Servicios',
      3 => 'Productos y servicios',
      default => $c > 0 ? 'Concepto ' . $c : '',
    };
  }

  private function termFieldLabel(ContentEntityInterface $entity, string $field): string {
    if (!$entity->hasField($field) || $entity->get($field)->isEmpty()) {
      return '—';
    }
    $t = $entity->get($field)->entity;
    return $t instanceof TermInterface ? $t->getName() : '—';
  }

  private function formatDateField(ContentEntityInterface $entity, string $field): string {
    if (!$entity->hasField($field) || $entity->get($field)->isEmpty()) {
      return '';
    }
    $value = $entity->get($field)->value;
    if (!is_string($value) || $value === '') {
      return '';
    }
    try {
      $dt = new \DateTimeImmutable($value);
      return $dt->format('d/m/Y');
    }
    catch (\Exception) {
      return '';
    }
  }

  private function formatCaeVto(string $raw): string {
    $raw = trim($raw);
    if ($raw === '') {
      return '—';
    }
    if (preg_match('/^\d{8}$/', $raw)) {
      $dt = \DateTimeImmutable::createFromFormat('Ymd', $raw);
      return $dt ? $dt->format('d/m/Y') : $raw;
    }
    return $raw;
  }

  private function formatCuitDisplay(string $digits): string {
    $d = preg_replace('/\D/', '', $digits);
    if (strlen($d) !== 11) {
      return $digits;
    }
    return substr($d, 0, 2) . '-' . substr($d, 2, 8) . '-' . substr($d, 10, 1);
  }

  private function formatDocReceptor(int $docTipo, string $docNro): string {
    $d = preg_replace('/\D/', '', $docNro);
    if ($d === '') {
      return '—';
    }
    if ($docTipo === 80 && strlen($d) === 11) {
      return $this->formatCuitDisplay($d);
    }
    return $docNro;
  }

  public static function formatAmount(float $n, int $decimals = 2): string {
    return number_format($n, $decimals, ',', '.');
  }

  private function intField(ContentEntityInterface $entity, string $field, int $default = 0): int {
    if (!$entity->hasField($field) || $entity->get($field)->isEmpty()) {
      return $default;
    }
    return (int) $entity->get($field)->value;
  }

  private function floatField(ContentEntityInterface $entity, string $field, float $default): float {
    if (!$entity->hasField($field) || $entity->get($field)->isEmpty()) {
      return $default;
    }
    return (float) $entity->get($field)->value;
  }

  private function stringField(ContentEntityInterface $entity, string $field, string $default): string {
    if (!$entity->hasField($field) || $entity->get($field)->isEmpty()) {
      return $default;
    }
    return trim((string) $entity->get($field)->value);
  }

  private function buildQrDataUri(
    ContentEntityInterface $entity,
    ?ArcaEmitter $emitter,
    string $cae,
    int $cbteTipo,
    int $ptoVta,
    int $nroCmp,
    float $impTotal,
    string $monId,
    float $monCotiz,
    int $docTipo,
    string $docNroRaw,
  ): ?string {
    if ($cae === '' || $emitter === NULL) {
      return NULL;
    }
    $cuit = preg_replace('/\D/', '', $emitter->getCuitEmisor());
    if (strlen($cuit) !== 11) {
      return NULL;
    }
    $fecha = $this->cbteFechaYmd($entity);
    if ($fecha === NULL) {
      return NULL;
    }
    $docNroInt = (int) preg_replace('/\D/', '', $docNroRaw);
    $caeInt = (int) preg_replace('/\D/', '', $cae);
    if ($caeInt < 1) {
      return NULL;
    }
    $payload = [
      'ver' => 1,
      'fecha' => $fecha,
      'cuit' => (int) $cuit,
      'ptoVta' => $ptoVta,
      'tipoCmp' => $cbteTipo,
      'nroCmp' => $nroCmp,
      'importe' => round($impTotal, 2),
      'moneda' => $monId,
      'ctz' => $monId === 'PES' ? 1 : round($monCotiz, 6),
      'tipoDocRec' => $docTipo,
      'nroDocRec' => $docNroInt,
      'tipoCodAut' => 'E',
      'codAut' => $caeInt,
    ];
    try {
      $json = json_encode($payload, JSON_THROW_ON_ERROR);
    }
    catch (\JsonException) {
      return NULL;
    }
    $url = 'https://www.afip.gob.ar/fe/qr/?p=' . base64_encode($json);
    try {
      $builder = new Builder(
        writer: new PngWriter(),
        data: $url,
        size: 96,
        margin: 2,
      );
      return $builder->build()->getDataUri();
    }
    catch (\Throwable) {
      return NULL;
    }
  }

  private function cbteFechaYmd(ContentEntityInterface $entity): ?string {
    if (!$entity->hasField('field_arca_cbte_fch') || $entity->get('field_arca_cbte_fch')->isEmpty()) {
      return NULL;
    }
    $value = $entity->get('field_arca_cbte_fch')->value;
    if (!is_string($value) || $value === '') {
      return NULL;
    }
    try {
      return (new \DateTimeImmutable($value))->format('Y-m-d');
    }
    catch (\Exception) {
      return NULL;
    }
  }

}
