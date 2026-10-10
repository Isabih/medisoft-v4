#!/usr/bin/env bash
set -euo pipefail

UNITS=(rhie-sync rhie-health rhie-monitor rhie-dashboard)

for u in "${UNITS[@]}"; do
  echo "=== ${u}.service ==="
  systemctl status "${u}.service" --no-pager -l 2>/dev/null || echo "(not installed)"
  echo
done

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
RHIE_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
STATE_DIR="${RHIE_ROOT}/logs/service_state"

if [[ -d "${STATE_DIR}" ]]; then
  echo "=== Service state files ==="
  for f in "${STATE_DIR}"/*.json; do
    [[ -f "$f" ]] && echo "--- $(basename "$f") ---" && cat "$f" && echo
  done
fi
