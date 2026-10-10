<?php
/**
 * api/invoices/misur/getReport.php
 *
 * GET parameter:
 *   ?period=MonthName-YYYY   e.g. April-2025
 *
 * Returns a summary of all MIS.UR-insured invoices for the given period.
 * For each date & client:
 *   - client details (ID, affiliation code, age, sex, beneficiary, phone)
 *   - costs broken down by category (consultation, laboratory, imaging, hospitalization,
 *     procedures, ambulance, consumables, medicines)
 *   - total amount
 *
 * All monetary values are formatted as “1 234 FRW”. Empty string if zero.
 *
 * @package MedisoftV2\Api\Invoices\MISUR
 */

session_start();
header('Content-Type: application/json; charset=utf-8');
// Enable errors in development (disable in production)
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../../config/db.php';

/**
 * Send JSON response and exit.
 */
function sendResponse(string $status, $data): void {
    echo json_encode(['status' => $status, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

// 1) Validate & parse period
$inPeriod = trim($_GET['period'] ?? '');
if (!preg_match('/^[A-Za-z]+-\d{4}$/', $inPeriod)) {
    sendResponse('error', 'Invalid or missing "period" query parameter. Use “MonthName-YYYY” format, e.g. April-2025');
}
$period = $inPeriod;

try {
    // 2) Prepare statements

    // 2a) distinct date+client combos for MIS.UR (insurance code 'UR')
    $comboStmt = $pdo->prepare(<<<'SQL'
        SELECT DISTINCT o.client_id, o.date
          FROM orders o
          JOIN clients c ON o.client_id = c.client_id
         WHERE o.period    = :period
           AND c.insurance = 'UR'
           AND o.insured   = 1
         ORDER BY o.date ASC, o.client_id ASC
    SQL
    );

    // 2b) fetch client info
    $clientStmt = $pdo->prepare(<<<'SQL'
        SELECT
            client_id,
            insurance_code AS affiliation,
            age, sex, beneficiary, tel
          FROM clients
         WHERE client_id = :cid
           AND insurance = 'UR'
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

    // 3) Execute and assemble results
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
            continue; // skip if not MIS.UR
        }

        // initialize sums
        $t = [
            'consultation'   => 0.0,
            'laboratoire'    => 0.0,
            'img'            => 0.0,
            'hospitalisation'=> 0.0,
            'soins'          => 0.0,
            'ambulance'      => 0.0,
            'consommable'    => 0.0,
            'med'            => 0.0,
        ];

        $itemsStmt->execute([
            'period' => $period,
            'date'   => $date,
            'cid'    => $cid,
        ]);
        while ($it = $itemsStmt->fetch(PDO::FETCH_ASSOC)) {
            $amt = $it['quantity'] * $it['unityp'];
            switch ($it['type']) {
                case 'consultation':    $t['consultation']    += $amt; break;
                case 'laboratoire':     $t['laboratoire']     += $amt; break;
                case 'img':             $t['img']             += $amt; break;
                case 'hospitalisation': $t['hospitalisation'] += $amt; break;
                case 'soins':           $t['soins']           += $amt; break;
                case 'ambulance':       $t['ambulance']       += $amt; break;
                case 'consommable':     $t['consommable']     += $amt; break;
                case 'med':             $t['med']             += $amt; break;
            }
        }

        // compute total
        $total = array_sum($t);

        // helper to format or empty
        $fmt = fn($v) => $v > 0
            ? number_format($v, 0, ',', ' ') . ' FRW'
            : '';

        // build row
        $results[] = [
            'no'                   => $no,
            'client_id'            => $cid,
            'date'                 => $date,
            'affiliation'          => $cl['affiliation'],
            'age'                  => $cl['age'],
            'sex'                  => $cl['sex'],
            'beneficiary'          => $cl['beneficiary'],
            'phone'                => $cl['tel'],

            'consultation'         => $fmt($t['consultation']),
            'laboratory'           => $fmt($t['laboratoire']),
            'imaging'              => $fmt($t['img']),
            'hospitalisation'      => $fmt($t['hospitalisation']),
            'procedures'           => $fmt($t['soins']),
            'ambulance'            => $fmt($t['ambulance']),
            'consumables'          => $fmt($t['consommable']),
            'medicines'            => $fmt($t['med']),

            'total_amount'         => $fmt($total),
        ];
    }

    sendResponse('success', $results);

} catch (PDOException $e) {
    sendResponse('error', 'Database error: ' . $e->getMessage());
}
