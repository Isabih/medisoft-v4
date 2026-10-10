<?php
/**
 * api/invoices/sanlam/getReport.php
 *
 * GET parameters:
 *   ?period=MonthName-YYYY  e.g. April-2025
 *
 * Returns, for each date+client in that month insured by SANLAM:
 *  - raw costs by category (consultation, labo, imaging, etc.)
 *  - total_amount (sum of all categories)
 *  - net_amount  (after subtracting the client’s "categorie"% discount)
 *
 * @package MedisoftV2\Api\Invoices\Sanlam
 */

session_start();
header('Content-Type: application/json; charset=utf-8');
// DEV error reporting — disable in production
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../../config/db.php';

/**
 * Send a JSON response then exit.
 */
function sendResponse(string $status, $data): void {
    echo json_encode(['status' => $status, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

// 1) Validate "period" query param: MonthName-YYYY
$inPeriod = trim($_GET['period'] ?? '');
if (!preg_match('/^[A-Za-z]+-\d{4}$/', $inPeriod)) {
    sendResponse('error',
        'Invalid or missing "period". Use “MonthName-YYYY” format, e.g. April-2025');
}
$period = $inPeriod;

try {
    // 2) Prepare statements

    // 2a) distinct date+client combos insured by SANLAM
    $comboStmt = $pdo->prepare(<<<'SQL'
        SELECT DISTINCT o.client_id, o.date
          FROM orders o
          JOIN clients c ON o.client_id = c.client_id
         WHERE o.period    = :period
           AND c.insurance = 'SANLAM'
           AND o.insured   = 1
         ORDER BY o.date ASC, o.client_id ASC
    SQL
    );

    // 2b) fetch client info
    $clientStmt = $pdo->prepare(<<<'SQL'
        SELECT
            serie           AS feuille,
            categorie       AS percentage,
            police,
            insurance_code  AS affiliation,
            age,
            sex,
            beneficiary,
            adherent,
            department_aff
          FROM clients
         WHERE client_id = :cid
           AND insurance = 'SANLAM'
         LIMIT 1
    SQL
    );

    // 2c) fetch all orders for one combo
    $itemsStmt = $pdo->prepare(<<<'SQL'
        SELECT type, quantity, unityp
          FROM orders
         WHERE period    = :period
           AND date      = :date
           AND client_id = :cid
           AND insured   = 1
    SQL
    );

    // 3) Build results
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
            // skip if not found
            continue;
        }

        // init sums
        $tcons  = $tlab = $timg = $thosp = $tacts = $tconso = $tmed = $tambu = 0.0;

        // sum by category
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
                case 'consommable':     $tconso += $amt; break;
                case 'med':             $tmed   += $amt; break;
                case 'ambulance':       $tambu  += $amt; break;
            }
        }

        // totals
        $total     = $tcons + $tlab + $timg + $thosp + $tacts + $tconso + $tmed + $tambu;
        $discount  = ((float)$cl['percentage'] / 100) * $total;
        $netAmount = $total - $discount;

        // assemble row
        $results[] = [
            'no'               => $no,
            'client_id'        => $cid,
            'date'             => $date,
            'feuille'          => $cl['feuille'] ?? '',
            'percentage'       => $cl['percentage'] . '%',
            'police'           => $cl['police'] ?? '',
            'affiliation'      => $cl['affiliation'] ?? '',
            'age'              => $cl['age'] ?? '',
            'sex'              => $cl['sex'] ?? '',
            'beneficiary'      => $cl['beneficiary'] ?? '',
            'adherent'         => $cl['adherent'] ?? '',
            'department_aff'   => $cl['department_aff'] ?? '',

            'consultation'     => $tcons  ? number_format($tcons,0,',',' ') . ' FRW' : '',
            'laboratory'       => $tlab   ? number_format($tlab,0,',',' ') . ' FRW' : '',
            'imaging'          => $timg   ? number_format($timg,0,',',' ') . ' FRW' : '',
            'hospitalisation'  => $thosp  ? number_format($thosp,0,',',' ') . ' FRW' : '',
            'procedures'       => $tacts  ? number_format($tacts,0,',',' ') . ' FRW' : '',
            'consumables'      => $tconso ? number_format($tconso,0,',',' ') . ' FRW' : '',
            'medicines'        => $tmed   ? number_format($tmed,0,',',' ') . ' FRW' : '',
            'ambulance'        => $tambu  ? number_format($tambu,0,',',' ') . ' FRW' : '',

            'total_amount'     => $total     ? number_format($total,0,',',' ') . ' FRW' : '',
            'net_amount'       => $netAmount ? number_format($netAmount,0,',',' ') . ' FRW' : '',
        ];
    }

    sendResponse('success', $results);

} catch (PDOException $e) {
    sendResponse('error', 'Database error: ' . $e->getMessage());
}
