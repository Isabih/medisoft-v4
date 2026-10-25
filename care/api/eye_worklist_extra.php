<?php
/**
 * Eye-care worklist chips. READ ONLY. Merged by care/js/worklist.js.
 * Campaign when the visit says so. Distance vision of the worst assessed eye once item 8 has an answer.
 * A missing result is not filled in.
 */
require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/../../app/controllers/eye/EyeController.php';

try {
    $r = (new EyeController($dbh, (int) ($_SESSION['user_id'] ?? 0), (string) ($_SESSION['post'] ?? '')))->worklist($_GET);
    if (is_array($r['rows'])) $r['rows'] = $r['rows'] ?: (object) [];
    hz_ok($r);
} catch (InvalidArgumentException $e) {
    hz_fail($e->getMessage());
} catch (Throwable $e) {
    error_log('[eye worklist] ' . $e->getMessage());
    hz_fail('The eye-care queue could not be read', 500);
}
