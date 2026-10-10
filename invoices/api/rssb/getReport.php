<?php
/**
 * api/invoices/rssb/getReport.php
 *
 * GET parameters:
 *   ?period=April-2025
 *
 * Returns JSON array of:
 *   - one element per client/date in that period with insurance='RSSB'
 *   - demographic fields (age, sex, beneficiary, affiliate, etc.)
 *   - cost breakdown by category
 *   - 15% and 85% splits of total amount
 *
 * @package MedisoftV2\Api\Invoices\RSSB
 */

session_start();
header('Content-Type: application/json; charset=utf-8');
// DEV only — disable in production
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../../config/db.php';

function sendResponse(string $status, $data): void {
    echo json_encode(['status'=>$status,'data'=>$data], JSON_UNESCAPED_UNICODE);
    exit;
}

// 1) Validate period format
$inPeriod = trim($_GET['period'] ?? '');
if (!preg_match('/^[A-Za-z]+-\d{4}$/', $inPeriod)) {
    sendResponse('error', 'Invalid or missing "period" query parameter. Use “MonthName-YYYY” format, e.g. April-2025');
}
$period = $inPeriod;

try {
    // 2) Fetch all distinct dates for that period
    $dateStmt = $pdo->prepare("SELECT DISTINCT date FROM orders WHERE period = :period ORDER BY date ASC");
    $dateStmt->execute(['period' => $period]);
    $dates = $dateStmt->fetchAll(PDO::FETCH_COLUMN);

    // 3) Prepare the client+date combos
    $comboStmt = $pdo->prepare(<<<'SQL'
        SELECT DISTINCT
            o.client_id,
            o.date
          FROM orders AS o
          JOIN clients AS c ON o.client_id = c.client_id
         WHERE o.period    = :period
           AND c.insurance = 'RSSB'
           AND o.insured   = 1
        ORDER BY o.date, o.client_id
    SQL
    );

    // 4) Prepare per‐combo items lookup
    $itemsStmt = $pdo->prepare(<<<'SQL'
        SELECT type, item, quantity, unityp
          FROM orders
         WHERE period     = :period
           AND date       = :date
           AND client_id  = :cid
           AND insured    = 1
    SQL
    );

    // 5) Prepare client info lookup
    $clientStmt = $pdo->prepare(<<<'SQL'
        SELECT 
            c.client_id,
            c.serie,
            c.insurance_code,
            c.age,
            c.sex,
            c.beneficiary,
            c.adherent,
            c.department_aff
          FROM clients AS c
         WHERE c.client_id = :cid
           AND c.insurance = 'RSSB'
         LIMIT 1
    SQL
    );

    $results = [];
    $no      = 0;

    // For each combo row
    $comboStmt->execute(['period' => $period]);
    while ($combo = $comboStmt->fetch(PDO::FETCH_ASSOC)) {
        $no++;
        $cid  = (int)$combo['client_id'];
        $date = $combo['date'];

        // client details
        $clientStmt->execute(['cid' => $cid]);
        $cl = $clientStmt->fetch(PDO::FETCH_ASSOC);
        if (!$cl) {
            // skip if somehow not RSSB
            continue;
        }

        // sums
        $tcons  = $tlab = $timg = $thosp = $tacts = $tconso = $tmed = $tambu = 0;

        // fetch items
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
                case 'consommable':
                    // treat item '45' as ambulance
                    if ((string)$it['item'] === '45') {
                        $tambu += $amt;
                    } else {
                        $tconso += $amt;
                    }
                    break;
                case 'med':             $tmed   += $amt; break;
                case 'ambulance':       $tambu  += $amt; break;
            }
        }

        $total = $tcons + $tlab + $timg + $thosp + $tacts + $tconso + $tmed + $tambu;
        $pct15 = $total * 0.15;
        $pct85 = $total * 0.85;

        // build response row
        $results[] = [
            'no'                     => $no,
            'date'                   => $date,
            'client_id'              => $cid,
            'voucher_identification' => $cl['serie'] ?? '',
            'insurance_code'         => $cl['insurance_code'] ?? '',
            'age'                    => $cl['age'] ?? '',
            'sex'                    => $cl['sex'] ?? '',
            'beneficiary'            => $cl['beneficiary'] ?? '',
            'adherent'               => $cl['adherent'] ?? '',
            'department_aff'         => $cl['department_aff'] ?? '',

            'consultation'           => $tcons  ? number_format($tcons,0,',',' ') . ' FRW' : '',
            'laboratoire'            => $tlab   ? number_format($tlab,0,',',' ') . ' FRW' : '',
            'imaging'                => $timg   ? number_format($timg,0,',',' ') . ' FRW' : '',
            'hospitalisation'        => $thosp  ? number_format($thosp,0,',',' ') . ' FRW' : '',
            'procedures'             => $tacts  ? number_format($tacts,0,',',' ') . ' FRW' : '',
            'consumables'            => $tconso ? number_format($tconso,0,',',' ') . ' FRW' : '',
            'ambulance'              => $tambu  ? number_format($tambu,0,',',' ') . ' FRW' : '',
            'medicines'              => $tmed   ? number_format($tmed,0,',',' ') . ' FRW' : '',

            'total_amount'           => $total  ? number_format($total,0,',',' ') . ' FRW' : '',
            'share_15_pct'           => $pct15  ? number_format($pct15,0,',',' ') . ' FRW' : '',
            'share_85_pct'           => $pct85  ? number_format($pct85,0,',',' ') . ' FRW' : '',
        ];
    }

    sendResponse('success', $results);

} catch (PDOException $e) {
    sendResponse('error', 'Database error: ' . $e->getMessage());
}