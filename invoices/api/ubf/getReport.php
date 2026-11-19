<?php
/**
 * api/invoices/ubf/getReport.php
 *
 * GET /api/invoices/ubf/getReport.php?period=April-2025
 *
 * Returns a voucher summary for Ubuzima Bwiza Mutual Foundation (UBF):
 * for each date+client in the given period, sums of costs by category
 * (consultation, laboratory, imaging, hospitalization, procedures,
 * ambulance, consumables, medicines), the total amount, then the 15%
 * “TM” share and 85% net share.
 *
 * @package MedisoftV2\Api\Invoices\UBF
 */

session_start();
header('Content-Type: application/json; charset=utf-8');
// DEV only - disable in production
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../../config/db.php';

/** Send JSON then exit */
function sendResponse(string $status, $data): void {
    echo json_encode(['status' => $status, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

// 1) Validate period format MonthName-YYYY
$inPeriod = trim($_GET['period'] ?? '');
if (!preg_match('/^[A-Za-z]+-\d{4}$/', $inPeriod)) {
    sendResponse('error', 'Invalid or missing "period" query parameter. Use “MonthName-YYYY” format, e.g. April-2025');
}
$period = $inPeriod;

try {
    // 2) Prepare statements
    // 2a) List distinct client+date combos for UBF insured orders in this period
    $comboStmt = $pdo->prepare(<<<'SQL'
        SELECT DISTINCT o.client_id, o.date
          FROM orders o
          JOIN clients c ON o.client_id = c.client_id
         WHERE o.period    = :period
           AND c.insurance = 'UBF'
           AND o.insured   = 1
         ORDER BY o.date ASC, o.client_id ASC
    SQL
    );

    // 2b) Fetch client details
    $clientStmt = $pdo->prepare(<<<'SQL'
        SELECT
            client_id,
            insurance_code AS affiliation,
            age,
            sex,
            beneficiary,
            tel
          FROM clients
         WHERE client_id = :cid
           AND insurance = 'UBF'
         LIMIT 1
    SQL
    );

    // 2c) Sum up orders by category
    $itemsStmt = $pdo->prepare(<<<'SQL'
        SELECT type, quantity, unityp
          FROM orders
         WHERE period    = :period
           AND date      = :date
           AND client_id = :cid
           AND insured   = 1
    SQL
    );

    // 3) Fetch & assemble results
    $results = [];
    $no = 0;

    $comboStmt->execute(['period' => $period]);
    while ($combo = $comboStmt->fetch(PDO::FETCH_ASSOC)) {
        $no++;
        $cid  = (int)$combo['client_id'];
        $date = $combo['date'];

        // client info
        $clientStmt->execute(['cid' => $cid]);
        $cl = $clientStmt->fetch(PDO::FETCH_ASSOC);
        if (!$cl) {
            // skip if no matching client
            continue;
        }

        // initialize sums
        $tcons  = $tlab = $timg = $thosp = $tacts = $tambu = $tconso = $tmed = 0.0;

        // sum up each category
        $itemsStmt->execute([
            'period' => $period,
            'date'   => $date,
            'cid'    => $cid
        ]);
        while ($it = $itemsStmt->fetch(PDO::FETCH_ASSOC)) {
            $amt = $it['quantity'] * $it['unityp'];
            switch ($it['type']) {
                case 'consultation':    $tcons  += $amt; break;
                case 'laboratoire':     $tlab   += $amt; break;
                case 'img':             $timg   += $amt; break;
                case 'hospitalisation': $thosp  += $amt; break;
                case 'soins':           $tacts  += $amt; break;
                case 'ambulance':       $tambu  += $amt; break;
                case 'consommable':     $tconso += $amt; break;
                case 'med':             $tmed   += $amt; break;
            }
        }

        // totals & shares
        $total   = $tcons + $tlab + $timg + $thosp + $tacts + $tambu + $tconso + $tmed;
        $share15 = $total * 0.15;
        $share85 = $total * 0.85;

        // build row
        $results[] = [
            'no'               => $no,
            'client_id'        => $cid,
            'date'             => $date,
            'affiliation'      => $cl['affiliation'] ?? '',
            'age'              => $cl['age'] ?? '',
            'sex'              => $cl['sex'] ?? '',
            'beneficiary'      => $cl['beneficiary'] ?? '',
            'phone'            => $cl['tel'] ?? '',

            'consultation'     => $tcons  ? number_format($tcons,0,',',' ') . ' FRW' : '',
            'laboratory'       => $tlab   ? number_format($tlab,0,',',' ') . ' FRW' : '',
            'imaging'          => $timg   ? number_format($timg,0,',',' ') . ' FRW' : '',
            'hospitalisation'  => $thosp  ? number_format($thosp,0,',',' ') . ' FRW' : '',
            'procedures'       => $tacts  ? number_format($tacts,0,',',' ') . ' FRW' : '',
            'ambulance'        => $tambu  ? number_format($tambu,0,',',' ') . ' FRW' : '',
            'consumables'      => $tconso ? number_format($tconso,0,',',' ') . ' FRW' : '',
            'medicines'        => $tmed   ? number_format($tmed,0,',',' ') . ' FRW' : '',

            'total_amount'     => $total  ? number_format($total,0,',',' ') . ' FRW' : '',
            'share_15_pct'     => $share15? number_format($share15,0,',',' ') . ' FRW' : '',
            'share_85_pct'     => $share85? number_format($share85,0,',',' ') . ' FRW' : '',
        ];
    }

    sendResponse('success', $results);

} catch (PDOException $e) {
    sendResponse('error', 'Database error: ' . $e->getMessage());
}
