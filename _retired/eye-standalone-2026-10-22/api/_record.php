<?php
/* Shared by visit.php, complaints.php and assessment.php: parse patient_id + date, run an EyeRecord call, map its exceptions.
   Prefixed eye_ so it cannot clash with a host function. Not an endpoint (config.php is required by the caller). */

require_once __DIR__ . '/../lib/EyeVisitModel.php';
require_once __DIR__ . '/../lib/EyeRecord.php';

/** [patientId, date] from a query (GET) or a body (POST); stops with a 400 when missing or malformed. */
function eye_key(array $src): array {
    $pid = $src['patient_id'] ?? $src['patientId'] ?? null;
    $date = $src['date'] ?? null;
    if (!is_scalar($pid) || !ctype_digit((string)$pid) || (int)$pid <= 0) json_error('patient_id is required');
    if (!EyeVisitModel::validDate($date)) json_error('date must be YYYY-MM-DD');
    return [(int)$pid, (string)$date];
}

/** Runs $fn and answers json_ok / json_error: 400 for a wrong value, 409 for a state that does not allow it. */
function eye_run(callable $fn): never {
    try {
        json_ok($fn());
    } catch (InvalidArgumentException $e) {
        json_error($e->getMessage(), 400, 'invalid');
    } catch (DomainException $e) {
        json_error($e->getMessage(), 409, 'state');
    } catch (Throwable $e) {
        error_log('[eye] ' . $e->getMessage());
        json_error('Server error: nothing was saved', 500, 'server');
    }
}
