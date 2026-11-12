#!/usr/bin/env bash
# Restart ALL RHIE services without an interactive sudo password.
# Called from Apache via: sudo -n /path/to/web-restart-sync.sh
# Install once with: sudo ./allow-web-control.sh
#
# Always stops systemd units + kills orphan web-spawned daemons + clears locks
# before starting again (orphans holding locks make systemd exit immediately).
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
RHIE_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
PROJECT_ROOT="$(cd "${RHIE_ROOT}/.." && pwd)"
LOG_DIR="${RHIE_ROOT}/logs"
STATE_DIR="${LOG_DIR}/service_state"
LOCK_DIR="${LOG_DIR}/locks"
PHP_BIN="${RHIE_PHP_BINARY:-}"

UNITS="rhie-sync rhie-health rhie-monitor rhie-dashboard"
WORKERS="sync_daemon.php health_daemon.php monitor_daemon.php dashboard_daemon.php"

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

worker_for() {
  case "$1" in
    rhie-sync) echo "sync_daemon.php" ;;
    rhie-health) echo "health_daemon.php" ;;
    rhie-monitor) echo "monitor_daemon.php" ;;
    rhie-dashboard) echo "dashboard_daemon.php" ;;
    *) echo "" ;;
  esac
}

clear_locks_and_pids() {
  mkdir -p "${LOCK_DIR}" "${STATE_DIR}"
  rm -f "${LOCK_DIR}"/*.lock "${LOCK_DIR}"/*.service.lock 2>/dev/null || true
  rm -f "${STATE_DIR}"/*.pid 2>/dev/null || true
  # Runtime fallback locks (when logs/ is not writable)
  rm -f "${RHIE_ROOT}/runtime/locks"/*.lock "${RHIE_ROOT}/runtime/locks"/*.service.lock 2>/dev/null || true
  rm -f "${RHIE_ROOT}/runtime/service_state"/*.pid 2>/dev/null || true
  # Legacy /tmp locks from older RHIE_LOCK_DIR=/tmp
  rm -f /tmp/rhie-*.service.lock /tmp/rhie_*.lock 2>/dev/null || true
  rm -f "${TMPDIR:-/tmp}"/rhie-*.service.lock "${TMPDIR:-/tmp}"/rhie_*.lock 2>/dev/null || true
}

kill_orphan_workers() {
  local w
  for w in ${WORKERS}; do
    # Match full worker path so we do not kill unrelated PHP
    pkill -f "${RHIE_ROOT}/workers/${w}" 2>/dev/null || true
  done
  sleep 0.8
  for w in ${WORKERS}; do
    pkill -9 -f "${RHIE_ROOT}/workers/${w}" 2>/dev/null || true
  done
}

stop_systemd_units() {
  local u
  for u in ${UNITS}; do
    systemctl stop "${u}.service" 2>/dev/null || true
  done
}

spawn_one() {
  local svc="$1"
  local worker
  worker="$(worker_for "${svc}")"
  local worker_path="${RHIE_ROOT}/workers/${worker}"
  local out_log="${LOG_DIR}/${svc}_spawn.log"
  local pid_file="${STATE_DIR}/${svc}.pid"
  local php="$2"

  if [[ -z "${worker}" || ! -r "${worker_path}" ]]; then
    echo "FAIL missing worker for ${svc}" >&2
    return 1
  fi

  nohup "${php}" "${worker_path}" >> "${out_log}" 2>&1 &
  echo $! > "${pid_file}"
  sleep 0.5
  local new_pid
  new_pid="$(tr -d '[:space:]' < "${pid_file}")"
  if kill -0 "${new_pid}" 2>/dev/null; then
    echo "OK spawned ${svc} pid ${new_pid}"
    return 0
  fi
  echo "FAIL ${svc} did not stay up — see ${out_log}" >&2
  tail -n 30 "${out_log}" 2>/dev/null >&2 || true
  return 1
}

mkdir -p "${STATE_DIR}" "${LOG_DIR}/cache" "${LOCK_DIR}"

# Ensure service account can write locks/logs (XAMPP=daemon, stock=www-data)
SERVICE_USER="$(systemctl show -p User --value rhie-sync.service 2>/dev/null || true)"
SERVICE_USER="${SERVICE_USER:-daemon}"
if id "${SERVICE_USER}" >/dev/null 2>&1; then
  chown -R "${SERVICE_USER}:${SERVICE_USER}" "${LOG_DIR}" 2>/dev/null || true
  chmod -R ug+rwX "${LOG_DIR}" 2>/dev/null || true
fi

HAS_SYSTEMD=0
if command -v systemctl >/dev/null 2>&1 && systemctl list-unit-files rhie-sync.service 2>/dev/null | grep -q rhie-sync; then
  HAS_SYSTEMD=1
fi

echo "Stopping RHIE services and clearing stale locks…"
if [[ "${HAS_SYSTEMD}" -eq 1 ]]; then
  stop_systemd_units
fi
kill_orphan_workers
clear_locks_and_pids
# Re-apply ownership after clearing (root-created dirs break daemon/www-data)
if id "${SERVICE_USER}" >/dev/null 2>&1; then
  chown -R "${SERVICE_USER}:${SERVICE_USER}" "${LOG_DIR}" 2>/dev/null || true
fi
sleep 0.5

if [[ "${HAS_SYSTEMD}" -eq 1 ]]; then
  FAIL=0
  for u in ${UNITS}; do
    if systemctl start "${u}.service"; then
      echo "OK systemctl ${u} started"
    else
      echo "FAIL systemctl ${u} start" >&2
      FAIL=1
    fi
  done
  # Give Type=simple daemons a moment past boot()/lock acquire
  sleep 2
  for u in ${UNITS}; do
    if systemctl is-active --quiet "${u}.service"; then
      echo "OK ${u} active"
    else
      echo "FAIL ${u} not active" >&2
      systemctl status "${u}.service" --no-pager -l 2>&1 | tail -n 12 >&2 || true
      # Show last daemon log lines if present
      if [[ -f "${LOG_DIR}/sync.log" && "${u}" == "rhie-sync" ]]; then
        tail -n 15 "${LOG_DIR}/sync.log" 2>/dev/null >&2 || true
      fi
      FAIL=1
    fi
  done
  exit "${FAIL}"
fi

# No systemd — spawn all daemons (XAMPP / local)
PHP="$(resolve_php)"
cd "${PROJECT_ROOT}"
FAIL=0
for svc in ${UNITS}; do
  if ! spawn_one "${svc}" "${PHP}"; then
    FAIL=1
  fi
done
exit "${FAIL}"
