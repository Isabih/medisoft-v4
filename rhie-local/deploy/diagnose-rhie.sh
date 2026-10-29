#!/usr/bin/env bash
# Collect RHIE service / lock / staging diagnostics for on-site support.
# Usage: sudo ./diagnose-rhie.sh
# Output: rhie-local/logs/rhie-diagnose-YYYYMMDD-HHMMSS.txt
set -uo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
RHIE_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
PROJECT_ROOT="$(cd "${RHIE_ROOT}/.." && pwd)"
LOG_DIR="${RHIE_ROOT}/logs"
OUT="${LOG_DIR}/rhie-diagnose-$(date +%Y%m%d-%H%M%S).txt"
UNITS="rhie-sync rhie-health rhie-monitor rhie-dashboard"

mkdir -p "${LOG_DIR}"
exec > >(tee "${OUT}") 2>&1

echo "===== RHIE DIAGNOSE $(date -Is) ====="
echo "Host: $(hostname)  User: $(whoami)  EUID: ${EUID:-?}"
echo "Project: ${PROJECT_ROOT}"
echo

echo "===== /etc/rhie/rhie.env (redacted secrets) ====="
if [[ -f /etc/rhie/rhie.env ]]; then
  grep -E '^(RHIE_|PROCESS_)' /etc/rhie/rhie.env | sed -E 's/(PASSWORD|SECRET|TOKEN|KEY)=.*/\1=***/' || true
else
  echo "(missing /etc/rhie/rhie.env)"
fi
echo

echo "===== systemd unit User/Group/ExecStart ====="
for u in ${UNITS}; do
  echo "--- ${u}.service ---"
  systemctl cat "${u}.service" 2>/dev/null | grep -E '^(User|Group|ExecStart|EnvironmentFile|WorkingDirectory)=' || echo "(unit missing)"
done
echo

echo "===== systemctl is-active / status ====="
systemctl is-active ${UNITS} 2>&1 || true
for u in ${UNITS}; do
  echo "--- ${u} ---"
  systemctl status "${u}.service" --no-pager -l 2>&1 | head -n 20 || true
done
echo

echo "===== journalctl last 40 lines per unit ====="
for u in ${UNITS}; do
  echo "--- ${u} ---"
  journalctl -u "${u}.service" -n 40 --no-pager 2>&1 || true
done
echo

echo "===== Apache / PHP processes ====="
ps -eo user,pid,cmd 2>/dev/null | grep -E 'httpd|apache2|sync_daemon|health_daemon|monitor_daemon|dashboard_daemon' | grep -v grep || true
echo

echo "===== logs ownership ====="
ls -la "${LOG_DIR}" 2>&1 || true
echo "--- locks ---"
ls -la "${LOG_DIR}/locks" 2>&1 || true
echo "--- service_state ---"
ls -la "${LOG_DIR}/service_state" 2>&1 || true
echo

echo "===== lock / pid contents ====="
for f in "${LOG_DIR}/locks"/* "${LOG_DIR}/service_state"/*.pid "${LOG_DIR}/service_state"/*.json; do
  [[ -e "$f" ]] || continue
  echo ">>> $f"
  head -c 500 "$f" 2>/dev/null; echo
done
echo

echo "===== last log tails ====="
for f in sync.log errors.log sync_spawn.log health.log monitor.log; do
  if [[ -f "${LOG_DIR}/${f}" ]]; then
    echo ">>> ${f} (last 30)"
    tail -n 30 "${LOG_DIR}/${f}" 2>&1 || true
  fi
done
echo

echo "===== manual boot test as unit user ====="
UNIT_USER="$(systemctl show -p User --value rhie-sync.service 2>/dev/null || true)"
UNIT_USER="${UNIT_USER:-www-data}"
PHP_BIN="$(grep -E '^RHIE_PHP_BINARY=' /etc/rhie/rhie.env 2>/dev/null | cut -d= -f2- || true)"
PHP_BIN="${PHP_BIN:-/usr/bin/php}"
echo "Unit user: ${UNIT_USER}  PHP: ${PHP_BIN}"
if id "${UNIT_USER}" >/dev/null 2>&1; then
  sudo -u "${UNIT_USER}" -H bash -c "
    export RHIE_LOCK_DIR='${LOG_DIR}/locks'
    cd '${PROJECT_ROOT}'
    timeout 3 '${PHP_BIN}' '${RHIE_ROOT}/workers/sync_daemon.php' 2>&1 || true
  " || true
else
  echo "User ${UNIT_USER} does not exist"
fi
echo

echo "===== flock write test ====="
LOCK_TEST="${LOG_DIR}/locks/.diagnose.lock"
for u in daemon www-data "${UNIT_USER}"; do
  id "$u" >/dev/null 2>&1 || continue
  if sudo -u "$u" bash -c "echo test > '${LOCK_TEST}'" 2>/dev/null; then
    echo "OK write as ${u}"
  else
    echo "FAIL write as ${u}"
  fi
done
rm -f "${LOCK_TEST}" 2>/dev/null || true
echo

echo "===== PHP CLI / flock / timeout ====="
command -v flock; flock --version 2>&1 | head -n 1 || true
command -v timeout; timeout --version 2>&1 | head -n 1 || true
"${PHP_BIN}" -v 2>&1 | head -n 2 || true
echo

echo "===== DB quick check (FULL_E_TRANSFER today) ====="
# Uses link2 via php one-liner if possible
"${PHP_BIN}" -r '
require "'"${PROJECT_ROOT}"'/link2.php";
try {
  $db = (new Database())->connect();
  $today = date("Y-m-d");
  $ref = (int)$db->query("SELECT COUNT(*) FROM referral WHERE deleted=0 AND DATE(referral_date)=CURDATE()")->fetchColumn();
  $ft = (int)$db->query("SELECT COUNT(*) FROM encounter_main WHERE type=\"FULL_E_TRANSFER\" AND date=CURDATE()")->fetchColumn();
  $pending = (int)$db->query("SELECT COUNT(*) FROM encounter_main WHERE type=\"FULL_E_TRANSFER\" AND rhie_status=2")->fetchColumn();
  echo "referrals_today={$ref} full_e_transfer_today={$ft} full_e_transfer_pending_all={$pending}\n";
} catch (Throwable $e) {
  echo "DB error: ".$e->getMessage()."\n";
}
' 2>&1 || true

echo
echo "===== DONE ====="
echo "Report saved: ${OUT}"
echo "Share that file with support."
