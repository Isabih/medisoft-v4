<?php
/**
 * Schema runner for the inpatient module (prefix ipd_).
 * GET status. POST ?action=adopt|up|down&confirm=yes with Content-Type application/json.
 * Care's physical-exam migration is separate and must have nothing pending first.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../api_auth_guard.php';
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../models/care/ModuleMigrationModel.php';
require_once __DIR__ . '/../../models/ipd/IpdAccess.php';

function ipd_mg(array $r, int $code = 200): void { http_response_code($code); echo json_encode($r, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE); exit; }

try {
    $db = (new Database())->connect();
    $mig = new ModuleMigrationModel($db, 'ipd');
    $action = (string) ($_GET['action'] ?? 'status');
    if ($action === 'status') ipd_mg(['ok' => true, 'ipd' => $mig->status()]);
    if (!IpdAccess::canMigrate()) ipd_mg(['ok' => false, 'error' => 'migrate: localhost or an admin session is required'], 403);
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($_GET['confirm'] ?? '') !== 'yes') ipd_mg(['ok' => false, 'error' => "$action needs POST with ?confirm=yes"], 400);
    if (stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0) ipd_mg(['ok' => false, 'error' => 'POST with Content-Type: application/json (CSRF guard)'], 415);
    $care = new ModuleMigrationModel($db, 'care');
    if ($action === 'up' && $care->pending()) ipd_mg(['ok' => false, 'error' => 'Care still has a pending migration. Inpatient was not started.'], 409);
    $by = (string) ($_SESSION['name'] ?? $_SESSION['user_id'] ?? 'unknown');
    if ($action === 'adopt') ipd_mg(['ok' => true, 'adopted' => $mig->adopt($by)]);
    if ($action === 'up') { $r = $mig->up($by); ipd_mg($r, $r['ok'] ? 200 : 500); }
    if ($action === 'down') ipd_mg($mig->down($by));
    ipd_mg(['ok' => false, 'error' => 'unknown action'], 400);
} catch (Throwable $e) {
    ipd_mg(['ok' => false, 'error' => $e->getMessage()], 500);
}
