<?php
/**
 * HIE Resource Lookup API — GET-only developer diagnostic proxy.
 *
 * GET /rhie-local/api/hie_lookup_api.php?resource=patient&mode=upid&value=251119-0001-4106
 */

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Only GET requests are allowed']);
    exit;
}

define('APP_ROOT', realpath(__DIR__ . '/../..'));

require_once __DIR__ . '/../controllers/HieLookupController.php';

try {
    $resource = strtolower(trim((string) ($_GET['resource'] ?? '')));
    $mode = strtolower(trim((string) ($_GET['mode'] ?? '')));

    if ($resource === '' || $mode === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'resource and mode are required']);
        exit;
    }

    $allowed = ['patient', 'encounter', 'observation', 'condition', 'laboratory', 'medication'];
    if (!in_array($resource, $allowed, true)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Invalid resource']);
        exit;
    }

    $hieConfig = require __DIR__ . '/../config/hie_client.php';
    $controller = new HieLookupController($hieConfig);

    $input = array_filter([
        'value' => $_GET['value'] ?? null,
        'given' => $_GET['given'] ?? null,
        'family' => $_GET['family'] ?? null,
        'birthdate' => $_GET['birthdate'] ?? null,
        'fromDate' => $_GET['fromDate'] ?? null,
        'toDate' => $_GET['toDate'] ?? null,
        'searchSet' => $_GET['searchSet'] ?? null,
        'page' => $_GET['page'] ?? null,
        'size' => $_GET['size'] ?? null,
    ], static fn ($v) => $v !== null && $v !== '');

    $result = $controller->lookup($resource, $mode, $input);

    echo json_encode(['ok' => true, 'data' => $result], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
