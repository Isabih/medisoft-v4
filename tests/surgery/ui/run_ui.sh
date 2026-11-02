#!/bin/bash
# Surgery UI test, end to end: serves a copy of the tree on the scratch DB as a nurse (8199) and as a manager (8198),
# runs run_ui.js in headless Chromium (Playwright), stops the servers. Needs tests/surgery/make_scratch_db.php first.
# env: PW = path to playwright-core (npm install playwright-core), CHROME = chromium binary, SG_TREE / SG_SHOTS (optional).
set -e
HERE="$(cd "$(dirname "$0")" && pwd)"
: "${PW:?set PW to the playwright-core package directory}"; : "${CHROME:?set CHROME to a Chromium binary}"
"$HERE/serve.sh" 8199 nurse > /dev/null 2>&1 & N=$!
sleep 20; "$HERE/serve.sh" 8198 manager > /dev/null 2>&1 & M=$!
trap 'kill $N $M 2>/dev/null; pkill -f "php .* -S 127.0.0.1:819[89]" 2>/dev/null || true' EXIT
sleep 15
env -u TMPDIR PW="$PW" CHROME="$CHROME" node "$HERE/run_ui.js"   # Chromium's socket path must stay short: not under a long TMPDIR
