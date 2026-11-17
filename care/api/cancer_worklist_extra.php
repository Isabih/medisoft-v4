<?php
/**
 * Cancer Screening worklist chips. READ ONLY. Merged by care/js/worklist.js.
 */
require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/../../app/controllers/cancer/CancerController.php';

try {
    $r = (new CancerController($dbh, (int) ($_SESSION['user_id'] ?? 0), (string) ($_SESSION['post'] ?? '')))->worklist($_GET);
    if (is_array($r['rows'])) {
        $r['rows'] = $r['rows'] ?: (object) [];
    }
    hz_ok($r);
} catch (InvalidArgumentException $e) {
    hz_fail($e->getMessage());
} catch (Throwable $e) {
    error_log('[cancer worklist] ' . $e->getMessage());
    hz_fail('The cancer screening queue could not be read', 500);
}
