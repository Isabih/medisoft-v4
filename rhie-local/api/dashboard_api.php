<?php
/**
 * RHIE Operations Dashboard — live metrics API (read-only).
 *
 * GET /rhie-local/api/dashboard_api.php
 * GET /rhie-local/api/dashboard_api.php?section=overview|pipeline|queue|health|...
 * GET /rhie-local/api/dashboard_api.php?section=detail&resource_id=UUID&resource_key=visit_encounter
 */

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate');

define('APP_ROOT', realpath(__DIR__ . '/../..'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/../config/hie_client.php';
require_once __DIR__ . '/../controllers/DashboardController.php';

try {
    $db = (new Database())->connect();
    $hieConfig = require __DIR__ . '/../config/hie_client.php';
    $controller = new DashboardController($db, $hieConfig);

    $section = $_GET['section'] ?? 'full';
    $filters = array_filter([
        'date'     => $_GET['date'] ?? null,
        'facility' => $_GET['facility'] ?? null,
        'patient'  => $_GET['patient'] ?? null,
        'upid'     => $_GET['upid'] ?? null,
        'resource' => $_GET['resource'] ?? null,
        'status'   => $_GET['status'] ?? null,
        'batch'    => $_GET['batch'] ?? null,
    ]);

    if ($section === 'detail') {
        $resourceId = trim((string) ($_GET['resource_id'] ?? ''));
        if ($resourceId === '') {
            http_response_code(400);
            echo json_encode(['error' => 'resource_id required']);
            exit;
        }
        $detail = $controller->getDetail($resourceId, $_GET['resource_key'] ?? null);
        if ($detail === null) {
            http_response_code(404);
            echo json_encode(['error' => 'Resource not found']);
            exit;
        }
        echo json_encode(['ok' => true, 'data' => $detail], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $data = $section === 'full'
        ? $controller->getFullDashboard($filters ?: null)
        : $controller->getSection($section, $filters ?: null);

    echo json_encode(['ok' => true, 'data' => $data], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok'    => false,
        'error' => $e->getMessage(),
    ]);
}
