#!/usr/bin/env bash
# Linux version of install_daily_task.bat (2026-09-23).
# Installs /etc/cron.d/hearts360: the NCD status recompute every day at 01:00, run as
# the web server's user so the files it writes stay writable by Apache.
#   sudo bash install_daily_task.sh            (web user auto-detected)
#   sudo WEB_USER=www-data bash install_daily_task.sh
set -eu
[ "$(id -u)" -eq 0 ] || { echo "Run with sudo: sudo bash $0"; exit 1; }
DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
if [ -z "${WEB_USER:-}" ]; then
  if [[ "$DIR" == /opt/lampp/* ]]; then WEB_USER=daemon
  else WEB_USER="$(ps -o user= -C apache2,httpd 2>/dev/null | grep -v '^root$' | head -n1)"; WEB_USER="${WEB_USER:-www-data}"; fi
fi
chmod +x "$DIR/run_recompute.sh"
# a copy that came through Windows may carry CRLF line endings - bash cannot run those
sed -i 's/\r$//' "$DIR/run_recompute.sh"
touch "$DIR/recompute_status.log" && chown "$WEB_USER" "$DIR/recompute_status.log"
cat > /etc/cron.d/hearts360 <<CRON
# HEARTS360 NCD Recompute Status - installed $(date '+%F') by bin/install_daily_task.sh
SHELL=/bin/bash
PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
0 1 * * * $WEB_USER /bin/bash "$DIR/run_recompute.sh"
CRON
chmod 644 /etc/cron.d/hearts360
echo "SUCCESS: 'HEARTS360 NCD Recompute Status' will run every day at 01:00 as $WEB_USER (/etc/cron.d/hearts360)."
echo "Test it now:  sudo -u $WEB_USER $DIR/run_recompute.sh && tail -n 3 $DIR/recompute_status.log"
