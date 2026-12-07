<?php
/**
 * GET status · POST ?confirm=yes register CANCER SCREENING in services.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../api_auth_guard.php';
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../models/cancer/CancerService.php';
require_once __DIR__ . '/../../models/cancer/CancerAccess.php';

function out(array $r, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($r, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $db = (new Database())->connect();
    $action = (string) ($_GET['action'] ?? 'status');
    if ($action === 'status' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        out(['ok' => true, 'service' => CancerService::status($db)]);
    }
    if (!CancerAccess::canMigrate()) {
        out(['ok' => false, 'error' => 'localhost or an admin session is required'], 403);
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($_GET['confirm'] ?? '') !== 'yes') {
        out(['ok' => false, 'error' => 'POST with ?confirm=yes required'], 400);
    }
    if (stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0) {
        out(['ok' => false, 'error' => 'Content-Type must be application/json'], 415);
    }
    out(['ok' => true, 'service' => CancerService::register($db)]);
} catch (Throwable $e) {
    out(['ok' => false, 'error' => $e->getMessage()], 500);
}
