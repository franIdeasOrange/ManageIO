#!/usr/bin/env bash
#
# Asistente certificados ARCA/AFIP (WSAA): clave + CSR (PKCS#10).
# Almacenamiento por ambiente (relativo a private/arca_ws/ en el repo):
#   · Homologación → private/arca_ws/certs/homologacion/
#   · Producción   → private/arca_ws/certs/prod/
# En Drupal (private://): arca_ws/certs/homologacion/... ó arca_ws/certs/prod/...
#
# Uso: bash web/modules/custom/arca_ws/scripts/arca-cert-wizard.sh
#      ddev exec bash web/modules/custom/arca_ws/scripts/arca-cert-wizard.sh
#
set -euo pipefail

readonly SCRIPT_VERSION="1.4.0"
readonly WSASS_HOMO_PORTAL="https://wsass-homo.afip.gob.ar/wsass/portal/Autoservicio/"
readonly DOC_GENERAR_CSR="https://www.afip.gob.ar/ws/WSASS/html/generarcsr.html"
readonly DOC_CREAR_CERT="https://www.afip.gob.ar/ws/WSASS/html/crearcertificado.html"
readonly DOC_CERTIFICADOS_DIGITALES="https://www.afip.gob.ar/ws/documentacion/certificados.asp"
readonly DOC_PROGRAMADORES_CERT="https://www.afip.gob.ar/ws/programadores/certificados-digitales.asp"
readonly LINK_TEST_ENABLE="https://www.afipts.com/tutorial/enable_testing_certificates.html"
readonly LINK_TEST_OBTAIN="https://www.afipts.com/tutorial/obtain-testing-certificate.html"
readonly LINK_TEST_AUTHORIZE="https://www.afipts.com/tutorial/authorize-test-web-service.html"
readonly LINK_PROD_OBTAIN="https://www.afipts.com/tutorial/obtain-production-certificate.html"
readonly LINK_PROD_AUTHORIZE="https://www.afipts.com/tutorial/authorize-web-production-service.html"
readonly WSAA_HOMO="https://wsaahomo.afip.gov.ar/ws/services/LoginCms"
readonly WSAA_PROD="https://wsaa.afip.gov.ar/ws/services/LoginCms"

if ! command -v openssl >/dev/null 2>&1; then
  echo "Error: hace falta \`openssl\` en el PATH." >&2
  exit 1
fi

SCRIPT_PATH="$(readlink -f "${BASH_SOURCE[0]}" 2>/dev/null || printf '%s' "${BASH_SOURCE[0]}")"
SCRIPT_DIR="$(cd "$(dirname "$SCRIPT_PATH")" && pwd)"
WEB_ROOT="$(cd "$SCRIPT_DIR/../../../.." && pwd)"
PROJECT_ROOT="$(cd "$SCRIPT_DIR/../../../../.." && pwd)"

run_drush() {
  if [[ -n "${DRUSH_CMD:-}" ]]; then
    (cd "${DRUSH_CWD:-$PROJECT_ROOT}" && $DRUSH_CMD "$@")
    return $?
  fi
  if command -v ddev >/dev/null 2>&1 && [[ -f "$PROJECT_ROOT/.ddev/config.yaml" ]]; then
    (cd "$PROJECT_ROOT" && ddev drush "$@")
    return $?
  fi
  if command -v drush >/dev/null 2>&1; then
    (cd "${DRUSH_CWD:-$PROJECT_ROOT}" && drush "$@")
    return $?
  fi
  echo "No se pudo ejecutar Drush (ddev/drush). Definí DRUSH_CMD." >&2
  return 1
}

# Argumentos: key_src cert_src? cuit drupal_env csr_src?
# Actualiza solo el par de rutas del ambiente indicado (homologacion | production).
drupal_sync_cert_config() {
  local key_src="$1"
  local cert_src="${2:-}"
  local cuit="$3"
  local drupal_env="$4"
  local csr_src="${5:-}"

  mkdir -p "$CERTS_DIR"
  chmod 750 "$PROJECT_ROOT/private" 2>/dev/null || true
  chmod 750 "$PROJECT_ROOT/private/arca_ws" 2>/dev/null || true
  chmod 750 "$PROJECT_ROOT/private/arca_ws/certs" 2>/dev/null || true
  chmod 700 "$CERTS_DIR" 2>/dev/null || true

  cp -f "$key_src" "$CERTS_DIR/private.key"
  chmod 600 "$CERTS_DIR/private.key"

  if [[ -n "$cert_src" && -f "$cert_src" && -r "$cert_src" ]]; then
    cp -f "$cert_src" "$CERTS_DIR/certificate.pem"
    chmod 600 "$CERTS_DIR/certificate.pem"
  fi

  if [[ -n "$csr_src" && -f "$csr_src" ]]; then
    cp -f "$csr_src" "$CERTS_DIR/request.csr"
    chmod 640 "$CERTS_DIR/request.csr" 2>/dev/null || true
  fi

  echo ""
  echo "═══ Sincronizando con Drupal (config: arca_ws.settings) ═══"

  if ! run_drush sql:query "SELECT 1" >/dev/null 2>&1; then
    echo "  ✗ Drush no responde. Comprobá DDEV o DRUSH_CMD." >&2
    return 1
  fi

  local enabled_name
  enabled_name="$(run_drush pm:list --status=enabled --filter=arca_ws --field=name 2>/dev/null || true)"
  enabled_name="$(echo -n "$enabled_name" | tr -d '\r')"
  if [[ "$enabled_name" != "arca_ws" ]]; then
    echo "  ✗ El módulo arca_ws no está habilitado. Ejecutá: ddev drush en arca_ws -y" >&2
    return 1
  fi

  run_drush cset arca_ws.settings environment "$drupal_env" -y

  if [[ "$drupal_env" == "homologacion" ]]; then
    run_drush cset arca_ws.settings wsaa_endpoint_homologacion "$WSAA_HOMO" -y
  else
    run_drush cset arca_ws.settings wsaa_endpoint_production "$WSAA_PROD" -y
  fi

  run_drush cr
  echo "  ✓ Ambiente y URL WSAA guardados en arca_ws.settings."
  echo "  → CUIT y certificados van en la pestaña «Emisores» (no en General)."
  echo "     CUIT emisor sugerido: $cuit"
  if [[ "$drupal_env" == "homologacion" ]]; then
    echo "     Homologación — cert: private://$REL_CERTIFICATE"
    echo "     Homologación — key:  private://$REL_PRIVATE_KEY"
  else
    echo "     Producción — cert: private://$REL_CERTIFICATE"
    echo "     Producción — key:  private://$REL_PRIVATE_KEY"
  fi
  echo "  · arca_ws.settings:"
  run_drush cget arca_ws.settings

  if [[ ! -f "$CERTS_DIR/certificate.pem" ]]; then
    echo ""
    echo "  ! Falta certificate.pem en $CERTS_DIR"
  fi
}

cat << EOF
╔══════════════════════════════════════════════════════════════════╗
║  ARCA / AFIP — asistente de certificados (WSAA / Web Services)  ║
║  ideasOrange · arca_ws · v${SCRIPT_VERSION}                        ║
╚══════════════════════════════════════════════════════════════════╝
EOF

echo ""
echo "Este script:"
echo "  · Homologación: archivos en private/arca_ws/certs/homologacion/"
echo "  · Producción:   archivos en private/arca_ws/certs/prod/"
echo ""
read -r -p "Enter para empezar… " _

echo ""
echo "═══ Paso 0 — Elegir entorno ═══"
while true; do
  read -r -p "Entorno [homologacion/produccion] (default homologacion): " ENV_CHOICE
  ENV_CHOICE=${ENV_CHOICE:-homologacion}
  case "$ENV_CHOICE" in
    homologacion|production|produccion) break ;;
    *) echo "  Ingresá homologacion o produccion." ;;
  esac
done

if [[ "$ENV_CHOICE" == "homologacion" ]]; then
  ENV_LABEL="Homologación (WSASS)"
  PORTAL_URL="$WSASS_HOMO_PORTAL"
  DRUPAL_ENV="homologacion"
  CERT_SLUG="homologacion"
else
  ENV_LABEL="Producción"
  PORTAL_URL="$DOC_PROGRAMADORES_CERT"
  DRUPAL_ENV="production"
  CERT_SLUG="prod"
fi

CERTS_DIR="$PROJECT_ROOT/private/arca_ws/certs/$CERT_SLUG"
REL_PRIVATE_KEY="arca_ws/certs/$CERT_SLUG/private.key"
REL_CERTIFICATE="arca_ws/certs/$CERT_SLUG/certificate.pem"

echo ""
echo "Directorio de certificados para este entorno:"
echo "  Host:    $CERTS_DIR"
echo "  Drupal:  private://$REL_PRIVATE_KEY"
echo "  DDEV:    /var/www/html/private/arca_ws/certs/$CERT_SLUG/"
echo ""

echo "═══ Directorio de trabajo (generación OpenSSL) ═══"
DEFAULT_OUT="${OUT_DIR:-$CERTS_DIR}"
read -r -p "Ruta absoluta para clave y CSR [$DEFAULT_OUT]: " OUT
OUT=${OUT:-$DEFAULT_OUT}
mkdir -p "$OUT"
chmod 700 "$OUT" 2>/dev/null || true

echo ""
echo "═══ Paso 1 — Subject del CSR ═══"
while true; do
  read -r -p "CUIT (11 dígitos): " CUIT_RAW
  CUIT_RAW="${CUIT_RAW//[^0-9]/}"
  if [[ ${#CUIT_RAW} -eq 11 ]]; then break; fi
  echo "  CUIT inválido."
done

read -r -p "Organización / O=: " ORG_NAME
[[ -z "$ORG_NAME" ]] && { echo "Error: O= vacío." >&2; exit 1; }

read -r -p "CN= (alias): " CN_NAME
[[ -z "$CN_NAME" ]] && { echo "Error: CN= vacío." >&2; exit 1; }

SUBJECT="/C=AR/O=${ORG_NAME//\//\\/}/CN=${CN_NAME//\//\\/}/serialNumber=CUIT ${CUIT_RAW}"

KEY="$OUT/private.key"
CSR="$OUT/request.csr"
PEM_HINT="$OUT/certificate.pem"

echo ""
echo "Subject: $SUBJECT"

echo ""
echo "═══ Paso 2 — Clave RSA 2048 ═══"
openssl genrsa -out "$KEY" 2048
chmod 600 "$KEY"
echo "  ✓ $KEY"

echo ""
echo "═══ Paso 3 — CSR ═══"
openssl req -new -key "$KEY" -subj "$SUBJECT" -out "$CSR"
echo "  ✓ $CSR"
openssl req -in "$CSR" -noout -subject
echo ""

if command -v xclip >/dev/null 2>&1; then
  read -r -p "¿Copiar CSR al portapapeles (xclip)? [s/N]: " DO_CLIP
  [[ "${DO_CLIP:-}" =~ ^[sSyY]$ ]] && xclip -selection clipboard < "$CSR" && echo "  ✓ Copiado."
fi

SYNC_DONE=0
if [[ -z "${SKIP_DRUPAL_SYNC:-}" ]]; then
  echo ""
  echo "═══ Opcional — Drupal ═══"
  echo "Se guardará el par de rutas para $DRUPAL_ENV (ver arca_ws.settings)."
  read -r -p "¿Sincronizar con Drupal? [S/n]: " DO_SYNC
  DO_SYNC=${DO_SYNC:-S}
  if [[ "$DO_SYNC" =~ ^[nN]$ ]]; then
    echo "  (Sin Drush.)"
  else
    read -r -p "Si ya tenés el PEM, ruta [Enter si no]: " CERT_IMPORT
    CERT_IMPORT="$(echo -n "${CERT_IMPORT:-}" | sed 's/^[[:space:]]*//;s/[[:space:]]*$//')"
    if [[ -n "$CERT_IMPORT" && ! -f "$CERT_IMPORT" ]]; then
      echo "  Advertencia: PEM no encontrado." >&2
      CERT_IMPORT=""
    fi
    if drupal_sync_cert_config "$KEY" "${CERT_IMPORT:-}" "$CUIT_RAW" "$DRUPAL_ENV" "$CSR"; then
      SYNC_DONE=1
    fi
  fi
fi

echo ""
echo "══════════════════════════════════════════════════════════════════"
echo " Paso 4 — ARCA ($ENV_LABEL)"
echo "══════════════════════════════════════════════════════════════════"
if [[ "$ENV_CHOICE" == "homologacion" ]]; then
  cat << EOF

1) Habilitar certificados de testing: $LINK_TEST_ENABLE
2) Obtener certificado: $LINK_TEST_OBTAIN
   · CN / alias: $CN_NAME  · CSR: $CSR  · CUIT: $CUIT_RAW
3) Autorizar servicio: $LINK_TEST_AUTHORIZE
4) Guardar PEM en: $PEM_HINT (recomendado bajo $CERTS_DIR)

Portal: $PORTAL_URL — Manual: $DOC_CREAR_CERT
EOF
else
  cat << EOF

1) Obtener certificado producción: $LINK_PROD_OBTAIN
2) Autorizar servicio producción: $LINK_PROD_AUTHORIZE
3) CSR: $CSR — Guardar PEM en: $PEM_HINT (recomendado: $CERTS_DIR)

Referencias: $DOC_PROGRAMADORES_CERT
EOF
fi

echo ""
echo "══════════════════════════════════════════════════════════════════"
echo " Paso 5 — Resumen"
echo "══════════════════════════════════════════════════════════════════"
echo "Rutas Drupal para este entorno ($DRUPAL_ENV):"
echo "  $REL_PRIVATE_KEY"
echo "  $REL_CERTIFICATE"
if [[ "${SYNC_DONE:-0}" -ne 1 ]]; then
  echo ""
  echo "Drush manual: ambiente global + alta del emisor en la UI «Emisores», o importá config arca_ws.arca_emitter.*"
  echo "  ddev drush cset arca_ws.settings environment '$DRUPAL_ENV' -y"
  echo "  ddev drush cr"
  echo "  (CUIT y rutas PEM/key: pestaña Emisores en /admin/config/services/arca-ws)"
fi
echo ""
echo "PEM definitivo: $CERTS_DIR/certificate.pem"
echo "Archivos de esta corrida: $OUT"
echo ""
