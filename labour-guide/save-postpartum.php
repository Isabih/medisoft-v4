<?php
/**
 * RETIRED 6 Oct 2026 (Phase 4 of the maternity gap plan).
 *
 * saving or deleting a postpartum check now goes through the MVC endpoint, whose field
 * allow-list lives in the model (one definition per table) and which no longer refuses a
 * check because a free-text field was left blank:
 *     POST app/api/maternity/postpartum.php (?action=delete to delete)
 *
 * Kept as a 410 so a stale page or bookmark fails loudly rather than writing
 * unchecked columns. Delete this file once no deployment references it.
 */
http_response_code(410);
header('Content-Type: application/json');
echo json_encode([
    'ok'      => false,
    'status'  => 'error',
    'error'   => 'This endpoint was retired on 6 Oct 2026. Use POST app/api/maternity/postpartum.php (?action=delete to delete).',
    'message' => 'This endpoint was retired on 6 Oct 2026. Use POST app/api/maternity/postpartum.php (?action=delete to delete).',
]);
