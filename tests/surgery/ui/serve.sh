#!/bin/bash
# Serves a COPY of the working tree with `php -S` against the scratch DB <dev>_sgtest, for run_ui.js.
# The copy's config/database_config.php is rewritten to the scratch DB; the real tree and the dev DB are not touched.
# A test-only router (in the copy) signs every request in as SG_ROLE (nurse by default); SG_ROLE=anon = no session.
# Usage: tests/surgery/ui/serve.sh <port> [role]      env SG_TREE = where the copy goes (default: $TMPDIR/sg-tree)
set -e
HERE="$(cd "$(dirname "$0")" && pwd)"; ROOT="$(cd "$HERE/../../.." && pwd)"
PORT="${1:-8199}"; ROLE="${2:-nurse}"; TREE="${SG_TREE:-${TMPDIR:-/tmp}/sg-tree}"
mkdir -p "$TREE"
rsync -a --delete --exclude .git --exclude hivcare --exclude 'fiche*' --exclude form_musa --exclude register-pdf --exclude tcpdf \
  --exclude scrape_login --exclude images --exclude hearts360 --exclude '*.zip' --exclude '*.sql' --exclude 'Claude outputs' \
  --exclude PHPOffice --exclude '__sg_router.php' "$ROOT/" "$TREE/"
php -r '$f = $argv[1]; $c = include $f; $c["current_database"] = $c["current_database"] . "_sgtest"; $c["previous_database"] = $c["current_database"];
        if (!preg_match("/_sgtest$/", $c["current_database"])) exit(2); file_put_contents($f, "<?php\nreturn " . var_export($c, true) . ";\n");' "$TREE/config/database_config.php"
mkdir -p "$TREE/.sessions"
cat > "$TREE/__sg_router.php" <<'PHP'
<?php
// TEST ONLY (scratch copy): sign the request in as SG_ROLE so the real pages and endpoints run as that post.
$role = getenv('SG_ROLE') ?: 'nurse';
if ($role !== 'anon') {
    session_start();
    $_SESSION['valid_user'] = 'sgtest'; $_SESSION['user_id'] = 7; $_SESSION['name'] = 'Surgery Test'; $_SESSION['post'] = $role; $_SESSION['timeout'] = time();
    session_write_close();
}
return false;
PHP
cd "$TREE"
echo "serving $TREE on 127.0.0.1:$PORT as $ROLE (db $(php -r '$c = include "config/database_config.php"; echo $c["current_database"];'))"
exec env SG_ROLE="$ROLE" PHP_CLI_SERVER_WORKERS=6 php -d session.save_path="$TREE/.sessions" -d display_errors=0 -d log_errors=1 \
  -d error_log="$TREE/.sessions/php-$PORT.log" -S "127.0.0.1:$PORT" __sg_router.php
