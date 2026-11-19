#!/usr/bin/env bash
# One-shot E-transfer setup on a new Linux / XAMPP server.
# Does: Medisoft .env transfer flags, logs dirs, systemd install + enable.
# Does NOT: DB migrations (run from the web page — safer backup) or HIE credentials.
#
# Usage (from project root or any cwd):
#   sudo bash /opt/lampp/htdocs/hie/medisoft/rhie-local/deploy/setup-etransfer.sh
#
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
RHIE_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
PROJECT_ROOT="$(cd "${RHIE_ROOT}/.." && pwd)"

if [[ "${EUID:-0}" -ne 0 ]]; then
  echo "Run as root: sudo bash $0" >&2
  exit 1
fi

# Detect XAMPP PHP + Apache user (daemon on XAMPP Linux, www-data otherwise)
PHP_BIN="${RHIE_PHP_BINARY:-}"
if [[ -z "${PHP_BIN}" ]]; then
  if [[ -x /opt/lampp/bin/php ]]; then
    PHP_BIN=/opt/lampp/bin/php
  else
    PHP_BIN="$(command -v php || true)"
  fi
fi
if [[ -z "${PHP_BIN}" || ! -x "${PHP_BIN}" ]]; then
  echo "PHP binary not found. Set RHIE_PHP_BINARY=/path/to/php" >&2
  exit 1
fi

WEB_USER="${RHIE_SERVICE_USER:-}"
WEB_GROUP="${RHIE_SERVICE_GROUP:-}"
if [[ -z "${WEB_USER}" ]]; then
  if [[ -x /opt/lampp/bin/httpd ]] || [[ -d /opt/lampp ]]; then
    WEB_USER=daemon
    WEB_GROUP=daemon
  else
    WEB_USER=www-data
    WEB_GROUP=www-data
  fi
fi
WEB_GROUP="${WEB_GROUP:-$WEB_USER}"

echo "=== E-transfer setup ==="
echo "Project:  ${PROJECT_ROOT}"
echo "PHP:      ${PHP_BIN}"
echo "Service:  ${WEB_USER}:${WEB_GROUP}"
echo

# 1) Medisoft .env — independent transfer (not /etc/rhie)
ENV_FILE="${PROJECT_ROOT}/.env"
if [[ ! -f "${ENV_FILE}" && -f "${PROJECT_ROOT}/.env.example" ]]; then
  cp "${PROJECT_ROOT}/.env.example" "${ENV_FILE}"
  echo "Created ${ENV_FILE} from .env.example"
fi
if [[ -f "${ENV_FILE}" ]]; then
  upsert() {
    local key="$1" val="$2"
    if grep -q "^${key}=" "${ENV_FILE}" 2>/dev/null; then
      sed -i.bak "s|^${key}=.*|${key}=${val}|" "${ENV_FILE}"
    else
      echo "${key}=${val}" >> "${ENV_FILE}"
    fi
  }
  upsert RHIE_TRANSFER_REQUIRE_VISIT 0
  upsert RHIE_TRANSFER_INCLUDE_PARTOF 1
  echo "Medisoft .env: RHIE_TRANSFER_REQUIRE_VISIT=0, RHIE_TRANSFER_INCLUDE_PARTOF=1"
else
  echo "WARN: no .env — create from .env.example, then re-run or use the web Setup button"
fi

# 2) Logs
mkdir -p "${RHIE_ROOT}/logs/service_state" "${RHIE_ROOT}/logs/cache" "${RHIE_ROOT}/logs/locks"
chown -R "${WEB_USER}:${WEB_GROUP}" "${RHIE_ROOT}/logs" 2>/dev/null || true
echo "Logs folder ready: ${RHIE_ROOT}/logs"

# 3) Systemd units + /etc/rhie/rhie.env
export RHIE_PHP_BINARY="${PHP_BIN}"
export RHIE_SERVICE_USER="${WEB_USER}"
export RHIE_SERVICE_GROUP="${WEB_GROUP}"
bash "${SCRIPT_DIR}/install-services.sh"
bash "${SCRIPT_DIR}/enable-services.sh"

# Point locks at project logs if not set
if [[ -f /etc/rhie/rhie.env ]] && ! grep -q '^RHIE_LOCK_DIR=' /etc/rhie/rhie.env; then
  echo "RHIE_LOCK_DIR=${RHIE_ROOT}/logs/locks" >> /etc/rhie/rhie.env
  echo "Added RHIE_LOCK_DIR to /etc/rhie/rhie.env"
fi

echo
echo "=== Done ==="
echo "Next:"
echo "  1) Open Settings → E-transfer Deployment (migrations + health check)"
echo "  2) Confirm config/hie.php has HIE credentials"
echo "  3) systemctl status rhie-sync"
echo "  4) Create a test transfer and watch Transfers dashboard"
