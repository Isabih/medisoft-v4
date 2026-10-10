#!/usr/bin/env bash
set -euo pipefail

UNITS=(rhie-sync rhie-health rhie-monitor rhie-dashboard)

if [[ "${EUID:-0}" -ne 0 ]]; then
  echo "Run as root: sudo $0" >&2
  exit 1
fi

for u in "${UNITS[@]}"; do
  systemctl enable "${u}.service"
  systemctl start "${u}.service"
  echo "Enabled and started ${u}.service"
done

systemctl daemon-reload
echo "All RHIE services enabled for boot."
