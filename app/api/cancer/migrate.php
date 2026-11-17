<?php
/**
 * Schema runner for cancer module (prefix cancer_, ledger cancer_schema_migrations).
 * GET status · POST ?action=adopt|up|down&confirm=yes
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../api_auth_guard.php';
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../models/care/ModuleMigrationModel.php';
require_once __DIR__ . '/../../models/cancer/CancerAccess.php';

function mg_out(array $r, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($r, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $db = (new Database())->connect();
    $mig = new ModuleMigrationModel($db, 'cancer');
    $action = (string) ($_GET['action'] ?? 'status');
    if ($action === 'status') {
        mg_out(['ok' => true, 'cancer' => $mig->status()]);
    }
    if (!CancerAccess::canMigrate()) {
        mg_out(['ok' => false, 'error' => 'migrate: localhost or an admin session is required'], 403);
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($_GET['confirm'] ?? '') !== 'yes') {
        mg_out(['ok' => false, 'error' => "$action needs POST with ?confirm=yes"], 400);
    }
    if (stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0) {
        mg_out(['ok' => false, 'error' => 'POST with Content-Type: application/json (CSRF guard)'], 415);
    }
    $by = (string) ($_SESSION['name'] ?? $_SESSION['user_id'] ?? 'unknown');
    if ($action === 'adopt') {
        mg_out(['ok' => true, 'adopted' => $mig->adopt($by)]);
    }
    if ($action === 'up') {
        $r = $mig->up($by);
        mg_out($r, $r['ok'] ? 200 : 500);
    }
    if ($action === 'down') {
        mg_out($mig->down($by));
    }
    mg_out(['ok' => false, 'error' => 'unknown action'], 400);
} catch (Throwable $e) {
    error_log('[cancer migrate] ' . $e->getMessage());
    mg_out(['ok' => false, 'error' => $e->getMessage()], 500);
}
