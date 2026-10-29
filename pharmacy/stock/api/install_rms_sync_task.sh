#!/usr/bin/env bash
# Installs the scheduled job that runs the Medisoft -> RMS automatic sync (rms_sync_run.php)
# once a day at 00:00, whether or not anyone is logged into Medisoft.
#
# Linux (Ubuntu/Debian) counterpart of install_rms_sync_task.bat (Windows). Normally you do not run
# this directly: run  sudo php install_rms_sync_task.php  and it picks the right installer for the OS.
#
# What it does: writes /etc/cron.d/medisoft-rms-sync with one line that runs rms_sync_run.php as the
# user that owns this folder, appends its output to rms_sync.log next to it, then runs the sync once
# so you can see it work. Paths come from this file's own location, so it works from any folder.
#
# Usage:  sudo bash install_rms_sync_task.sh [--dry-run] [--no-run] [--user NAME] [--uninstall]
#   --dry-run    show what would be installed, change nothing
#   --no-run     install, but do not run the sync once afterwards
#   --user NAME  run the job as NAME (default: the owner of this folder, e.g. www-data)
#   --uninstall  remove the job again
# Environment:  RMS_PHP=/path/to/php  (default: php on PATH, else /opt/lampp/bin/php)
#               RMS_CRON_FILE=...     (default: /etc/cron.d/medisoft-rms-sync)
set -euo pipefail

DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
SCRIPT="$DIR/rms_sync_run.php"
LOG="$DIR/rms_sync.log"
CRON_FILE="${RMS_CRON_FILE:-/etc/cron.d/medisoft-rms-sync}"
WANT_TZ="Africa/Kigali"

DRY=0; RUN_NOW=1; UNINSTALL=0; RUN_USER="${RMS_SYNC_USER:-}"
while [ $# -gt 0 ]; do
  case "$1" in
    --dry-run) DRY=1 ;;
    --no-run) RUN_NOW=0 ;;
    --uninstall) UNINSTALL=1 ;;
    --user) shift; RUN_USER="${1:-}"; [ -n "$RUN_USER" ] || { echo "--user needs a name" >&2; exit 2; } ;;
    -h|--help) sed -n '2,20p' "${BASH_SOURCE[0]}" | sed 's/^# \{0,1\}//'; exit 0 ;;
    *) echo "Unknown option: $1" >&2; exit 2 ;;
  esac
  shift
done

die() { echo "ERROR: $*" >&2; exit 1; }

if [ "$UNINSTALL" -eq 1 ]; then
  [ "$DRY" -eq 1 ] && { echo "Would remove $CRON_FILE"; exit 0; }
  [ "$(id -u)" -eq 0 ] || die "run as root (sudo) to remove $CRON_FILE"
  rm -f "$CRON_FILE" && echo "Removed $CRON_FILE (the log $LOG was left in place)."
  exit 0
fi

PHP="${RMS_PHP:-}"
[ -n "$PHP" ] || PHP="$(command -v php || true)"
[ -n "$PHP" ] || { [ -x /opt/lampp/bin/php ] && PHP=/opt/lampp/bin/php; } || true
[ -n "$PHP" ] && [ -x "$PHP" ] || die "PHP not found. Install php-cli, or set RMS_PHP=/path/to/php"
# php8.3 -> php: prefer the unversioned name when it is the same binary, so a PHP upgrade does not break the job
case "$(basename "$PHP")" in php[0-9]*)
  GENERIC="$(command -v php || true)"
  if [ -n "$GENERIC" ] && [ "$(readlink -f "$GENERIC")" = "$(readlink -f "$PHP")" ]; then PHP="$GENERIC"; fi ;;
esac
[ -f "$SCRIPT" ] || die "Runner not found at $SCRIPT"

[ -n "$RUN_USER" ] || RUN_USER="$(stat -c %U "$DIR")"
id -u "$RUN_USER" >/dev/null 2>&1 || die "User '$RUN_USER' does not exist (use --user NAME)"

case "$PHP$SCRIPT$LOG" in *%*|*$'\n'*) die "Paths containing % or newlines cannot be used in a cron line" ;; esac

"$PHP" -m 2>/dev/null | grep -qi '^pdo_mysql$' || echo "WARNING: this PHP command line has no pdo_mysql extension; the job will fail (apt install php-mysql)." >&2

TZ_NOW="$(timedatectl show -p Timezone --value 2>/dev/null || cat /etc/timezone 2>/dev/null || echo unknown)"
if [ "$TZ_NOW" != "$WANT_TZ" ]; then
  echo "WARNING: the server timezone is '$TZ_NOW', not $WANT_TZ. cron fires at 00:00 in the SERVER's timezone," >&2
  echo "         so the job will not run at Kigali midnight. Fix with: sudo timedatectl set-timezone $WANT_TZ" >&2
fi

CRON_LINE="0 0 * * * $RUN_USER \"$PHP\" \"$SCRIPT\" >> \"$LOG\" 2>&1"
CONTENT=$'# Medisoft -> RMS automatic sync, daily at 00:00 (installed by install_rms_sync_task.sh)\nSHELL=/bin/sh\nPATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin\n'"$CRON_LINE"$'\n'

if [ "$DRY" -eq 1 ]; then
  echo "[dry run] would write $CRON_FILE (mode 0644, owner root):"; printf '%s' "$CONTENT" | sed 's/^/    /'
  echo "[dry run] would create $LOG owned by $RUN_USER and then run the sync once (unless --no-run)."
  exit 0
fi

[ "$(id -u)" -eq 0 ] || die "run as root: sudo bash $0"
[ -d "$(dirname "$CRON_FILE")" ] || die "$(dirname "$CRON_FILE") does not exist - is cron installed? (apt install cron)"

printf '%s' "$CONTENT" > "$CRON_FILE"
chown root:root "$CRON_FILE"; chmod 0644 "$CRON_FILE"
touch "$LOG"; chown "$RUN_USER" "$LOG"
echo "Installed $CRON_FILE:"; echo "    $CRON_LINE"
echo "Log: $LOG   (cron picks the file up by itself; no restart needed)"

if [ "$RUN_NOW" -eq 1 ]; then
  echo "Running the sync once now as $RUN_USER to confirm it works..."
  runuser -u "$RUN_USER" -- "$PHP" "$SCRIPT" 2>&1 | tee -a "$LOG" || die "the test run failed - see $LOG"
fi
