#!/usr/bin/env bash
# Make rhie-local/logs readable by Apache and writable by the sync service.
# The Upload Manager shows "log not readable" and "No status recorded" when this is wrong.
#
#   sudo bash rhie-local/deploy/ensure-log-access.sh
#   sudo systemctl restart rhie-sync
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
RHIE_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
LOG_DIR="${RHIE_ROOT}/logs"

if [[ "${EUID:-0}" -ne 0 ]]; then
  echo "Run as root: sudo bash $0" >&2
  exit 1
fi

detect_web_user() {
  if [[ -n "${RHIE_WEB_USER:-}" ]]; then
    echo "${RHIE_WEB_USER}"
    return
  fi
  local from_ps=""
  from_ps="$(ps -eo user,comm,args 2>/dev/null | awk '
    /httpd|apache2|httpd\.worker/ && $1 !~ /^(root|USER)$/ { print $1; exit }
  ' || true)"
  if [[ -n "${from_ps}" ]] && id "${from_ps}" >/dev/null 2>&1; then
    echo "${from_ps}"
    return
  fi
  local cand
  for cand in daemon www-data apache nobody _www; do
    if id "${cand}" >/dev/null 2>&1; then
      echo "${cand}"
      return
    fi
  done
  echo "www-data"
}

UNIT_USER=""
if [[ -f /etc/systemd/system/rhie-sync.service ]]; then
  UNIT_USER="$(awk -F= '/^User=/{print $2; exit}' /etc/systemd/system/rhie-sync.service)"
fi
OWNER="${UNIT_USER:-}"
if [[ -z "${OWNER}" ]] || ! id "${OWNER}" >/dev/null 2>&1; then
  OWNER="$(detect_web_user)"
fi
GROUP="$(id -gn "${OWNER}" 2>/dev/null || echo "${OWNER}")"

mkdir -p "${LOG_DIR}/service_state" "${LOG_DIR}/cache" "${LOG_DIR}/locks"
# Runtime fallback used when logs/ is not writable by Apache
mkdir -p "${RHIE_ROOT}/runtime/logs" "${RHIE_ROOT}/runtime/locks" "${RHIE_ROOT}/runtime/service_state" "${RHIE_ROOT}/runtime/cache"
for f in sync.log errors.log health.log monitor.log dashboard.log; do
  touch "${LOG_DIR}/${f}"
  touch "${RHIE_ROOT}/runtime/logs/${f}"
done

# Block direct download of logs. PHP still reads them from disk.
if [[ ! -f "${LOG_DIR}/.htaccess" ]]; then
  cat > "${LOG_DIR}/.htaccess" <<'EOF'
<IfModule mod_authz_core.c>
  Require all denied
</IfModule>
<IfModule !mod_authz_core.c>
  Deny from all
</IfModule>
EOF
fi

chown -R "${OWNER}:${GROUP}" "${LOG_DIR}" "${RHIE_ROOT}/runtime"
find "${LOG_DIR}" "${RHIE_ROOT}/runtime" -type d -exec chmod 0755 {} \;
find "${LOG_DIR}" "${RHIE_ROOT}/runtime" -type f -exec chmod 0644 {} \;

echo "Logs ready: ${LOG_DIR}"
echo "Runtime fallback: ${RHIE_ROOT}/runtime/logs"
echo "Owner: ${OWNER}:${GROUP}"
ls -ld "${LOG_DIR}" "${LOG_DIR}/sync.log" "${LOG_DIR}/service_state" "${RHIE_ROOT}/runtime/logs"
