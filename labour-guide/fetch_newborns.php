<?php
/**
 * RETIRED 6 Oct 2026 (Phase 3 of the maternity gap plan).
 *
 * listing newborns now goes through the MVC endpoint, which validates against
 * NewbornModel's field allow-list instead of a column list written inside this file:
 *     GET app/api/maternity/newborn.php?patient_id=N
 *
 * Kept as a 410 so a stale page or bookmark fails loudly rather than writing
 * unchecked columns. Delete this file once no deployment references it.
 */
http_response_code(410);
header('Content-Type: application/json');
echo json_encode([
    'ok'      => false,
    'status'  => 'error',
    'error'   => 'This endpoint was retired on 6 Oct 2026. Use GET app/api/maternity/newborn.php?patient_id=N.',
    'message' => 'This endpoint was retired on 6 Oct 2026. Use GET app/api/maternity/newborn.php?patient_id=N.',
]);
