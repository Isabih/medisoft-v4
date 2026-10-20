#!/bin/bash
# Headless UI test of the Eye-care care modal (profile 'eye'): renders the REAL opd/opd-adult.php for an Eye-care
# patient (service 3; read-only on the dev DB), injects stub.js (an in-page fake of the eye endpoints) and drive.js
# (scripted clicks + checks), runs it in headless Chrome and prints the results. Writes only to $OUT (default: a temp dir).
# Usage: tests/eye/ui/run_ui.sh [client_id] [date]     (client must be queued in service 3 on that date)
# Env: CHROME=<browser binary> (default google-chrome), RROOT=<tree to render> (default this repo)
set -e
HERE="$(cd "$(dirname "$0")" && pwd)"; ROOT="${RROOT:-$(cd "$HERE/../../.." && pwd)}"
CID="${1:-19}"; DATE="${2:-$(date +%F)}"; OUT="${OUT:-$(mktemp -d)}"; CHROME="${CHROME:-google-chrome}"
cd "$ROOT"
RROOT="$ROOT" php "$HERE/render.php" opd/opd-adult.php "service=3&client_id=$CID&date=$DATE" > "$OUT/page.html" 2>/dev/null
python3 - "$OUT" "$HERE" "$CID" <<'PY'
import sys; out, here, cid = sys.argv[1:4]
h = open(out + '/page.html').read()
h = h.replace('"clientId":0', '"clientId":' + cid, 1)
h = h.replace('<head>', '<head><base href="http://localhost/hie/medisoft/opd/"><script>' + open(here + '/stub.js').read() + '</script>', 1)
h = h.replace('</body>', '<script>' + open(here + '/drive.js').read() + '</script></body>', 1)
open(out + '/test.html', 'w').write(h)
PY
timeout 120 "$CHROME" --headless=new --disable-gpu --no-sandbox --allow-file-access-from-files --virtual-time-budget=60000 \
  --dump-dom "file://$OUT/test.html" 2>/dev/null > "$OUT/dom.html"
python3 -c "
import re, html, sys
d = open('$OUT/dom.html').read(); m = re.search(r'<pre id=\"__results\">(.*?)</pre>', d, re.S)
print(html.unescape(m.group(1)) if m else 'NO RESULTS (see $OUT)'); sys.exit(0 if m and ' 0 failed' in m.group(1) else 1)"
