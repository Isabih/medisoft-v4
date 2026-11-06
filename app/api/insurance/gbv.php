<?php
/**
 * The GBV insurance rows in the host `insurances` / `insurance_patients` tables, per centre.
 *   GET   status: registered? which ids? (read only)
 *   POST  ?action=up&confirm=yes   apply db/migrations/2026_10_16_insurance_gbv.sql when GBV is missing (idempotent)
 * Content-Type: application/json (body {}); localhost or an admin/titulaire session. See GbvInsurance.
 * Used by Settings > PF Deployment (settings/dashboard.php).
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../api_auth_guard.php';
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../models/insurance/GbvInsurance.php';

function gbv_out(array $r, int $code = 200): void { http_response_code($code); echo json_encode($r, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE); exit; }

try {
    $db = (new Database())->connect();
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $action = (string) ($_GET['action'] ?? 'status');
    if ($action === 'status') gbv_out(['ok' => true] + GbvInsurance::status($db));

    $local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
    $admin = in_array(strtolower(trim((string) ($_SESSION['post'] ?? ''))), ['admin', 'titulaire'], true);
    if (!$local && !$admin) gbv_out(['ok' => false, 'error' => 'localhost or an admin session is required'], 403);
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($_GET['confirm'] ?? '') !== 'yes') gbv_out(['ok' => false, 'error' => "$action needs POST with ?confirm=yes"], 400);
    if (stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0) gbv_out(['ok' => false, 'error' => 'POST with Content-Type: application/json (CSRF guard)'], 415);
    if ($action === 'up') gbv_out(['ok' => true] + GbvInsurance::register($db));
    gbv_out(['ok' => false, 'error' => 'unknown action'], 400);
} catch (DomainException $e) {
    gbv_out(['ok' => false, 'error' => $e->getMessage()], 409);
} catch (Throwable $e) {
    gbv_out(['ok' => false, 'error' => $e->getMessage()], 500);
}
