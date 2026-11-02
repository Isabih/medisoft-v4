#!/usr/bin/env bash
# Install RHIE systemd units and environment file.
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
RHIE_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
PROJECT_ROOT="$(cd "${RHIE_ROOT}/.." && pwd)"
SYSTEMD_SRC="${RHIE_ROOT}/systemd"
ENV_DEST="/etc/rhie/rhie.env"
ENV_EXAMPLE="${SYSTEMD_SRC}/rhie.env.example"
PHP_BIN="${RHIE_PHP_BINARY:-$(command -v php)}"
SERVICE_USER="${RHIE_SERVICE_USER:-www-data}"
SERVICE_GROUP="${RHIE_SERVICE_GROUP:-www-data}"

if [[ "${EUID:-0}" -ne 0 ]]; then
  echo "Run as root: sudo $0" >&2
  exit 1
fi

echo "Project root: ${PROJECT_ROOT}"
echo "PHP binary:   ${PHP_BIN}"

mkdir -p /etc/rhie
mkdir -p "${RHIE_ROOT}/logs/service_state" "${RHIE_ROOT}/logs/cache"
chown -R "${SERVICE_USER}:${SERVICE_GROUP}" "${RHIE_ROOT}/logs" 2>/dev/null || true

if [[ ! -f "${ENV_DEST}" ]]; then
  cp "${ENV_EXAMPLE}" "${ENV_DEST}"
  echo "Created ${ENV_DEST} — edit before starting services."
else
  echo "Keeping existing ${ENV_DEST}"
fi

# Merge project .env baseline if present
if [[ -f "${PROJECT_ROOT}/.env" ]] && ! grep -q '^RHIE_PROCESSING_START_DATE=' "${ENV_DEST}" 2>/dev/null; then
  grep '^RHIE_PROCESSING_START_DATE=' "${PROJECT_ROOT}/.env" >> "${ENV_DEST}" || true
fi

# shellcheck source=boot-units.sh
source "${SCRIPT_DIR}/boot-units.sh"
while IFS= read -r unit; do
  [[ -z "${unit}" ]] && continue
  src="${SYSTEMD_SRC}/${unit}.service"
  if [[ "${unit}" == "medisoft-lampp" && ! -x /opt/lampp/lampp ]]; then
    echo "Skip medisoft-lampp — /opt/lampp/lampp is not on this computer"
    continue
  fi
  if [[ ! -f "${src}" ]]; then
    echo "Skip ${unit} — missing ${src}" >&2
    continue
  fi
  dest="/etc/systemd/system/${unit}.service"
  sed \
    -e "s|/opt/lampp/htdocs/hie/medisoft|${PROJECT_ROOT}|g" \
    -e "s|/opt/lampp/htdocs/hie/rhie-medisoft-v-2026|${PROJECT_ROOT}|g" \
    -e "s|/usr/bin/php|${PHP_BIN}|g" \
    -e "s|User=www-data|User=${SERVICE_USER}|g" \
    -e "s|Group=www-data|Group=${SERVICE_GROUP}|g" \
    "${src}" > "${dest}"
  echo "Installed ${dest}"
done < <(rhie_boot_unit_names "${RHIE_ROOT}/config")

if [[ -f "${SYSTEMD_SRC}/logrotate-rhie" ]]; then
  sed "s|/opt/lampp/htdocs/hie/medisoft|${PROJECT_ROOT}|g" \
    "${SYSTEMD_SRC}/logrotate-rhie" > /etc/logrotate.d/rhie
  echo "Installed /etc/logrotate.d/rhie"
fi

chmod +x "${RHIE_ROOT}/workers/"*.php "${SCRIPT_DIR}/ensure-log-access.sh"
bash "${SCRIPT_DIR}/ensure-log-access.sh"
systemctl daemon-reload
echo "Done. Run: sudo ${SCRIPT_DIR}/enable-services.sh"
