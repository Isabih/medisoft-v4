#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
RHIE_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
# shellcheck source=boot-units.sh
source "${SCRIPT_DIR}/boot-units.sh"

if [[ "${EUID:-0}" -ne 0 ]]; then
  echo "Run as root: sudo $0" >&2
  exit 1
fi

start_if_installed() {
  local unit="$1"
  local dest="/etc/systemd/system/${unit}.service"
  if [[ ! -f "${dest}" ]]; then
    echo "Skip ${unit} — not installed"
    return 0
  fi
  systemctl enable "${unit}.service"
  systemctl start "${unit}.service"
  echo "Enabled and started ${unit}.service"
}

# XAMPP first, so MySQL and Apache are up before the sync services.
while IFS= read -r unit; do
  [[ "${unit}" == "medisoft-lampp" ]] || continue
  start_if_installed "${unit}"
done < <(rhie_boot_unit_names "${RHIE_ROOT}/config")

while IFS= read -r unit; do
  [[ "${unit}" == "medisoft-lampp" ]] && continue
  start_if_installed "${unit}"
done < <(rhie_boot_unit_names "${RHIE_ROOT}/config")

systemctl daemon-reload
echo "Services are enabled for the next time this computer turns on."
