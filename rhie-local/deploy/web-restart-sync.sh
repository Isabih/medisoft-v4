#!/usr/bin/env bash
# Restart RHIE sync without an interactive sudo password.
# Intended to be called from Apache via: sudo -n /path/to/web-restart-sync.sh
# Install once with: sudo ./allow-web-control.sh
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
RHIE_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
PROJECT_ROOT="$(cd "${RHIE_ROOT}/.." && pwd)"
LOG_DIR="${RHIE_ROOT}/logs"
PHP_BIN="${RHIE_PHP_BINARY:-}"

resolve_php() {
  if [[ -n "${PHP_BIN}" && -x "${PHP_BIN}" ]]; then
    echo "${PHP_BIN}"
    return
  fi
  for cand in /opt/lampp/bin/php /Applications/XAMPP/xamppfiles/bin/php /usr/bin/php "$(command -v php 2>/dev/null || true)"; do
    if [[ -n "${cand}" && -x "${cand}" ]]; then
      echo "${cand}"
      return
    fi
  done
  echo "php"
}

if command -v systemctl >/dev/null 2>&1 && systemctl list-unit-files rhie-sync.service 2>/dev/null | grep -q rhie-sync; then
  systemctl restart rhie-sync.service
  # Give unit a moment to come up
  sleep 1
  if systemctl is-active --quiet rhie-sync.service; then
    echo "OK systemctl rhie-sync active"
    exit 0
  fi
  echo "FAIL rhie-sync not active after restart" >&2
  systemctl status rhie-sync.service --no-pager -l 2>&1 | tail -n 20 >&2 || true
  exit 1
fi

# No systemd unit — spawn sync_daemon (CLI / XAMPP fallback)
mkdir -p "${LOG_DIR}/service_state"
PHP="$(resolve_php)"
WORKER="${RHIE_ROOT}/workers/sync_daemon.php"
OUT_LOG="${LOG_DIR}/sync_spawn.log"

# Stop previous web-spawned daemon if pid file exists
PID_FILE="${LOG_DIR}/service_state/rhie-sync.pid"
if [[ -f "${PID_FILE}" ]]; then
  OLD_PID="$(tr -d '[:space:]' < "${PID_FILE}" || true)"
  if [[ -n "${OLD_PID}" ]] && kill -0 "${OLD_PID}" 2>/dev/null; then
    kill -TERM "${OLD_PID}" 2>/dev/null || true
    sleep 0.4
    kill -KILL "${OLD_PID}" 2>/dev/null || true
  fi
  rm -f "${PID_FILE}"
fi

# Drop stale lock if process is gone
LOCK="${TMPDIR:-/tmp}/rhie-sync.service.lock"
if [[ -f "${LOCK}" ]]; then
  rm -f "${LOCK}" || true
fi

cd "${PROJECT_ROOT}"
nohup "${PHP}" "${WORKER}" >> "${OUT_LOG}" 2>&1 &
echo $! > "${PID_FILE}"
sleep 0.5
NEW_PID="$(tr -d '[:space:]' < "${PID_FILE}")"
if kill -0 "${NEW_PID}" 2>/dev/null; then
  echo "OK spawned sync_daemon pid ${NEW_PID}"
  exit 0
fi

echo "FAIL sync_daemon did not stay up — see ${OUT_LOG}" >&2
tail -n 40 "${OUT_LOG}" 2>/dev/null >&2 || true
exit 1
