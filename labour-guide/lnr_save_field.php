<?php
/* Retired 6 Oct 2026. This endpoint wrote `labour_newborn_records` — a dead table from an earlier
 * labour-guide design (0 rows, one row per patient, so it could never hold hourly
 * observations). No page has called this file since before 25 Sep 2026; the labour record
 * lives in `maternity`, `surveillance`, `gynecology` and `newborn_details`, written through
 * app/api/maternity/*. The table itself is renamed to _legacy_labour_newborn_records by migration 030. */
http_response_code(410);
header('Content-Type: application/json');
echo json_encode(['status' => 'error', 'code' => 'gone',
    'message' => 'Retired 6 Oct 2026 — `labour_newborn_records` is not part of the maternity record']);
