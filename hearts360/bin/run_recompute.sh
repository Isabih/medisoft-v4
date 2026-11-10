#!/usr/bin/env bash
# Linux version of run_recompute.bat (2026-09-23).
# Runs the nightly NCD status recompute and appends its output to recompute_status.log,
# in the same format the Windows job writes, so the NCDs Deployment page can read it.
# PHP: $PHP_BIN if set, else XAMPP for Linux's PHP when the module lives under /opt/lampp, else `php`.
set -u
DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
if [ -n "${PHP_BIN:-}" ]; then PHP="$PHP_BIN"
elif [[ "$DIR" == /opt/lampp/* ]] && [ -x /opt/lampp/bin/php ]; then PHP=/opt/lampp/bin/php
else PHP="$(command -v php || echo php)"; fi
LOG="$DIR/recompute_status.log"
echo "---- $(date '+%a %d/%m/%Y %H:%M:%S') ----" >> "$LOG"
"$PHP" "$DIR/recompute_status.php" >> "$LOG" 2>&1
