#!/bin/bash
# Rebuild the SCRATCH database (host tables from seed.sql) and apply the module's migrations. Usage: reset.sh <site dir that holds eye/ and link.php>
# The tests call this first, so every run starts from the same data. It only ever touches kibungo_eyetest.
set -e
HERE="$(cd "$(dirname "$0")" && pwd)"
SITE="${1:-${EYE_SITE:-/home/claude/eyetest/root}}"
mysql --socket=/tmp/mdb.sock -uroot < "$HERE/seed.sql"
(cd "$SITE" && php eye/db/migrate.php action=up >/dev/null)
