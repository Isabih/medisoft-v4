<?php
/**
 * Schema runner for the dental module and the shared care tables (ModuleMigrationModel).
 *   GET  ?module=dental|care                       status (both modules when module is omitted); read only
 *   POST ?module=…&action=adopt|up|down&confirm=yes, Content-Type: application/json (body {})   adopt = record tables that already exist; up = apply pending
 *                                                   (backup first); down = revert the latest (recovery only)
 * Writes need localhost or an admin/titulaire session (as hearts360/db/migrate.php).
 * Per centre: git pull → ?module=care&action=up → ?module=dental&action=up → selftest.php
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../api_auth_guard.php';
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../models/care/ModuleMigrationModel.php';
require_once __DIR__ . '/../../models/dental/DentalAccess.php';

function mg_out(array $r, int $code = 200): void { http_response_code($code); echo json_encode($r, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE); exit; }

try {
    $db = (new Database())->connect();
    $action = (string) ($_GET['action'] ?? 'status');
    $module = $_GET['module'] ?? null;
    if ($action === 'status') {
        $mods = $module ? [(string) $module] : ['care', 'dental'];
        $out = [];
        foreach ($mods as $m) $out[$m] = (new ModuleMigrationModel($db, $m))->status();
        mg_out(['ok' => true] + $out);
    }
    if (!DentalAccess::canMigrate()) mg_out(['ok' => false, 'error' => 'migrate: localhost or an admin session is required'], 403);
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($_GET['confirm'] ?? '') !== 'yes') mg_out(['ok' => false, 'error' => "$action needs POST with ?confirm=yes"], 400);
    if (stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0) mg_out(['ok' => false, 'error' => 'POST with Content-Type: application/json (CSRF guard)'], 415);
    if (!is_string($module) || !isset(ModuleMigrationModel::MODULES[$module])) mg_out(['ok' => false, 'error' => 'module=dental|care is required'], 400);
    $mig = new ModuleMigrationModel($db, $module);
    $by = (string) ($_SESSION['name'] ?? $_SESSION['user_id'] ?? 'unknown');
    if ($action === 'adopt') mg_out(['ok' => true, 'adopted' => $mig->adopt($by)]);
    if ($action === 'up') { $r = $mig->up($by); mg_out($r, $r['ok'] ? 200 : 500); }
    if ($action === 'down') mg_out($mig->down($by));
    mg_out(['ok' => false, 'error' => 'unknown action'], 400);
} catch (Throwable $e) {
    mg_out(['ok' => false, 'error' => $e->getMessage()], 500);
}
