<?php
/**
 * The CPN row in `services` (id 2). Same contract as app/api/asrh/register_service.php:
 *   GET   status (read only)
 *   POST  ?action=up&confirm=yes   insert (2, 'CPN') when absent and id 2 is free (idempotent)
 * Content-Type: application/json (body {}); localhost or an admin/titulaire session. See AncService.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../api_auth_guard.php';
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../models/anc/AncService.php';

function rs_out(array $r, int $code = 200): void { http_response_code($code); echo json_encode($r, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE); exit; }

try {
    $db = (new Database())->connect();
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $action = (string) ($_GET['action'] ?? 'status');
    if ($action === 'status') rs_out(['ok' => true] + AncService::status($db));
    if (!AncService::canAdmin()) rs_out(['ok' => false, 'error' => 'localhost or an admin session is required'], 403);
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($_GET['confirm'] ?? '') !== 'yes') rs_out(['ok' => false, 'error' => "$action needs POST with ?confirm=yes"], 400);
    if (stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0) rs_out(['ok' => false, 'error' => 'POST with Content-Type: application/json (CSRF guard)'], 415);
    if ($action === 'up') rs_out(['ok' => true] + AncService::register($db));
    rs_out(['ok' => false, 'error' => 'unknown action'], 400);
} catch (DomainException $e) {
    rs_out(['ok' => false, 'error' => $e->getMessage()], 409);
} catch (Throwable $e) {
    rs_out(['ok' => false, 'error' => $e->getMessage()], 500);
}
