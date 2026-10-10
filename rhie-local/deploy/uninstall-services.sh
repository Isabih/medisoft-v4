#!/usr/bin/env bash
set -euo pipefail

UNITS=(rhie-dashboard rhie-monitor rhie-health rhie-sync)

if [[ "${EUID:-0}" -ne 0 ]]; then
  echo "Run as root: sudo $0" >&2
  exit 1
fi

for u in "${UNITS[@]}"; do
  systemctl stop "${u}.service" 2>/dev/null || true
  systemctl disable "${u}.service" 2>/dev/null || true
  rm -f "/etc/systemd/system/${u}.service"
  echo "Removed ${u}.service"
done

systemctl daemon-reload
echo "RHIE services uninstalled. Logs and state files were preserved."
