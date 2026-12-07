<?php
// app/api/cashier/analysis/analysis_report_api.php
declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../../link2.php';

// Model + Controller
require_once __DIR__ . '/../../../models/cashier/AnalysisReportModel.php';
require_once __DIR__ . '/../../../controllers/cashier/AnalysisReportController.php';

try {
    // NOTE: in your codebase link2.php usually exposes $db or $pdo.
    // Adjust this line if your connection variable name is different.
    $db = (new Database())->connect();

    if (!$db instanceof PDO) {
        throw new RuntimeException('Database connection not found. Expected $db or $pdo from link2.php');
    }

    $model = new AnalysisReportModel($db);
    $controller = new AnalysisReportController($model);

    $response = $controller->handle($_GET);

    /* 28 Nov 2026: each patient's debts still open (dettes2, remaining > 0, any date), so the list can warn
       the cashier the same way the billing page does */
    if (!empty($response['data']['patients']) && is_array($response['data']['patients'])) {
        $ids = [];
        foreach ($response['data']['patients'] as $p) if (!empty($p['patient_id'])) $ids[(int) $p['patient_id']] = true;
        $debts = [];
        if ($ids) {
            try {
                $in = implode(',', array_fill(0, count($ids), '?'));
                $st = $db->prepare("SELECT client_id, `date`, total, paid, reste FROM dettes2 WHERE reste > 0 AND client_id IN ($in) ORDER BY `date`");
                $st->execute(array_keys($ids));
                foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $d) {
                    $debts[(int) $d['client_id']][] = ['date' => $d['date'], 'total' => (float) $d['total'], 'paid' => (float) $d['paid'], 'reste' => (float) $d['reste']];
                }
            } catch (Throwable $e) { /* no debt table: no warning */ }
        }
        foreach ($response['data']['patients'] as &$p) {
            $list = $debts[(int) ($p['patient_id'] ?? 0)] ?? [];
            $p['debts'] = $list;
            $p['debt'] = array_sum(array_column($list, 'reste'));
        }
        unset($p);
    }

    http_response_code(($response['ok'] ?? false) ? 200 : 400);
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'message' => 'Server error: ' . $e->getMessage(),
        'data' => null,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

// $db = (new Database())->connect();
// $model = new AnalysisReportModel($db);
// $controller = new AnalysisReportController($model);

// $input = array_merge($_GET, $_POST);

// echo json_encode($controller->index($input));
