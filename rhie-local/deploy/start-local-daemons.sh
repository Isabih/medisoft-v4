#!/usr/bin/env bash
# Start RHIE daemons on a laptop/XAMPP checkout (no systemd).
# On macOS uses launchctl KeepAlive so processes survive the terminal.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
RHIE="$ROOT/rhie-local"
PHP="${RHIE_PHP_BINARY:-}"
if [[ -z "$PHP" || ! -x "$PHP" ]]; then
  if [[ -x /Applications/XAMPP/xamppfiles/bin/php ]]; then
    PHP=/Applications/XAMPP/xamppfiles/bin/php
  elif [[ -x /opt/lampp/bin/php ]]; then
    PHP=/opt/lampp/bin/php
  else
    PHP="$(command -v php)"
  fi
fi

mkdir -p "$RHIE/runtime/logs" "$RHIE/runtime/locks" "$RHIE/runtime/service_state" "$RHIE/runtime/cache"
chmod -R u+rwX,go+rwX "$RHIE/runtime" || true
export RHIE_LOCK_DIR="${RHIE_LOCK_DIR:-$RHIE/runtime/locks}"

pkill -f "$RHIE/workers/" >/dev/null 2>&1 || true
sleep 1
rm -f "$RHIE/runtime/locks/"*.service.lock

start_macos_launchagent() {
  local label="$1"
  local file="$2"
  local uid
  uid="$(id -u)"
  local plist="/tmp/${label}.plist"
  launchctl bootout "gui/${uid}/${label}" >/dev/null 2>&1 || true
  cat >"$plist" <<EOF
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://www.apple.com/DTDs/PropertyList-1.0.dtd">
<plist version="1.0"><dict>
  <key>Label</key><string>${label}</string>
  <key>ProgramArguments</key><array>
    <string>${PHP}</string>
    <string>${RHIE}/workers/${file}</string>
  </array>
  <key>WorkingDirectory</key><string>${ROOT}</string>
  <key>RunAtLoad</key><true/>
  <key>KeepAlive</key><true/>
  <key>StandardOutPath</key><string>${RHIE}/runtime/logs/${label}.launch.log</string>
  <key>StandardErrorPath</key><string>${RHIE}/runtime/logs/${label}.launch.log</string>
  <key>EnvironmentVariables</key><dict>
    <key>RHIE_LOCK_DIR</key><string>${RHIE}/runtime/locks</string>
    <key>RHIE_PHP_BINARY</key><string>${PHP}</string>
  </dict>
</dict></plist>
EOF
  launchctl bootstrap "gui/${uid}" "$plist"
  echo "${label} launchagent loaded"
}

if [[ "$(uname -s)" == "Darwin" ]]; then
  start_macos_launchagent com.local.rhie-sync sync_daemon.php
  start_macos_launchagent com.local.rhie-health health_daemon.php
  start_macos_launchagent com.local.rhie-monitor monitor_daemon.php
  start_macos_launchagent com.local.rhie-dashboard dashboard_daemon.php
else
  cd "$ROOT"
  nohup "$PHP" "$RHIE/workers/sync_daemon.php" >>"$RHIE/runtime/logs/sync.log" 2>&1 &
  echo "sync pid=$!"
  nohup "$PHP" "$RHIE/workers/health_daemon.php" >>"$RHIE/runtime/logs/health.log" 2>&1 &
  echo "health pid=$!"
  nohup "$PHP" "$RHIE/workers/monitor_daemon.php" >>"$RHIE/runtime/logs/monitor.log" 2>&1 &
  echo "monitor pid=$!"
  nohup "$PHP" "$RHIE/workers/dashboard_daemon.php" >>"$RHIE/runtime/logs/dashboard.log" 2>&1 &
  echo "dashboard pid=$!"
fi

sleep 3
echo "--- status ---"
ps -ax -o pid,command | grep "$RHIE/workers" | grep -v grep || true
echo "Upload Manager: http://localhost/hie/rhie-medisoft-v-2026/rhie-local/upload-manager.php"
echo "Logs: $RHIE/runtime/logs/"
