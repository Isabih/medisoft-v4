<?php
/**
 * api/invoices/mmi/getReport.php
 *
 * GET parameters:
 *   ?period=MonthName-YYYY  e.g. April-2025
 *
 * Returns, for each date+client in that period (MMI insured),
 * a breakdown of costs by category, plus TM fee (15%) and net (85%).
 *
 * @package MedisoftV2\Api\Invoices\MMI
 */

session_start();
header('Content-Type: application/json; charset=utf-8');
// DEV only — disable in production
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../../config/db.php';

/**
 * Send a JSON response and exit.
 */
function sendResponse(string $status, $data): void {
    echo json_encode(['status' => $status, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

// 1) Validate & normalize period
$inPeriod = trim($_GET['period'] ?? '');
if (!preg_match('/^[A-Za-z]+-\d{4}$/', $inPeriod)) {
    sendResponse('error', 'Invalid or missing "period" query parameter. Use “MonthName-YYYY” format, e.g. April-2025');
}
$period = $inPeriod;

try {
    // 2) Prepare statements
    // 2a) distinct combos of client+date for MMI
    $comboStmt = $pdo->prepare(<<<'SQL'
        SELECT DISTINCT o.client_id, o.date
          FROM orders o
          JOIN clients c ON o.client_id = c.client_id
         WHERE o.period     = :period
           AND c.insurance  = 'MMI'
           AND o.insured    = 1
         ORDER BY o.date ASC, o.client_id ASC
    SQL
    );

    // 2b) client info
    $clientStmt = $pdo->prepare(<<<'SQL'
        SELECT
            client_id,
            serie            AS feuille,
            insurance_code   AS affiliation,
            adherent,
            beneficiary,
            categorie
          FROM clients
         WHERE client_id = :cid
           AND insurance = 'MMI'
         LIMIT 1
    SQL
    );

    // 2c) per-combo orders
    $itemsStmt = $pdo->prepare(<<<'SQL'
        SELECT type, quantity, unityp
          FROM orders
         WHERE period     = :period
           AND date       = :date
           AND client_id  = :cid
           AND insured    = 1
    SQL
    );

    // 3) Fetch & assemble
    $results = [];
    $no = 0;

    $comboStmt->execute(['period' => $period]);
    while ($combo = $comboStmt->fetch(PDO::FETCH_ASSOC)) {
        $no++;
        $cid  = (int)$combo['client_id'];
        $date = $combo['date'];

        // client details
        $clientStmt->execute(['cid' => $cid]);
        $cl = $clientStmt->fetch(PDO::FETCH_ASSOC);
        if (!$cl) {
            // no MMI client found, skip
            continue;
        }

        // sums by category
        $tcons  = $tlab = $timg = $thosp = $tacts = $tconso = $tmed = $tambu = 0.0;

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

        // compute totals and shares
        $total   = $tcons + $tlab + $timg + $thosp + $tacts + $tconso + $tmed + $tambu;
        $share15 = $total * 0.15;
        $share85 = $total * 0.85;

        // build one row
        $results[] = [
            'no'                 => $no,
            'client_id'          => $cid,
            'date'               => $date,
            'feuille'            => $cl['feuille'] ?? '',
            'affiliation'        => $cl['affiliation'] ?? '',
            'adherent'           => $cl['adherent'] ?? '',
            'beneficiary'        => $cl['beneficiary'] ?? '',
            'consultation'       => $tcons  ? number_format($tcons,0,',',' ') . ' FRW' : '',
            'laboratory'         => $tlab   ? number_format($tlab,0,',',' ') . ' FRW' : '',
            'imaging'            => $timg   ? number_format($timg,0,',',' ') . ' FRW' : '',
            'hospitalisation'    => $thosp  ? number_format($thosp,0,',',' ') . ' FRW' : '',
            'procedures'         => $tacts  ? number_format($tacts,0,',',' ') . ' FRW' : '',
            'ambulance'          => $tambu  ? number_format($tambu,0,',',' ') . ' FRW' : '',
            'consumables'        => $tconso ? number_format($tconso,0,',',' ') . ' FRW' : '',
            'medicines'          => $tmed   ? number_format($tmed,0,',',' ') . ' FRW' : '',
            'total_amount'       => $total  ? number_format($total,0,',',' ') . ' FRW' : '',
            'share_15_pct'       => $share15? number_format($share15,0,',',' ') . ' FRW' : '',
            'share_85_pct'       => $share85? number_format($share85,0,',',' ') . ' FRW' : '',
        ];
    }

    sendResponse('success', $results);

} catch (PDOException $e) {
    sendResponse('error', 'Database error: ' . $e->getMessage());
}
