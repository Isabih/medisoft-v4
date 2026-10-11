<?php
/**
 * api/invoices/prive/getReport.php
 *
 * GET parameters:
 *   ?period=MonthName-YYYY  e.g. April-2025
 *
 * Returns for each date+client whose insurance = 'PRIVE' in the given period:
 *  - sums for each category (consultation, labo, imaging, etc.)
 *  - grand total
 *
 * @package MedisoftV2\Api\Invoices\Prive
 */

session_start();
header('Content-Type: application/json; charset=utf-8');
// DEV only; disable in production
ini_set('display_errors',1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../../config/db.php';

/**
 * Send JSON response then exit.
 */
function sendResponse(string $status, $data): void {
    echo json_encode(['status'=>$status,'data'=>$data], JSON_UNESCAPED_UNICODE);
    exit;
}

// 1) Validate period format
$inPeriod = trim($_GET['period'] ?? '');
if (!preg_match('/^[A-Za-z]+-\d{4}$/', $inPeriod)) {
    sendResponse('error','Invalid or missing "period" query parameter. Use “MonthName-YYYY” format, e.g. April-2025');
}
$period = $inPeriod;

try {
    // 2) Prepare statements

    // 2a) distinct client+date combos for PRIVE
    $comboStmt = $pdo->prepare(<<<'SQL'
        SELECT DISTINCT o.client_id, o.date
          FROM orders o
          JOIN clients c ON o.client_id = c.client_id
         WHERE o.period    = :period
           AND c.insurance = 'PRIVE'
         ORDER BY o.date ASC, o.client_id ASC
    SQL
    );

    // 2b) fetch beneficiary
    $clientStmt = $pdo->prepare(<<<'SQL'
        SELECT beneficiary
          FROM clients
         WHERE client_id = :cid
           AND insurance = 'PRIVE'
         LIMIT 1
    SQL
    );

    // 2c) fetch line-items for each combo
    $itemsStmt = $pdo->prepare(<<<'SQL'
        SELECT type, quantity, unityp
          FROM orders
         WHERE period    = :period
           AND date      = :date
           AND client_id = :cid
    SQL
    );

    // 3) Execute
    $results = [];
    $no = 0;

    $comboStmt->execute(['period'=>$period]);
    while ($combo = $comboStmt->fetch(PDO::FETCH_ASSOC)) {
        $no++;
        $cid  = (int)$combo['client_id'];
        $date = $combo['date'];

        // client name
        $clientStmt->execute(['cid'=>$cid]);
        $cl = $clientStmt->fetch(PDO::FETCH_ASSOC);
        if (!$cl) {
            // skip if no matching PRIVE client
            continue;
        }

        // initialize sums
        $s = array_fill_keys([
            'consultation','laboratoire','img','hospitalisation',
            'procedures','ambulance','consommable','med'
        ], 0.0);

        // sum line-items
        $itemsStmt->execute([
            'period'=>$period,
            'date'  =>$date,
            'cid'   =>$cid
        ]);
        while ($it = $itemsStmt->fetch(PDO::FETCH_ASSOC)) {
            $amt = $it['quantity'] * $it['unityp'];
            switch ($it['type']) {
                case 'consultation':    $s['consultation']   += $amt; break;
                case 'laboratoire':     $s['laboratoire']    += $amt; break;
                case 'img':             $s['img']            += $amt; break;
                case 'hospitalisation': $s['hospitalisation']+= $amt; break;
                case 'soins':           $s['procedures']     += $amt; break;
                case 'ambulance':       $s['ambulance']      += $amt; break;
                case 'consommable':     $s['consommable']    += $amt; break;
                case 'med':             $s['med']            += $amt; break;
            }
        }

        // grand total
        $total = array_sum($s);

        // format helper
        $fmt = fn($v) => $v>0
            ? number_format($v,0,',',' ')." FRW"
            : '';

        // assemble row
        $results[] = [
            'no'             => $no,
            'client_id'      => $cid,
            'date'           => $date,
            'beneficiary'    => $cl['beneficiary'] ?? '',
            'consultation'   => $fmt($s['consultation']),
            'laboratory'     => $fmt($s['laboratoire']),
            'imaging'        => $fmt($s['img']),
            'hospitalisation'=> $fmt($s['hospitalisation']),
            'procedures'     => $fmt($s['procedures']),
            'ambulance'      => $fmt($s['ambulance']),
            'consumables'    => $fmt($s['consommable']),
            'medicines'      => $fmt($s['med']),
            'total_amount'   => $fmt($total),
        ];
    }

    sendResponse('success',$results);

} catch (PDOException $e) {
    sendResponse('error','Database error: '.$e->getMessage());
}
