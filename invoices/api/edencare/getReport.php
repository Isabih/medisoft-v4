<?php
/**
 * api/invoices/edecare/getReport.php
 *
 * GET /api/invoices/edecare/getReport.php?period=April-2025
 *
 * Returns a row per date+client for EDEN CARE:
 *  - client details (affiliation, age, sex, beneficiary, phone)
 *  - cost breakdown (consultation, lab, imaging, hospitalization, procedures, ambulance, consumables, medicines)
 *  - total, 15% share, 85% share
 *
 * @package MedisoftV2\Api\Invoices\EdenCare
 */

session_start();
header('Content-Type: application/json; charset=utf-8');

// DEV: enable errors; disable in production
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

// 1) Validate period format: MonthName-YYYY
$inPeriod = trim($_GET['period'] ?? '');
if (!preg_match('/^[A-Za-z]+-\d{4}$/', $inPeriod)) {
    sendResponse('error', 'Invalid or missing "period" parameter. Use “MonthName-YYYY” format, e.g. April-2025');
}
$period = $inPeriod;

try {
    // 2) Prepare statements

    // 2a) distinct client+date combos for EDEN CARE
    $comboStmt = $pdo->prepare(<<<'SQL'
        SELECT DISTINCT o.client_id, o.date
          FROM orders o
          JOIN clients c ON o.client_id = c.client_id
         WHERE o.period    = :period
           AND c.insurance = 'EDEN CARE'
           AND o.insured   = 1
         ORDER BY o.date ASC, o.client_id ASC
    SQL
    );

    // 2b) fetch client details
    $clientStmt = $pdo->prepare(<<<'SQL'
        SELECT
            insurance_code AS affiliation,
            age,
            sex,
            beneficiary,
            tel             AS phone
          FROM clients
         WHERE client_id = :cid
           AND insurance = 'EDEN CARE'
         LIMIT 1
    SQL
    );

    // 2c) fetch all orders for one combo
    $itemsStmt = $pdo->prepare(<<<'SQL'
        SELECT type, quantity, unityp
          FROM orders
         WHERE period     = :period
           AND date       = :date
           AND client_id  = :cid
           AND insured    = 1
    SQL
    );

    // 3) Iterate combos, aggregate
    $comboStmt->execute(['period' => $period]);
    $results = [];
    $no = 0;

    while ($combo = $comboStmt->fetch(PDO::FETCH_ASSOC)) {
        $no++;
        $cid  = (int)$combo['client_id'];
        $date = $combo['date'];

        // client info
        $clientStmt->execute(['cid' => $cid]);
        $cl = $clientStmt->fetch(PDO::FETCH_ASSOC);
        if (!$cl) {
            continue; // skip if not found
        }

        // initialize sums
        $tcons  = $tlab = $timg = $thosp = $tacts = $tambu = $tconso = $tmed = 0.0;

        // sum orders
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

        // totals and shares
        $total   = $tcons + $tlab + $timg + $thosp + $tacts + $tconso + $tmed + $tambu;
        $share15 = $total * 0.15;
        $share85 = $total * 0.85;

        // format helper
        $fmt = fn($v) => $v > 0 
            ? number_format($v, 0, ',', ' ') . ' FRW'
            : '';

        // assemble row
        $results[] = [
            'no'                => $no,
            'client_id'         => $cid,
            'date'              => $date,
            'affiliation'       => $cl['affiliation'],
            'age'               => $cl['age'],
            'sex'               => $cl['sex'],
            'beneficiary'       => $cl['beneficiary'],
            'phone'             => $cl['phone'],

            'consultation'      => $fmt($tcons),
            'laboratory'        => $fmt($tlab),
            'imaging'           => $fmt($timg),
            'hospitalisation'   => $fmt($thosp),
            'procedures'        => $fmt($tacts),
            'ambulance'         => $fmt($tambu),
            'consumables'       => $fmt($tconso),
            'medicines'         => $fmt($tmed),

            'total_amount'      => $fmt($total),
            'share_15_pct'      => $fmt($share15),
            'share_85_pct'      => $fmt($share85),
        ];
    }

    sendResponse('success', $results);

} catch (PDOException $e) {
    sendResponse('error', 'Database error: ' . $e->getMessage());
}
