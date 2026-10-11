<?php
// controllers/EdenReportController.php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/EdenReportModel.php';

class EdenReportController {
    public function getVoucherSummary() {
        $db = (new OnlineDatabase())->connect();
        if(!$db) return;

        $report = new EdenReportModel($db);
        $period = $_GET['period'] ?? null;
        $result = $report->EdenReportModel($period);

        echo json_encode([
            "report_title" => "SUMMARY OF VOUCHERS FOR EDEN CARE",
            "data" => $result['data'],
            "footer_totals" => $result['footer']
        ], JSON_PRETTY_PRINT);
    }
}