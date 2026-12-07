<?php
/**
 * HIE Transfer Upload Manager API
 *
 * GET  ?action=overview|list|preview|verify|sync_log|service
 * POST ?action=upload|reset|reset_errors|service  (JSON or form)
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

define('APP_ROOT', realpath(__DIR__ . '/../..'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/../controllers/UploadManagerController.php';

try {
    $db = (new Database())->connect();
    $hieConfig = require __DIR__ . '/../config/hie_client.php';
    $controller = new UploadManagerController($db, $hieConfig);

    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $input = [];
    if ($method === 'POST') {
        $raw = file_get_contents('php://input');
        $json = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        $input = is_array($json) ? $json : $_POST;
    }

    $action = strtolower(trim((string) ($input['action'] ?? $_GET['action'] ?? 'overview')));

    switch ($action) {
        case 'overview':
            echo json_encode(['ok' => true, 'data' => $controller->getOverview()], JSON_UNESCAPED_SLASHES);
            break;

        case 'hie_ping':
            echo json_encode(['ok' => true, 'data' => ['hie' => $controller->pingHie()]], JSON_UNESCAPED_SLASHES);
            break;

        case 'list':
            $filters = [
                'status' => $_GET['status'] ?? ($input['status'] ?? ''),
                'from'   => $_GET['from'] ?? ($input['from'] ?? ''),
                'to'     => $_GET['to'] ?? ($input['to'] ?? ''),
                'q'      => $_GET['q'] ?? ($input['q'] ?? ''),
                'include_bridge' => $_GET['include_bridge'] ?? ($input['include_bridge'] ?? ''),
            ];
            $limit = (int) ($_GET['limit'] ?? $input['limit'] ?? 50);
            $offset = (int) ($_GET['offset'] ?? $input['offset'] ?? 0);
            echo json_encode(['ok' => true, 'data' => $controller->listQueue($filters, $limit, $offset)], JSON_UNESCAPED_SLASHES);
            break;

        case 'bridge':
            $from = (string) ($_GET['from'] ?? $input['from'] ?? date('Y-m-d'));
            $to = (string) ($_GET['to'] ?? $input['to'] ?? date('Y-m-d'));
            echo json_encode([
                'ok' => true,
                'data' => [
                    'referral_bridge' => $controller->referralBridge($from, $to),
                ],
            ], JSON_UNESCAPED_SLASHES);
            break;

        case 'unstaged_fix':
            $referralId = (int) ($_GET['referral_id'] ?? $input['referral_id'] ?? 0);
            if ($referralId <= 0) {
                $raw = trim((string) ($_GET['encount_id'] ?? $input['encount_id'] ?? ''));
                if (str_starts_with($raw, 'unstaged:')) {
                    $referralId = (int) substr($raw, strlen('unstaged:'));
                }
            }
            if ($referralId <= 0) {
                http_response_code(400);
                echo json_encode(['ok' => false, 'error' => 'referral_id required']);
                break;
            }
            echo json_encode(['ok' => true, 'data' => $controller->unstagedFix($referralId)], JSON_UNESCAPED_SLASHES);
            break;

        case 'preview':
            $encountId = trim((string) ($_GET['encount_id'] ?? $input['encount_id'] ?? ''));
            if ($encountId === '') {
                http_response_code(400);
                echo json_encode(['ok' => false, 'error' => 'encount_id required']);
                break;
            }
            echo json_encode(['ok' => true, 'data' => $controller->preview($encountId)], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
            break;

        case 'verify':
            $encountId = trim((string) ($_GET['encount_id'] ?? $input['encount_id'] ?? ''));
            if ($encountId === '') {
                http_response_code(400);
                echo json_encode(['ok' => false, 'error' => 'encount_id required']);
                break;
            }
            echo json_encode(['ok' => true, 'data' => $controller->verifyOnHie($encountId)], JSON_UNESCAPED_SLASHES);
            break;

        case 'sync_log':
            $encountId = trim((string) ($_GET['encount_id'] ?? $input['encount_id'] ?? ''));
            $limit = (int) ($_GET['limit'] ?? $input['limit'] ?? 40);
            echo json_encode([
                'ok' => true,
                'data' => $controller->syncLog($limit, $encountId !== '' ? $encountId : null),
            ], JSON_UNESCAPED_SLASHES);
            break;

        case 'upload':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'error' => 'POST required']);
                break;
            }
            $encountId = trim((string) ($input['encount_id'] ?? ''));
            if ($encountId === '') {
                http_response_code(400);
                echo json_encode(['ok' => false, 'error' => 'encount_id required']);
                break;
            }
            $dryRun = !empty($input['dry_run']);
            echo json_encode(['ok' => true, 'data' => $controller->uploadOne($encountId, $dryRun)], JSON_UNESCAPED_SLASHES);
            break;

        case 'reset':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'error' => 'POST required']);
                break;
            }
            $encountId = trim((string) ($input['encount_id'] ?? ''));
            if ($encountId === '') {
                http_response_code(400);
                echo json_encode(['ok' => false, 'error' => 'encount_id required']);
                break;
            }
            echo json_encode(['ok' => true, 'data' => $controller->resetForResync($encountId)], JSON_UNESCAPED_SLASHES);
            break;

        case 'reset_errors':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'error' => 'POST required']);
                break;
            }
            $limit = (int) ($input['limit'] ?? 100);
            echo json_encode(['ok' => true, 'data' => $controller->resetErrors($limit)], JSON_UNESCAPED_SLASHES);
            break;

        case 'service':
            $svcAction = trim((string) ($input['service_action'] ?? $_GET['service_action'] ?? 'status'));
            if ($method === 'GET' && $svcAction !== 'status') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'error' => 'POST required for service mutations']);
                break;
            }
            $result = $controller->serviceAction($svcAction);
            $ok = !isset($result['success']) || (bool) $result['success'];
            echo json_encode([
                'ok' => $ok,
                'error' => $ok ? null : (string) ($result['message'] ?? $result['error'] ?? 'Request failed'),
                'data' => $result,
            ], JSON_UNESCAPED_SLASHES);
            break;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Unknown action']);
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
