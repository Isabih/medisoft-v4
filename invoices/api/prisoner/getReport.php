<?php
/**
 * api/invoices/prisoner/getReport.php
 *
 * Summary:
 *   Returns a daily summary of prisoner (“PRISONER” insurance) vouchers
 *   for a given period. For each date & client, it aggregates costs by category
 *   (consultation, lab, imaging, hospitalisation, procedures, ambulance,
 *   consumables, medicines) and the overall total.
 *
 * Method: GET
 * Query:  ?period=MonthName-YYYY   e.g. April-2025
 *
 * @package MedisoftV2\Api\Invoices\Prisoner
 */

session_start();
header('Content-Type: application/json; charset=utf-8');
// Enable errors during development; disable in production
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../../config/db.php';

/**
 * Send JSON response then exit.
 */
function sendResponse(string $status, $data): void {
    echo json_encode(['status' => $status, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

// Validate period
$inPeriod = trim($_GET['period'] ?? '');
if (!preg_match('/^[A-Za-z]+-\d{4}$/', $inPeriod)) {
    sendResponse('error', 'Invalid or missing "period" query parameter. Use “MonthName-YYYY” format, e.g. April-2025');
}
$period = $inPeriod;

try {
    // 1) Fetch distinct client+date combos for PRISONER
    $comboStmt = $pdo->prepare(<<<'SQL'
        SELECT DISTINCT o.client_id, o.date
          FROM orders o
          JOIN clients c ON o.client_id = c.client_id
         WHERE o.period    = :period
           AND c.insurance = 'PRISONER'
           AND o.insured   = 1
         ORDER BY o.date ASC, o.client_id ASC
    SQL
    );

    // 2) Client lookup
    $clientStmt = $pdo->prepare(<<<'SQL'
        SELECT
            insurance_code AS affiliation,
            prisoner       AS station,
            age,
            sex,
            beneficiary,
            tel             AS phone
          FROM clients
         WHERE client_id = :cid
           AND insurance = 'PRISONER'
         LIMIT 1
    SQL
    );

    // 3) Orders sums
    $itemsStmt = $pdo->prepare(<<<'SQL'
        SELECT type, quantity, unityp
          FROM orders
         WHERE period    = :period
           AND date      = :date
           AND client_id = :cid
           AND insured   = 1
    SQL
    );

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
        if (!$cl) continue; // safety

        // initialize sums
        $tcons  = $tlab = $timg = $thosp = $tacts = $tambu = $tconso = $tmed = 0.0;

        // accumulate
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

        $total = $tcons + $tlab + $timg + $thosp + $tacts + $tambu + $tconso + $tmed;

        $results[] = [
            'no'             => $no,
            'client_id'      => $cid,
            'date'           => $date,
            'affiliation'    => $cl['affiliation'] ?? '',
            'station'        => $cl['station']     ?? '',
            'age'            => $cl['age']         ?? '',
            'sex'            => $cl['sex']         ?? '',
            'beneficiary'    => $cl['beneficiary'] ?? '',
            'phone'          => $cl['phone']       ?? '',

            'consultation'   => $tcons  ? number_format($tcons,0,',',' ') . ' FRW' : '',
            'laboratory'     => $tlab   ? number_format($tlab,0,',',' ') . ' FRW' : '',
            'imaging'        => $timg   ? number_format($timg,0,',',' ') . ' FRW' : '',
            'hospitalisation'=> $thosp  ? number_format($thosp,0,',',' ') . ' FRW' : '',
            'procedures'     => $tacts  ? number_format($tacts,0,',',' ') . ' FRW' : '',
            'ambulance'      => $tambu  ? number_format($tambu,0,',',' ') . ' FRW' : '',
            'consumables'    => $tconso ? number_format($tconso,0,',',' ') . ' FRW' : '',
            'medicines'      => $tmed   ? number_format($tmed,0,',',' ') . ' FRW' : '',
            'total_amount'   => $total  ? number_format($total,0,',',' ') . ' FRW' : '',
        ];
    }

    sendResponse('success', $results);

} catch (PDOException $e) {
    sendResponse('error', 'Database error: ' . $e->getMessage());
}
