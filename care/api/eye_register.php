<?php
/**
 * Eye register, the eye half. READ ONLY.
 * Visit, patient, age, sex, diagnosis and outcome come from api/report_register.php.
 * This answer is merged on "client_id|date".
 * HMIS section II.F already counts four eye diagnoses for outpatients. No campaign indicator
 * for eye care was found, so this tab does not add one.
 *
 * GET ?service=3&date_from&date_to (≤ 92 days)
 * available = false when the eye tables cannot be read: those cells are unknown, not empty.
 */
require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/../../app/controllers/eye/EyeController.php';

try {
    $r = (new EyeController($dbh, (int) ($_SESSION['user_id'] ?? 0), (string) ($_SESSION['post'] ?? '')))->register($_GET);
    hz_ok($r);
} catch (InvalidArgumentException $e) {
    hz_fail($e->getMessage());
} catch (Throwable $e) {
    error_log('[eye register] ' . $e->getMessage());
    hz_fail('The eye register could not be read', 500);
}
