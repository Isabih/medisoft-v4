<?php
/* Retired 6 Oct 2026 (Phase 1 of the maternity gap plan). This endpoint wrote its table
 * directly with its own column list; that allow-list now lives in SurveillanceModel and the
 * selftest checks it against the live schema, so a field without a column is caught
 * before a nurse meets "Unknown column".
 * Replacement: POST app/api/maternity/surveillance.php?action=delete {patient_id, id}
 * The old file is kept as a 410 so nothing silently writes through it again. */
http_response_code(410);
header('Content-Type: application/json');
echo json_encode(['status' => 'error', 'code' => 'gone',
    'message' => 'Retired 6 Oct 2026 — use POST app/api/maternity/surveillance.php?action=delete {patient_id, id}']);
