#!/usr/bin/env bash
# =============================================================================
#  hearts360-integrate.sh - integrate the HEARTS360 NCD module into a centre's
#  Medisoft database on Ubuntu, in one command. Added 2026-09-23.
#
#    sudo bash hearts360-integrate.sh              check, then integrate (asks once)
#    sudo bash hearts360-integrate.sh --yes        no questions (also installs the nightly job)
#         bash hearts360-integrate.sh --check      read-only: report only, change nothing
#
#  Options:  --root /path/to/medisoft   (default: found from this script's place)
#            --url  http://localhost/hie/medisoft   (default: worked out from the folder)
#            --no-cron                  do not install the nightly job
#
#  What it does, in order, stopping at the first real problem:
#    1. PHP, extensions, Apache, the module folder
#    2. file permissions for the web user (backups, logs)
#    3. Apache really refuses includes/, config/, db/backups/ (Ubuntu's default
#       AllowOverride None ignores .htaccess - backups with patient data would be
#       downloadable); installs a small Apache conf when it does not
#    4. database doctor (bin/ubuntu/doctor.php): account, privileges, table-name case
#    5. preflight -> backup -> apply migrations (importing hearts360_v2 if present)
#       -> self-test, through the module's own db/ pages on localhost
#    6. nightly job in /etc/cron.d, and one run now so the vitals snapshot exists
#  Everything the database side does is what the NCDs Deployment page does on
#  Windows; the same guard, the same ledger, the same checks.
# =============================================================================
set -uo pipefail

SELF_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT=""; URL=""; CHECK=0; YES=0; CRON=1
while [ $# -gt 0 ]; do
  case "$1" in
    --root) ROOT="$2"; shift 2 ;;
    --url) URL="${2%/}"; shift 2 ;;
    --check) CHECK=1; shift ;;
    --yes|-y) YES=1; shift ;;
    --no-cron) CRON=0; shift ;;
    -h|--help) sed -n '2,30p' "$0"; exit 0 ;;
    *) echo "unknown option $1 (try --help)"; exit 2 ;;
  esac
done

if [ -t 1 ]; then G=$'\e[32m'; Y=$'\e[33m'; R=$'\e[31m'; C=$'\e[36m'; B=$'\e[1m'; N=$'\e[0m'; else G=; Y=; R=; C=; B=; N=; fi
pass() { echo "  ${G}PASS${N}  $*"; }
warn() { echo "  ${Y}WARN${N}  $*"; WARNS=$((WARNS+1)); }
fail() { echo "  ${R}FAIL${N}  $*"; FAILS=$((FAILS+1)); }
info() { echo "  ${C}INFO${N}  $*"; }
step() { echo; echo "${B}$*${N}"; }
stop() { echo; echo "${R}${B}STOPPED:${N} $*"; echo "Nothing after this point was changed. Fix the line above and run the script again."; exit 1; }
FAILS=0; WARNS=0

# ---------------------------------------------------------------- locations
if [ -z "$ROOT" ]; then ROOT="$(cd "$SELF_DIR/../../.." && pwd)"; fi
ROOT="${ROOT%/}"; MOD="$ROOT/hearts360"
[ -f "$MOD/db/migrate.php" ] || { echo "No HEARTS360 module at $MOD (db/migrate.php missing). Use --root /path/to/medisoft"; exit 2; }

if [[ "$ROOT" == /opt/lampp/* ]] && [ -x /opt/lampp/bin/php ]; then PHP=/opt/lampp/bin/php; LAMPP=1; else PHP="$(command -v php || true)"; LAMPP=0; fi
if [ -z "$URL" ]; then
  case "$ROOT" in
    /opt/lampp/htdocs/*) URL="http://localhost/${ROOT#/opt/lampp/htdocs/}" ;;
    /var/www/html/*)     URL="http://localhost/${ROOT#/var/www/html/}" ;;
    /var/www/*)          URL="http://localhost/${ROOT#/var/www/}" ;;
    *)                   URL="http://localhost/hie/medisoft" ;;
  esac
fi
case "$URL" in http://localhost*|http://127.0.0.1*) ;; *) echo "--url must be on localhost: the db/ pages only answer requests from this machine"; exit 2 ;; esac
DB="$URL/hearts360/db"
if [ "$LAMPP" = 1 ]; then WEB_USER=daemon
else WEB_USER="$(ps -o user= -C apache2,httpd 2>/dev/null | grep -v '^root$' | head -n1)"; WEB_USER="${WEB_USER:-www-data}"; fi

echo "${B}HEARTS360 integration - Ubuntu${N}"
info "Medisoft $ROOT  ->  $URL"
info "PHP ${PHP:-not found} - web user $WEB_USER - mode: $([ $CHECK = 1 ] && echo 'check only (read-only)' || echo integrate)"
if [ "$CHECK" = 0 ] && [ "$(id -u)" -ne 0 ]; then echo "Run with sudo (it fixes permissions and installs the nightly job), or add --check for a read-only report."; exit 2; fi
as_web() { if [ "$(id -u)" -eq 0 ]; then sudo -u "$WEB_USER" "$@"; else "$@"; fi; }
jq_php() { "$PHP" -r '$j=json_decode(stream_get_contents(STDIN),true); if(!is_array($j)){exit(3);} '"$1"; }
http() { curl -sS --max-time "${2:-120}" -w '\n%{http_code}' "$1" 2>&1; }

# ------------------------------------------------------------ 1. software
step "1. Software and module folder"
command -v curl >/dev/null || stop "curl is not installed:  sudo apt install curl"
[ -n "$PHP" ] || stop "PHP is not installed:  sudo apt install php php-cli php-mysql php-mbstring php-curl php-zip php-xml libapache2-mod-php"
"$PHP" -r 'exit(version_compare(PHP_VERSION,"8.0.0",">=")?0:1);' && pass "PHP $("$PHP" -r 'echo PHP_VERSION;')" || fail "PHP $("$PHP" -r 'echo PHP_VERSION;') - the module needs PHP 8"
code=$(curl -s -o /dev/null -w '%{http_code}' --max-time 10 "$URL/login.php")
case "$code" in 200|301|302) pass "Apache answers at $URL/login.php ($code)" ;;
  000) stop "nothing answers at $URL - is Apache running?  sudo systemctl start apache2   (XAMPP: sudo /opt/lampp/lampp start)" ;;
  *) stop "$URL/login.php answered $code - is Medisoft really at $ROOT? Use --url / --root" ;; esac
# Apache's PHP is a separate install from the command-line PHP on Ubuntu (often another version).
resp=$(http "$URL/hearts360/db/webcheck.php" 20); code="${resp##*$'\n'}"; body="${resp%$'\n'*}"
if [ "$code" = 200 ]; then
  WEB_PHP=$(echo "$body" | jq_php 'echo $j["minor"];')
  WEB_MISSING=$(echo "$body" | jq_php 'echo implode(" ", $j["missing"]);')
  CLI_PHP=$("$PHP" -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')
  if [ -z "$WEB_MISSING" ]; then pass "Apache runs PHP $WEB_PHP with pdo_mysql, mysqli, mbstring, curl, zip, dom"
  else
    pkgs=""; for e in $WEB_MISSING; do case "$e" in pdo_mysql|mysqli) p=mysql ;; dom) p=xml ;; json|session) p="" ;; *) p=$e ;; esac; [ -n "$p" ] && [[ " $pkgs " != *" php$WEB_PHP-$p "* ]] && pkgs="$pkgs php$WEB_PHP-$p"; done
    fail "Apache's PHP $WEB_PHP lacks: $WEB_MISSING - every module page fails with 'Call to undefined function ...'"
    echo "        fix: sudo apt install$pkgs && sudo systemctl restart apache2"
  fi
  [ "$WEB_PHP" = "$CLI_PHP" ] || warn "Apache runs PHP $WEB_PHP but the command line runs PHP $CLI_PHP ($PHP) - the nightly job uses the command-line one; both need the extensions"
elif [ "$code" = 404 ]; then fail "hearts360/db/webcheck.php missing - copy the fixed hearts360 folder first."
else warn "could not ask Apache which PHP it runs (HTTP $code)"; fi
for f in includes/db_link.php link.php index.html sso_bridge.php api bin; do [ -e "$MOD/$f" ] || fail "module file missing: hearts360/$f"; done
[ -f "$MOD/db/local-override.php" ] && fail "hearts360/db/local-override.php points the module at another database - delete it: rm $MOD/db/local-override.php"
[ -f "$MOD/.env" ] && warn "hearts360/.env should not be here (it is ignored, but remove it)"
ls "$MOD"/db/_cleanup_*.php >/dev/null 2>&1 && warn "one-off scripts in hearts360/db/_cleanup_*.php - remove them: rm $MOD/db/_cleanup_*.php"
grep -q "ncd_schema_migrations" "$MOD/includes/ms_vitals.php" 2>/dev/null \
  && pass "includes/ms_vitals.php has the 2026-09-22 fix (no snapshot tables before the install)" \
  || fail "includes/ms_vitals.php is the old version - it creates 3 ncd_ms_vitals tables that then block the migration. Copy the fixed hearts360 folder first."
grep -q "self-provisioned snapshot" "$MOD/db/migrate.php" 2>/dev/null \
  && pass "db/migrate.php has the 2026-09-22 fix (drops empty snapshot tables left by an earlier attempt)" \
  || fail "db/migrate.php is the old version - copy the fixed hearts360 folder first."
[ -f "$MOD/db/preflight.php" ] || fail "db/preflight.php missing - copy the fixed hearts360 folder first."
[ $FAILS -eq 0 ] || stop "$FAILS problem(s) with the software or the folder."

# ------------------------------------------------------------ 2. permissions
step "2. Permissions for $WEB_USER"
if [ "$CHECK" = 1 ]; then
  for d in db/backups bin api; do
    [ -d "$MOD/$d" ] && { as_web test -w "$MOD/$d" 2>/dev/null && pass "hearts360/$d writable" || warn "hearts360/$d not writable by $WEB_USER (fixed when run with sudo)"; }
  done
else
  mkdir -p "$MOD/db/backups" "$MOD/db/logs"
  printf 'Require all denied\n' > "$MOD/db/logs/.htaccess"
  # files copied through Windows can carry CRLF line endings; bash and Apache configs need LF
  sed -i 's/\r$//' "$MOD"/bin/*.sh "$SELF_DIR"/*.sh "$SELF_DIR"/*.conf 2>/dev/null
  printf 'Require all denied\n' > "$MOD/db/backups/.htaccess"
  touch "$MOD/bin/recompute_status.log" "$MOD/api/sync.log"
  chown -R "$WEB_USER" "$MOD/db/backups" "$MOD/db/logs" && chmod 750 "$MOD/db/backups" "$MOD/db/logs"
  chown "$WEB_USER" "$MOD/bin/recompute_status.log" "$MOD/api/sync.log" "$MOD/api"
  [ -d "$MOD/_bundle" ] && chown -R "$WEB_USER" "$MOD/_bundle"
  chmod +x "$MOD"/bin/*.sh "$SELF_DIR"/*.sh 2>/dev/null
  pass "db/backups/, db/logs/, bin/recompute_status.log, api/sync.log owned by $WEB_USER"
fi

# ------------------------------------------------------------ 3. Apache guard
step "3. Private folders are not served"
leak=0
for p in includes/db_link.php config/database.php bin/recompute_status.php; do
  code=$(curl -s -o /dev/null -w '%{http_code}' --max-time 10 "$URL/hearts360/$p")
  if [ "$code" = 403 ] || [ "$code" = 404 ]; then pass "hearts360/$p -> $code"; else warn "hearts360/$p -> $code (should be 403)"; leak=1; fi
done
if [ $leak = 1 ]; then
  if [ "$CHECK" = 1 ]; then warn "Apache is ignoring the module's .htaccess files (AllowOverride None). Run with sudo to install the guard."
  elif [ "$LAMPP" = 1 ]; then warn "XAMPP ignores .htaccess here - set AllowOverride All for htdocs in /opt/lampp/etc/httpd.conf and restart: sudo /opt/lampp/lampp restart"
  else
    sed "s#@MODULE@#$MOD#g" "$SELF_DIR/hearts360-apache.conf" > /etc/apache2/conf-available/hearts360.conf
    a2enconf -q hearts360 >/dev/null
    if apache2ctl configtest >/dev/null 2>&1; then
      { systemctl reload apache2 2>/dev/null || service apache2 reload >/dev/null 2>&1 || apache2ctl graceful; } && pass "installed /etc/apache2/conf-available/hearts360.conf and reloaded Apache"
    else a2disconf -q hearts360 >/dev/null; stop "Apache rejected the guard config - see: sudo apache2ctl configtest"; fi
    sleep 1
    code=$(curl -s -o /dev/null -w '%{http_code}' --max-time 10 "$URL/hearts360/includes/db_link.php")
    [ "$code" = 403 ] && pass "hearts360/includes/db_link.php -> 403 now" || stop "hearts360/includes/ still answers $code after the guard - check Apache's config by hand"
  fi
fi

# ------------------------------------------------------------ 4. database doctor
step "4. Database"
as_web "$PHP" "$SELF_DIR/doctor.php" | sed 's/^/  /'
[ "${PIPESTATUS[0]}" -eq 0 ] || stop "the database is not ready - the fix is printed under each FAIL line."

# ------------------------------------------------------------ 5. integration
step "5. Integration"
resp=$(http "$DB/preflight.php?format=json" 60); code="${resp##*$'\n'}"; body="${resp%$'\n'*}"
[ "$code" = 200 ] || stop "preflight answered HTTP $code: $(echo "$body" | head -c 300)"
echo "$body" | jq_php 'foreach($j["notes"]??[] as $n){echo "  \e[36mINFO\e[0m  $n\n";} foreach($j["blockers"] as $b){echo "  \e[31mFAIL\e[0m  $b\n";}'
ACTION=$(echo "$body" | jq_php 'echo $j["next"]["action"];')
TEXT=$(echo "$body" | jq_php 'echo $j["next"]["text"];')
LEGACY=$(echo "$body" | jq_php 'echo $j["next"]["legacy"]??"";')
LASTBK=$(echo "$body" | jq_php 'echo $j["next"]["backup"]??"";')
DBNAME=$(echo "$body" | jq_php 'echo $j["database"];')
info "database $DBNAME - next: $TEXT"
case "$ACTION" in
  import|fresh|selftest) ;;
  choose) stop "several old stand-alone schemas are on this server; open $DB/migrate.php, choose one, then run: curl '$DB/migrate.php?action=up&legacy=<schema>'" ;;
  *) stop "$TEXT" ;;
esac

if [ "$CHECK" = 1 ]; then
  if [ "$ACTION" = selftest ]; then
    step "6. Every screen's data source (read-only)"
    as_web "$PHP" "$SELF_DIR/probe.php" all | sed 's/^/  /'
    info "a CRASH or DEGRADED line names the error; details: sudo -u $WEB_USER $PHP $SELF_DIR/probe.php <name>"
  fi
  echo; echo "${G}${B}Check finished.${N} $([ $WARNS -gt 0 ] && echo "$WARNS warning(s). ")Run again with sudo (without --check) to integrate."; exit 0
fi

if [ "$ACTION" != selftest ]; then
  if [ "$YES" = 0 ]; then
    read -r -p "  ${B}$TEXT${N} Back up, then change $DBNAME? [y/N] " a
    [[ "$a" =~ ^[YyOo] ]] || { echo "  Nothing changed."; exit 0; }
  fi
  today=$(date +%Y%m%d)
  if [ -n "$LEGACY" ]; then
    if [[ "$LASTBK" == "${LEGACY}_${today}"* ]]; then pass "backup of $LEGACY from today already on disk: $LASTBK"
    else
      info "backing up $LEGACY ..."
      resp=$(http "$DB/backup.php?schema=$LEGACY" 900); body="${resp%$'\n'*}"
      echo "$body" | jq_php 'if(empty($j["ok"])){fwrite(STDERR,"backup failed: ".($j["error"]??"?")."\n");exit(1);} echo "  \e[32mPASS\e[0m  ".$j["file"]." - ".$j["tables"]." tables, ".$j["rows"]." rows\n";' \
        || stop "the backup of $LEGACY did not complete: $(echo "$body" | head -c 300)"
    fi
  else
    info "fresh install - no module tables to back up (take Medisoft's own full backup with MySQL 8's mysqldump)"
  fi
  info "applying migrations$([ -n "$LEGACY" ] && echo " (importing $LEGACY)") ..."
  q="action=up&format=json"; [ -n "$LEGACY" ] && q="$q&legacy=$LEGACY"
  resp=$(http "$DB/migrate.php?$q" 900); code="${resp##*$'\n'}"; body="${resp%$'\n'*}"
  echo "$body" | jq_php 'foreach($j["lines"] as $l){ if($l[0]==="INFO") continue; $c=["FAIL"=>31,"PEND"=>33][$l[0]]??32; echo "  \e[{$c}m".str_pad($l[0],4)."\e[0m  ".$l[1]."\n";} exit(empty($j["ok"])?1:0);' \
    || stop "the migration stopped (HTTP $code) - see the FAIL line above. Its full report: $DB/migrate.php"
fi

info "self-test ..."
resp=$(http "$DB/selftest.php?format=json" 300); body="${resp%$'\n'*}"
echo "$body" | jq_php 'foreach($j["lines"] as $l){ if($l[0]==="PASS") continue; $c=["FAIL"=>31,"WARN"=>33][$l[0]]??36; echo "  \e[{$c}m".str_pad($l[0],4)."\e[0m  ".$l[1]."\n";} $c=$j["counts"]; echo "  ".$c["FAIL"]." FAIL, ".$c["WARN"]." WARN, ".$c["PASS"]." PASS\n"; exit($c["FAIL"]?1:0);'
SELF_OK=$?

step "5b. Every screen's data source (read-only)"
as_web "$PHP" "$SELF_DIR/probe.php" all | sed 's/^/  /'
[ "${PIPESTATUS[0]}" -eq 0 ] || warn "some screens fail on this database - each line above names the error; details: sudo -u $WEB_USER $PHP $SELF_DIR/probe.php <name>"

# ------------------------------------------------------------ 6. nightly job
step "6. Nightly job"
if [ "$CRON" = 1 ]; then
  if [ "$YES" = 1 ] || { read -r -p "  Install the nightly job (every day 01:00) and run it once now? [Y/n] " a; [[ ! "$a" =~ ^[Nn] ]]; }; then
    WEB_USER="$WEB_USER" bash "$MOD/bin/install_daily_task.sh" | sed 's/^/  /'
    info "first run (builds the vitals snapshot - can take a minute on a big centre) ..."
    as_web env PHP_BIN="$PHP" "$MOD/bin/run_recompute.sh"
    tail -n 2 "$MOD/bin/recompute_status.log" | sed 's/^/  /'
  fi
else info "skipped (--no-cron). Later: sudo bash $MOD/bin/install_daily_task.sh"; fi

echo
if [ $SELF_OK -eq 0 ]; then
  echo "${G}${B}Integrated.${N} Next: open $URL/settings/ncd_deployment.php for steps 4-7 (sweep, write test, tile), or sign in as a nurse and open Clinical Services -> NCDs."
else
  echo "${Y}${B}Migrations are in, but the self-test still has failures${N} - listed above. Full report: $DB/selftest.php"; exit 1
fi
