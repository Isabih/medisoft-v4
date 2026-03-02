<?php
// controllers/EdenController.php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/EdenModel.php';

class VoucherController {
    public function getVoucherSummary() {
        $db = (new OnlineDatabase())->connect();
        if(!$db) return;

        $report = new Report($db);
        $period = $_GET['period'] ?? null;
        $result = $report->EdenModel($period);

        echo json_encode([
            "report_title" => "SUMMARY OF VOUCHERS FOR EDEN CARE",
            "data" => $result['data'],
            "footer_totals" => $result['footer']
        ], JSON_PRETTY_PRINT);
    }
}