<?php
/**
 * api/invoices/indigents/getReport.php
 *
 * GET parameters:
 *   ?period=MonthName-YYYY   e.g. April-2025
 *
 * Returns a JSON array of all indigent clients with at least one order
 * in the given period. For each date+client combo, sums are computed
 * across consultation, laboratory, imaging, hospitalization, procedures,
 * ambulance, consumables and medicines. If a cost category has zero,
 * its field is an empty string.
 *
 * @package MedisoftV2\Api\Invoices\Indigents
 */

session_start();
header('Content-Type: application/json; charset=utf-8');
// DEV only – disable error display in production
ini_set('display_errors',1);
error_reporting(E_ALL);

require_once __DIR__.'/../../../config/db.php';

/** Helper: send JSON and exit */
function sendResponse(string $status, $data): void {
    echo json_encode(['status'=>$status,'data'=>$data], JSON_UNESCAPED_UNICODE);
    exit;
}

// 1) Validate period format MonthName-YYYY
$inPeriod = trim($_GET['period'] ?? '');
if (!preg_match('/^[A-Za-z]+-\d{4}$/', $inPeriod)) {
    sendResponse('error','Invalid or missing "period" parameter. Use MonthName-YYYY, e.g. April-2025');
}
$period = $inPeriod;

try {
    // 2) Prepare statements

    // 2a) find each date+client combo with insurance='INDIGENT'
    $comboStmt = $pdo->prepare(<<<'SQL'
        SELECT DISTINCT o.client_id, o.date
          FROM orders o
          JOIN clients c ON o.client_id = c.client_id
         WHERE o.period    = :period
           AND c.insurance = 'INDIGENT'
         ORDER BY o.date ASC, o.client_id ASC
    SQL
    );

    // 2b) load client info
    $clientStmt = $pdo->prepare(<<<'SQL'
        SELECT insurance_code AS id_number, beneficiary
          FROM clients
         WHERE client_id = :cid
           AND insurance = 'INDIGENT'
         LIMIT 1
    SQL
    );

    // 2c) sum orders by category
    $itemsStmt = $pdo->prepare(<<<'SQL'
        SELECT type, quantity, unityp
          FROM orders
         WHERE period    = :period
           AND date      = :date
           AND client_id = :cid
    SQL
    );

    // 3) Fetch and build output
    $comboStmt->execute(['period'=>$period]);
    $results = [];
    $no = 0;

    while ($combo = $comboStmt->fetch(PDO::FETCH_ASSOC)) {
        $no++;
        $cid  = (int)$combo['client_id'];
        $date = $combo['date'];

        // client details
        $clientStmt->execute(['cid'=>$cid]);
        $cl = $clientStmt->fetch(PDO::FETCH_ASSOC);
        if (!$cl) continue; // skip if not found

        // initialize sums
        $sums = array_fill_keys([
            'consultation','laboratoire','img','hospitalisation',
            'soins','ambulance','consommable','med'
        ], 0.0);

        // fetch orders
        $itemsStmt->execute([
            'period'=>$period,
            'date'  =>$date,
            'cid'   =>$cid
        ]);
        while ($it = $itemsStmt->fetch(PDO::FETCH_ASSOC)) {
            $amt = $it['quantity'] * $it['unityp'];
            switch ($it['type']) {
                case 'consultation':    $sums['consultation'] += $amt; break;
                case 'laboratoire':     $sums['laboratoire']   += $amt; break;
                case 'img':             $sums['img']           += $amt; break;
                case 'hospitalisation': $sums['hospitalisation']+= $amt; break;
                case 'soins':           $sums['soins']         += $amt; break;
                case 'ambulance':       $sums['ambulance']     += $amt; break;
                case 'consommable':     $sums['consommable']   += $amt; break;
                case 'med':             $sums['med']           += $amt; break;
            }
        }

        // compute total
        $total = array_sum($sums);

        // format helper
        $fmt = fn($v) => $v>0
            ? number_format($v,0,',',' ').' FRW'
            : '';

        // append row
        $results[] = [
            'no'               => $no,
            'client_id'        => $cid,
            'date'             => $date,
            'id_number'        => $cl['id_number']  ?? '',
            'beneficiary'      => $cl['beneficiary'] ?? '',
            'consultation'     => $fmt($sums['consultation']),
            'laboratory'       => $fmt($sums['laboratoire']),
            'imaging'          => $fmt($sums['img']),
            'hospitalisation'  => $fmt($sums['hospitalisation']),
            'procedures'       => $fmt($sums['soins']),
            'ambulance'        => $fmt($sums['ambulance']),
            'consumables'      => $fmt($sums['consommable']),
            'medicines'        => $fmt($sums['med']),
            'total_amount'     => $fmt($total),
        ];
    }

    sendResponse('success', $results);

} catch (PDOException $e) {
    sendResponse('error','Database error: '.$e->getMessage());
}
