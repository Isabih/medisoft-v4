#!/usr/bin/env bash
# Install the services listed for this server and turn them on at boot.
# Run once over AnyDesk after the computer is set up, and again after you
# add a service on Settings → E-transfer Deployment.
#
#   sudo bash /opt/lampp/htdocs/hie/medisoft/rhie-local/deploy/enable-boot.sh
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

if [[ "${EUID:-0}" -ne 0 ]]; then
  echo "Run as root: sudo bash $0" >&2
  exit 1
fi

bash "${SCRIPT_DIR}/install-services.sh"
bash "${SCRIPT_DIR}/enable-services.sh"
echo
echo "Done. These services start when the computer turns on."
echo "If a sync service stops, it is started again."
