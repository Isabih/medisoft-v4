<?php
// app/api/reports/pcmi_report_api.php
declare(strict_types=1);

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../controllers/reports/PcmiReportController.php';
require_once __DIR__ . '/../../models/reports/PcmiReportModel.php';

final class PcmiReportApiController
{
    private PDO $db;
    private PcmiReportModel $model;
    private PcmiReportController $controller;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->model = new PcmiReportModel($this->db);
        $this->controller = new PcmiReportController($this->model);
    }

    public function index(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        try {
            $dateFrom = $_GET['date_from'] ?? null;
            $dateTo = $_GET['date_to'] ?? null;

            $rows = $this->controller->index($dateFrom, $dateTo);

            echo json_encode([
                'success' => true,
                'count' => count($rows),
                'data' => $rows,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage(),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }
    }

    public function show(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        try {
            $clientId = isset($_GET['client_id']) ? (int) $_GET['client_id'] : 0;
            $date = $_GET['date'] ?? '';

            if ($clientId <= 0 || $date === '') {
                http_response_code(422);
                echo json_encode([
                    'success' => false,
                    'message' => 'client_id and date are required',
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                return;
            }

            $row = $this->controller->show($clientId, $date);

            if (!$row) {
                http_response_code(404);
                echo json_encode([
                    'success' => false,
                    'message' => 'Record not found',
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                return;
            }

            echo json_encode([
                'success' => true,
                'data' => $row,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage(),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }
    }
}

$db = (new Database())->connect();

if (!$db instanceof PDO) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode([
        'success' => false,
        'message' => 'PDO connection could not be created.',
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

$api = new PcmiReportApiController($db);
$action = $_GET['action'] ?? 'index';

switch ($action) {
    case 'show':
        $api->show();
        break;

    case 'index':
    default:
        $api->index();
        break;
}