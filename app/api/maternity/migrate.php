<?php
/**
 * Maternity schema migrations — API entry point (28 Sep 2026).
 *   GET  migrate.php                 -> status (changes nothing)
 *   POST migrate.php?action=adopt    -> record migrations a pre-runner DB already has
 *   POST migrate.php?action=up       -> apply pending migrations (backup first)
 * Login required; write actions need POST and confirm=yes. Field procedure:
 *   NEW / EXISTING   git pull -> ?action=up -> selftest.php
 *   PRE-RUNNER DB    git pull -> ?action=adopt -> ?action=up
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../../api_auth_guard.php';
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../controllers/maternity/MigrationController.php';

$action = $_GET['action'] ?? 'status';
$by = (string) ($_SESSION['name'] ?? $_SESSION['user_id'] ?? 'unknown');
try {
    $ctl = new MigrationController((new Database())->connect());
    if ($action === 'status') { echo json_encode($ctl->status(), JSON_PRETTY_PRINT); exit; }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_REQUEST['confirm'] ?? '') !== 'yes') {
        http_response_code(400); echo json_encode(['ok' => false, 'error' => "$action needs POST with confirm=yes"]); exit;
    }
    if ($action === 'adopt') { echo json_encode($ctl->adopt($by), JSON_PRETTY_PRINT); exit; }
    if ($action === 'up')    { echo json_encode($ctl->up($by), JSON_PRETTY_PRINT); exit; }
    http_response_code(400); echo json_encode(['ok' => false, 'error' => 'unknown action']);
} catch (Throwable $e) {
    http_response_code(500); echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
