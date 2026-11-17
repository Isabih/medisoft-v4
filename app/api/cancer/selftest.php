<?php
/** GET. Read-only cancer module selftest. */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../api_auth_guard.php';
session_write_close();
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../models/cancer/CancerSelftestModel.php';

try {
    $db = (new Database())->connect();
    $r = (new CancerSelftestModel($db))->run();
    echo json_encode(['ok' => true, 'status' => 'success'] + $r, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'status' => 'error', 'message' => $e->getMessage()]);
}
