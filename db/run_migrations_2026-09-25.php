<?php
// Disabled 25 Sep 2026 after the maternity migrations were applied (see db/backup_*.sql
// for the pre-migration copies of maternity_cpon and postnatal). Kept as a marker only.
http_response_code(410);
echo "This one-off migration runner has been disabled.";
