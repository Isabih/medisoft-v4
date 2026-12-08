#!/usr/bin/env bash
# =====================================================================================================================
# tools/ubuntu/medisoft-speed.sh - makes Medisoft fast on an Ubuntu server (Apache + PHP + MySQL/MariaDB). 8 Dec 2026.
#
#   sudo bash tools/ubuntu/medisoft-speed.sh                   CHECK ONLY: shows what is slow and what would change
#   sudo bash tools/ubuntu/medisoft-speed.sh --apply           makes the changes (backup first, config test, then restart)
#   sudo bash tools/ubuntu/medisoft-speed.sh --install-auto    ONCE: from then on it runs by itself when someone signs in
#                                                              to Medisoft (at most every 12 h) and at boot. Also applies now.
#   sudo bash tools/ubuntu/medisoft-speed.sh --uninstall-auto  stops the automatic runs
#
# Automatic runs (--auto, started by systemd, never by Medisoft directly): a sign-in writes /var/lib/medisoft-speed/request
# (config/server_speed.php); systemd sees it and runs the ROOT-OWNED copy /usr/local/sbin/medisoft-speed, which Medisoft
# cannot modify. They reload Apache / PHP-FPM gracefully (nobody is cut off), schedule a MySQL restart for 02:30 when its
# memory changes, never install packages, and write their report to /var/lib/medisoft-speed/last.txt
# (shown in Medisoft: Settings -> Server speed). After a git pull, run --install-auto again to update the root copy.
#
# What it looks at (the same causes found on the Windows server, plus the ones only Ubuntu has):
#   1. Apache reads Medisoft's .htaccess          Ubuntu's default for /var/www is "AllowOverride None": the session
#                                                 speed-up, browser caching, compression and the retired-pages safety
#                                                 net in .htaccess are then all ignored.
#   2. Apache modules                             rewrite, headers, deflate, filter, env (Ubuntu leaves rewrite/headers off)
#   3. PHP-FPM workers                            Ubuntu's default pool has pm.max_children = 5; "Open care" fires ~45
#                                                 requests at once, so they queued 5 at a time.
#   4. PHP OPcache                                compiled PHP kept in memory (every request otherwise re-reads the code)
#   5. MySQL / MariaDB memory                     innodb_buffer_pool_size sized to the machine (default 128 MB)
#   6. Medisoft's own files                       .htaccess and db/migrations writable by the web server (auto setup)
#   7. The machine                                free memory and disk (a full disk freezes everything)
#
# Safety: every file it changes is copied first to /root/medisoft-speed-backup-<date>/ (with a restore.sh there);
# Apache and PHP-FPM configs are tested (apache2ctl -t, php-fpm -t) before any restart, and put back if a test fails.
# Nothing in the database is touched; MySQL only gets a config file of its own (zz-medisoft.cnf) and one restart.
# Run it again at any time: it only changes what is not already right.
# =====================================================================================================================
set -uo pipefail

MODE=check
case "${1:-}" in
  "") ;;
  --apply) MODE=apply ;;
  --auto) MODE=auto ;;
  --install-auto) MODE=install ;;
  --uninstall-auto) MODE=uninstall ;;
  -h|--help) sed -n '2,37p' "$0"; exit 0 ;;
  *) echo "Unknown option: $1 (see --help)"; exit 1 ;;
esac
APPLY=0; [[ $MODE == apply || $MODE == auto || $MODE == install ]] && APPLY=1
AUTO=0;  [[ $MODE == auto ]] && AUTO=1

SBIN=/usr/local/sbin/medisoft-speed
SPOOL=/var/lib/medisoft-speed
AUTOCONF=/etc/medisoft-speed.conf
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
if [[ "$(readlink -f "$0")" == "$SBIN" && -f "$AUTOCONF" ]]; then
  MEDISOFT_DIR="$(sed -n 's/^MEDISOFT_DIR=//p' "$AUTOCONF" | head -1)"      # the installed copy: folder recorded at install
else
  MEDISOFT_DIR="$(cd "${SCRIPT_DIR}/../.." && pwd)"
fi
STAMP="$(date +%Y%m%d-%H%M%S)"
BACKUP_DIR="/root/medisoft-speed-backup-${STAMP}"
CHANGED=0; TODO=0; WARN=0
RESTART_APACHE=0; RESTART_FPM=""; RESTART_DB=0

if [[ -t 1 && $AUTO -eq 0 ]]; then G=$'\033[32m'; Y=$'\033[33m'; R=$'\033[31m'; C=$'\033[36m'; B=$'\033[1m'; N=$'\033[0m'; else G=; Y=; R=; C=; B=; N=; fi
c_ok()   { printf '  %sOK%s    %s\n' "$G" "$N" "$*"; }
c_todo() { printf '  %sFIX%s   %s\n' "$Y" "$N" "$*"; TODO=$((TODO + 1)); }
c_warn() { printf '  %sWARN%s  %s\n' "$R" "$N" "$*"; WARN=$((WARN + 1)); }
c_did()  { printf '  %sDONE%s  %s\n' "$C" "$N" "$*"; CHANGED=$((CHANGED + 1)); }
info()   { printf '        %s\n' "$*"; }
head1()  { printf '\n%s== %s%s\n' "$B" "$*" "$N"; }

if [[ $EUID -ne 0 ]]; then
  echo "Run with sudo:  sudo bash $0 ${1:-}"; exit 1
fi
if [[ ! -f "${MEDISOFT_DIR}/link.php" ]]; then
  echo "Medisoft not found in ${MEDISOFT_DIR} (no link.php). Keep this script in <medisoft>/tools/ubuntu/, or run --install-auto again."; exit 1
fi

# ---------------------------------------------------------------- automatic runs: install / uninstall / report file
if [[ $MODE == uninstall ]]; then
  systemctl disable --now medisoft-speed.path medisoft-speed.timer >/dev/null 2>&1
  rm -f /etc/systemd/system/medisoft-speed.{service,path,timer} "$SBIN" "$AUTOCONF"
  rm -rf "$SPOOL"; systemctl daemon-reload
  echo "Automatic runs removed. The speed settings already made stay in place (undo: /root/medisoft-speed-backup-*/restore.sh)."
  exit 0
fi
if [[ $MODE == install ]]; then
  WEBU="$(ps -eo user,comm 2>/dev/null | awk '$2 ~ /apache2|php-fpm/ && $1 != "root" {print $1; exit}')"; WEBU="${WEBU:-www-data}"
  install -o root -g root -m 0755 "$(readlink -f "$0")" "$SBIN"
  printf 'MEDISOFT_DIR=%s\n' "$MEDISOFT_DIR" > "$AUTOCONF"; chmod 0644 "$AUTOCONF"
  # the spool: www-data may write the one request file, read the report, and create nothing else
  install -d -o root -g "$WEBU" -m 0750 "$SPOOL"
  [[ -f "$SPOOL/request" ]] || install -o root -g "$WEBU" -m 0660 /dev/null "$SPOOL/request"
  chgrp "$WEBU" "$SPOOL/request"; chmod 0660 "$SPOOL/request"
  cat > /etc/systemd/system/medisoft-speed.service <<UNIT
[Unit]
Description=Medisoft server speed check (asked by a Medisoft sign-in, or at boot)
After=network.target apache2.service mysql.service mariadb.service

[Service]
Type=oneshot
ExecStart=$SBIN --auto
Nice=10
TimeoutStartSec=600
UNIT
  cat > /etc/systemd/system/medisoft-speed.path <<UNIT
[Unit]
Description=Run the Medisoft speed check when Medisoft asks (sign-in, at most every 12 h)

[Path]
PathModified=$SPOOL/request
Unit=medisoft-speed.service

[Install]
WantedBy=multi-user.target
UNIT
  cat > /etc/systemd/system/medisoft-speed.timer <<UNIT
[Unit]
Description=Run the Medisoft speed check after each boot

[Timer]
OnBootSec=3min
Unit=medisoft-speed.service

[Install]
WantedBy=timers.target
UNIT
  systemctl daemon-reload
  systemctl enable --now medisoft-speed.path medisoft-speed.timer >/dev/null 2>&1
  echo "Automatic runs installed: ${SBIN} (root copy), systemd medisoft-speed.path + .timer, reports in ${SPOOL}/last.txt."
  echo "Medisoft folder recorded: ${MEDISOFT_DIR}. Now applying once:"
fi
if [[ $AUTO -eq 1 ]]; then
  # at most every 10 minutes, whatever triggers it; the report replaces the previous one
  if [[ -f "$SPOOL/last.txt" ]] && (( $(date +%s) - $(stat -c %Y "$SPOOL/last.txt") < 600 )); then exit 0; fi
  exec > "$SPOOL/last.txt.new" 2>&1
  finish_report() { mv -f "$SPOOL/last.txt.new" "$SPOOL/last.txt"; chgrp "$(stat -c %G "$SPOOL")" "$SPOOL/last.txt"; chmod 0640 "$SPOOL/last.txt"; }
  trap finish_report EXIT
fi

undo_script() {  # the undo script in the backup folder (created on first use)
  mkdir -p "${BACKUP_DIR}"
  if [[ ! -f "${BACKUP_DIR}/restore.sh" ]]; then
    printf '#!/usr/bin/env bash\n# Undoes what medisoft-speed.sh changed on %s. Then restart: apache2, php-fpm, mysql/mariadb.\nset -e\n' "${STAMP}" > "${BACKUP_DIR}/restore.sh"
    chmod +x "${BACKUP_DIR}/restore.sh"
  fi
}
backup() {   # backup <file>: copy once into the backup folder (same full path); restore.sh copies it back
  local f="$1"
  [[ -e "$f" ]] || return 0
  undo_script
  [[ -e "${BACKUP_DIR}${f}" ]] && return 0
  mkdir -p "${BACKUP_DIR}$(dirname "$f")"
  cp -a "$f" "${BACKUP_DIR}${f}"
  printf 'cp -a %q %q\n' "${BACKUP_DIR}${f}" "$f" >> "${BACKUP_DIR}/restore.sh"
}
created() {  # created <file>: a file this script adds; restore.sh removes it
  undo_script
  printf 'rm -f %q\n' "$1" >> "${BACKUP_DIR}/restore.sh"
}

RAM_MB=$(awk '/MemTotal/ {printf "%d", $2/1024}' /proc/meminfo)
AVAIL_MB=$(awk '/MemAvailable/ {printf "%d", $2/1024}' /proc/meminfo)
CPUS=$(nproc 2>/dev/null || echo 1)

echo "Medisoft speed check - $(date '+%Y-%m-%d %H:%M')  ($([[ $AUTO -eq 1 ]] && echo 'automatic run' || { [[ $APPLY -eq 1 ]] && echo 'APPLY mode: changes will be made' || echo 'check only: nothing is changed'; }))"
echo "Medisoft folder: ${MEDISOFT_DIR}"
echo "Machine: $(. /etc/os-release 2>/dev/null; echo "${PRETTY_NAME:-Linux}"), ${CPUS} CPU, ${RAM_MB} MB RAM"

# --------------------------------------------------------------------------------------------------------------------
head1 "1. The machine"
if (( AVAIL_MB < 500 )); then c_warn "only ${AVAIL_MB} MB of memory available: close programs or add RAM (everything slows when it runs out)"
else c_ok "${AVAIL_MB} MB of memory available"; fi
SEEN_FS=" "
for mnt in / "${MEDISOFT_DIR}" /var/lib/mysql; do
  [[ -e "$mnt" ]] || continue
  read -r fs avail pct <<<"$(df -Pm "$mnt" 2>/dev/null | awk 'NR==2 {gsub("%","",$5); print $1, $4, $5}')"
  [[ -z "${fs:-}" || "$SEEN_FS" == *" $fs "* ]] && continue      # same disk already reported
  SEEN_FS="${SEEN_FS}${fs} "
  if (( avail < 5120 || pct > 90 )); then c_warn "disk of ${mnt}: only ${avail} MB free (${pct}% used) - free space: a full disk freezes the server"
  else c_ok "disk of ${mnt}: ${avail} MB free (${pct}% used)"; fi
done

# --------------------------------------------------------------------------------------------------------------------
head1 "2. Apache"
if ! command -v apache2ctl >/dev/null 2>&1; then
  c_warn "Apache (apache2) is not installed here. With nginx, see tools/ubuntu/README.md."
  APACHE=0
else
  APACHE=1
  MODS="$(apache2ctl -M 2>/dev/null)"
  MPM="$(grep -oE 'mpm_[a-z]+_module' <<<"$MODS" | head -1)"
  if grep -qE 'php[0-9.]*_module' <<<"$MODS"; then PHPMODE="mod_php"
  elif grep -q 'proxy_fcgi_module' <<<"$MODS"; then PHPMODE="fpm"
  else PHPMODE="unknown"; fi
  info "MPM: ${MPM:-?}   PHP runs as: ${PHPMODE}"

  # modules
  NEED_MODS=""
  for m in rewrite headers deflate filter env; do
    grep -q "^ *${m}_module" <<<"$MODS" || NEED_MODS="${NEED_MODS} ${m}"
  done
  if [[ -z "$NEED_MODS" ]]; then c_ok "modules rewrite, headers, deflate, filter, env are on"
  elif [[ $APPLY -eq 1 ]]; then
    # shellcheck disable=SC2086
    a2enmod -q $NEED_MODS >/dev/null && c_did "enabled Apache modules:${NEED_MODS}" && RESTART_APACHE=1
  else c_todo "enable Apache modules:${NEED_MODS}"; fi

  # .htaccess allowed for the Medisoft folder + keep-alive + workers: one config file of our own
  CONF=/etc/apache2/conf-available/medisoft.conf
  WORKERS=150
  if [[ "$MPM" == "mpm_prefork_module" ]]; then
    WORKERS=$(( RAM_MB / 2 / 60 )); (( WORKERS < 20 )) && WORKERS=20; (( WORKERS > 150 )) && WORKERS=150
  fi
  WANT_CONF="# Medisoft (written by tools/ubuntu/medisoft-speed.sh, ${STAMP}). Safe to edit; the script rewrites it only if it differs.
# Medisoft's .htaccess carries the session speed-up, browser caching, compression and the retired-pages safety net:
# Apache must read it (Ubuntu's default for /var/www is AllowOverride None).
<Directory \"${MEDISOFT_DIR}\">
    AllowOverride All
    Options -Indexes +FollowSymLinks
    Require all granted
</Directory>
# One connection carries many requests (opening a patient fires ~45 of them).
KeepAlive On
MaxKeepAliveRequests 500
KeepAliveTimeout 5
<IfModule mpm_prefork_module>
    # PHP as an Apache module: one process per request at a time; sized for ${RAM_MB} MB RAM (~60 MB each, half the RAM)
    MaxRequestWorkers ${WORKERS}
</IfModule>"
  # compare ignoring the first (dated) line
  if [[ -f "$CONF" ]] && diff -q <(tail -n +2 "$CONF") <(tail -n +2 <<<"$WANT_CONF") >/dev/null 2>&1 && [[ -e /etc/apache2/conf-enabled/medisoft.conf ]]; then
    c_ok "Apache reads Medisoft's .htaccess (AllowOverride All), keep-alive on (conf-available/medisoft.conf)"
  elif [[ $APPLY -eq 1 ]]; then
    if [[ -f "$CONF" ]]; then backup "$CONF"; else created "$CONF"; fi
    printf '%s\n' "$WANT_CONF" > "$CONF"
    a2enconf -q medisoft >/dev/null
    c_did "wrote ${CONF} (AllowOverride All for Medisoft, keep-alive$([[ "$MPM" == "mpm_prefork_module" ]] && echo ", MaxRequestWorkers ${WORKERS}")) and enabled it"
    RESTART_APACHE=1
  else
    c_todo "let Apache read Medisoft's .htaccess and keep connections alive (writes ${CONF})"
  fi
fi

# --------------------------------------------------------------------------------------------------------------------
head1 "3. PHP"
PHPV="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;' 2>/dev/null)"
if [[ -z "$PHPV" ]]; then
  c_warn "php (CLI) not found: install php${PHPV:-8.1}-cli so Medisoft's setup commands can run"
  PHPV="$(ls /etc/php 2>/dev/null | sort -V | tail -1)"
fi
info "PHP ${PHPV:-?}"
SAPIS=""
[[ -d "/etc/php/${PHPV}/apache2" ]] && SAPIS="${SAPIS} apache2"
[[ -d "/etc/php/${PHPV}/fpm" ]] && SAPIS="${SAPIS} fpm"

# OPcache extension present?
if ! ls "/etc/php/${PHPV}/mods-available/opcache.ini" >/dev/null 2>&1; then
  if [[ $APPLY -eq 1 && $AUTO -eq 0 ]]; then
    DEBIAN_FRONTEND=noninteractive apt-get install -y -q "php${PHPV}-opcache" >/dev/null 2>&1 \
      && c_did "installed php${PHPV}-opcache" || c_warn "could not install php${PHPV}-opcache (no internet?): apt install php${PHPV}-opcache"
  else c_todo "install OPcache: apt install php${PHPV}-opcache"; fi
fi

INI="/etc/php/${PHPV}/mods-available/medisoft.ini"
WANT_INI="; priority=99
; Medisoft (tools/ubuntu/medisoft-speed.sh). Compiled PHP is kept in memory; files are still re-checked every 2 s,
; so an update (git pull) is picked up without a restart.
opcache.enable=1
opcache.memory_consumption=192
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=20000
opcache.validate_timestamps=1
opcache.revalidate_freq=2
realpath_cache_size=4096K
realpath_cache_ttl=600"
if [[ -f "$INI" ]] && [[ "$(cat "$INI")" == "$WANT_INI" ]]; then c_ok "OPcache settings in place (${INI})"
elif [[ $APPLY -eq 1 ]]; then
  if [[ -f "$INI" ]]; then backup "$INI"; else created "$INI"; fi
  printf '%s\n' "$WANT_INI" > "$INI"; c_did "wrote ${INI}"
else c_todo "turn on OPcache with Medisoft's settings (writes ${INI})"; fi
for s in $SAPIS; do
  if [[ -e "/etc/php/${PHPV}/${s}/conf.d/99-medisoft.ini" ]]; then c_ok "OPcache settings active for PHP ${s}"
  elif [[ $APPLY -eq 1 ]]; then
    phpenmod -v "$PHPV" -s "$s" medisoft && created "/etc/php/${PHPV}/${s}/conf.d/99-medisoft.ini" && c_did "OPcache settings enabled for PHP ${s}"
    [[ "$s" == "apache2" ]] && RESTART_APACHE=1
    [[ "$s" == "fpm" ]] && RESTART_FPM="php${PHPV}-fpm"
  else c_todo "enable them for PHP ${s} (phpenmod -v ${PHPV} -s ${s} medisoft)"; fi
done

# PHP-FPM workers
POOL="/etc/php/${PHPV}/fpm/pool.d/www.conf"
if [[ -f "$POOL" ]] && { [[ "${PHPMODE:-}" == "fpm" ]] || systemctl is-active -q "php${PHPV}-fpm" 2>/dev/null; }; then
  CHILDREN=$(( RAM_MB / 2 / 50 )); (( CHILDREN < 12 )) && CHILDREN=12; (( CHILDREN > 80 )) && CHILDREN=80
  START=$(( CHILDREN / 4 )); (( START < 4 )) && START=4
  MINSP=$(( START / 2 )); (( MINSP < 2 )) && MINSP=2
  MAXSP=$(( START * 2 ))
  CUR="$(grep -E '^\s*pm\.max_children\s*=' "$POOL" | tail -1 | grep -oE '[0-9]+')"
  info "PHP-FPM pool www: pm.max_children = ${CUR:-?} (want ${CHILDREN} for ${RAM_MB} MB RAM, ~50 MB each, half the RAM)"
  if [[ -n "$CUR" ]] && (( CUR >= CHILDREN )); then c_ok "PHP-FPM has enough workers (${CUR})"
  elif [[ $APPLY -eq 1 ]]; then
    backup "$POOL"
    setkv() { # setkv key value: replace an active or commented line, or append
      if grep -qE "^\s*;?\s*$1\s*=" "$POOL"; then sed -i -E "0,/^\s*;?\s*${1//./\\.}\s*=.*/s//$1 = $2/" "$POOL"; else printf '%s = %s\n' "$1" "$2" >> "$POOL"; fi
    }
    setkv pm dynamic; setkv pm.max_children "$CHILDREN"; setkv pm.start_servers "$START"
    setkv pm.min_spare_servers "$MINSP"; setkv pm.max_spare_servers "$MAXSP"; setkv pm.max_requests 500
    if "php-fpm${PHPV}" -t >/dev/null 2>&1; then
      c_did "PHP-FPM workers: max ${CHILDREN}, start ${START}, spare ${MINSP}-${MAXSP} (${POOL})"; RESTART_FPM="php${PHPV}-fpm"
    else
      cp -a "${BACKUP_DIR}${POOL}" "$POOL"; c_warn "php-fpm${PHPV} -t refused the new pool settings: put back as it was"
    fi
  else c_todo "raise PHP-FPM workers from ${CUR:-?} to ${CHILDREN} (Open care fires ~45 requests at once)"; fi
elif [[ "${PHPMODE:-}" == "fpm" ]]; then c_warn "PHP-FPM is used but ${POOL} was not found: check pm.max_children by hand (>= 12)"
fi

# --------------------------------------------------------------------------------------------------------------------
head1 "4. MySQL / MariaDB"
DBVER="$( (mysqld --version 2>/dev/null || mariadbd --version 2>/dev/null) | head -1)"
if [[ -z "$DBVER" ]]; then
  c_ok "no database server on this machine (Medisoft's database is elsewhere): nothing to do here"
else
  info "$DBVER"
  if grep -qi mariadb <<<"$DBVER"; then DBDIR=/etc/mysql/mariadb.conf.d; DBSVC=mariadb; else DBDIR=/etc/mysql/mysql.conf.d; DBSVC=mysql; fi
  [[ -d "$DBDIR" ]] || DBDIR=/etc/mysql/conf.d
  POOLMB=$(( RAM_MB / 4 )); (( POOLMB < 256 )) && POOLMB=256; (( POOLMB > 4096 )) && POOLMB=4096
  (( POOLMB > RAM_MB - 1536 )) && POOLMB=$(( RAM_MB > 2048 ? RAM_MB - 1536 : 256 ))
  DBCNF="${DBDIR}/zz-medisoft.cnf"
  WANT_CNF="# Medisoft (tools/ubuntu/medisoft-speed.sh): memory for the database, sized for ${RAM_MB} MB RAM.
# The default (128 MB) is far smaller than a facility's database, so most reads went to the disk.
[mysqld]
innodb_buffer_pool_size = ${POOLMB}M
innodb_log_buffer_size = 16M"
  CURPOOL="$(mysql -NBe 'SELECT @@innodb_buffer_pool_size DIV 1048576' 2>/dev/null)"
  [[ -n "$CURPOOL" ]] && info "innodb_buffer_pool_size now: ${CURPOOL} MB (want ${POOLMB} MB)"
  if [[ -f "$DBCNF" ]] && [[ "$(cat "$DBCNF")" == "$WANT_CNF" ]]; then c_ok "database memory set (${DBCNF})"
  elif [[ -n "$CURPOOL" ]] && (( CURPOOL >= POOLMB )); then c_ok "database memory already ${CURPOOL} MB"
  elif [[ $APPLY -eq 1 ]]; then
    if [[ -f "$DBCNF" ]]; then backup "$DBCNF"; else created "$DBCNF"; fi
    printf '%s\n' "$WANT_CNF" > "$DBCNF"; c_did "wrote ${DBCNF} (innodb_buffer_pool_size ${POOLMB}M)"; RESTART_DB=1
  else c_todo "give the database ${POOLMB} MB of memory (writes ${DBCNF}; one restart of ${DBSVC})"; fi
fi

# --------------------------------------------------------------------------------------------------------------------
head1 "5. Medisoft's own files"
WEBUSER="$(ps -eo user,comm 2>/dev/null | awk '$2 ~ /apache2|php-fpm/ && $1 != "root" {print $1; exit}')"; WEBUSER="${WEBUSER:-www-data}"
info "web server user: ${WEBUSER}"
if command -v php >/dev/null 2>&1; then
  # read-only comparison first; Medisoft's own setup function writes the block only in --apply
  OUT="$(cd "$MEDISOFT_DIR" && php -r 'require "config/session_nolock_setup.php"; $b = medisoft_session_nolock_block();
        $c = (string) @file_get_contents(".htaccess");
        echo $b === null ? "skipped" : (strpos(str_replace("\r\n", "\n", $c), str_replace("\r\n", "\n", $b)) !== false ? "ok" : "differs");' 2>&1)"
  if [[ "$OUT" == "ok" ]]; then c_ok ".htaccess carries this machine's session speed-up (Apache module and PHP-FPM)"
  elif [[ "$OUT" == "differs" && $APPLY -eq 1 ]]; then
    backup "${MEDISOFT_DIR}/.htaccess"
    R="$(cd "$MEDISOFT_DIR" && php config/session_nolock_setup.php 2>&1)"
    [[ $? -eq 0 ]] && c_did ".htaccess session speed-up set for this machine (only Medisoft's own block): ${R}" || c_warn "$R"
  elif [[ "$OUT" == "differs" ]]; then c_todo "write this machine's session speed-up into .htaccess (php config/session_nolock_setup.php)"
  else c_warn "session speed-up not set (${OUT}): config/session_nolock.php missing?"; fi
fi
for p in "${MEDISOFT_DIR}/.htaccess" "${MEDISOFT_DIR}/db/migrations"; do
  [[ -e "$p" ]] || continue
  if sudo -u "$WEBUSER" test -w "$p"; then c_ok "${p#"${MEDISOFT_DIR}"/} writable by ${WEBUSER}"
  elif [[ $APPLY -eq 1 ]]; then
    chgrp -R "$WEBUSER" "$p" && chmod -R g+w "$p" && c_did "${p#"${MEDISOFT_DIR}"/}: group ${WEBUSER}, group-writable"
  else c_todo "${p#"${MEDISOFT_DIR}"/} must be writable by ${WEBUSER} (chgrp -R ${WEBUSER}, chmod -R g+w)"; fi
done
if ! sudo -u "$WEBUSER" test -w "${MEDISOFT_DIR}/app"; then
  info "note: the retired-pages safety net moves a page back when it is opened; that needs the folders writable by ${WEBUSER}."
  info "      If a retired page is needed and the move is refused, move it back by hand (see _retired/*/MANIFEST.txt)."
fi

# --------------------------------------------------------------------------------------------------------------------
if [[ $APPLY -eq 1 ]]; then
  head1 "6. Restarting what changed"
  if [[ $RESTART_APACHE -eq 1 && $APACHE -eq 1 ]]; then
    if apache2ctl -t >/dev/null 2>&1; then systemctl reload apache2 2>/dev/null || systemctl restart apache2; c_did "Apache reloaded"
    else
      c_warn "apache2ctl -t failed - the new Apache settings are taken back:"; apache2ctl -t 2>&1 | sed 's/^/        /'
      a2disconf -q medisoft >/dev/null 2>&1; apache2ctl -t >/dev/null 2>&1 && systemctl reload apache2
    fi
  fi
  if [[ -n "$RESTART_FPM" ]]; then   # graceful: running requests finish, new workers read the new settings
    systemctl reload "$RESTART_FPM" 2>/dev/null || systemctl restart "$RESTART_FPM"; c_did "${RESTART_FPM} reloaded"
  fi
  if [[ $RESTART_DB -eq 1 && $AUTO -eq 1 ]]; then
    # never restart the database during the day from an automatic run: once, at 02:30
    if systemctl list-timers --all 2>/dev/null | grep -q medisoft-db-restart; then c_ok "${DBSVC} restart already scheduled for 02:30"
    elif systemd-run --quiet --unit=medisoft-db-restart --on-calendar='*-*-* 02:30:00' --timer-property=Persistent=false /bin/systemctl restart "$DBSVC"; then
      c_did "${DBSVC} restart scheduled for 02:30 tonight (the new memory setting takes effect then)"
    else c_warn "could not schedule the ${DBSVC} restart: it takes effect at the next reboot"; fi
  elif [[ $RESTART_DB -eq 1 ]]; then
    if systemctl restart "$DBSVC"; then c_did "${DBSVC} restarted"
    else c_warn "${DBSVC} did not start with the new memory setting - taken back"; rm -f "$DBCNF"; systemctl restart "$DBSVC"; fi
  fi
fi

# --------------------------------------------------------------------------------------------------------------------
head1 "Check from this machine"
DOCROOT="$(apache2ctl -S 2>/dev/null | awk -F'"' '/Main DocumentRoot/ {print $2}')"; DOCROOT="${DOCROOT:-/var/www/html}"
if [[ $APACHE -eq 1 && "$MEDISOFT_DIR" == "$DOCROOT"/* ]] && command -v curl >/dev/null 2>&1; then
  URL="http://localhost/${MEDISOFT_DIR#"$DOCROOT"/}"
  T="$(curl -s -o /dev/null -w '%{http_code} in %{time_total}s' "${URL}/login.php")"; info "login page: ${T}"
  ENC="$(curl -s -o /dev/null -D - -H 'Accept-Encoding: gzip' "${URL}/login.php" | grep -i '^content-encoding' | tr -d '\r')"
  [[ -n "$ENC" ]] && c_ok "pages leave the server compressed (${ENC#*: })" || info "pages are not compressed yet (needs the Apache changes above)"
else
  info "(Medisoft is not under ${DOCROOT}: open it in a browser to check)"
fi

echo
if [[ $APPLY -eq 1 ]]; then
  echo "Done: ${CHANGED} change(s), ${WARN} warning(s)."
  [[ -d "$BACKUP_DIR" ]] && echo "Backups and an undo script: ${BACKUP_DIR}/restore.sh  (then: systemctl restart apache2 php${PHPV}-fpm ${DBSVC:-mysql})"
  if [[ $AUTO -eq 0 ]]; then
    if systemctl is-enabled -q medisoft-speed.path 2>/dev/null; then echo "Automatic runs: on (each sign-in, at most every 12 h, and at boot)."
    else echo "To run this by itself from now on (sign-ins and boot):  sudo bash $0 --install-auto"; fi
  fi
else
  echo "Check only: ${TODO} thing(s) to fix, ${WARN} warning(s). Nothing was changed."
  (( TODO > 0 )) && echo "To make the changes:  sudo bash $0 --apply"
fi
exit 0
