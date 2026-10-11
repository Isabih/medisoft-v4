<?php
/**
 * api/invoices/mediplan/getReport.php
 *
 * GET parameters:
 *   ?period=MonthName-YYYY  e.g. April-2025
 *
 * Returns, for each date+client in that period (Mediplan insured):
 * a breakdown of costs by category and the Mediplan share.
 *
 * @package MedisoftV2\Api\Invoices\Mediplan
 */

session_start();
header('Content-Type: application/json; charset=utf-8');
// DEV only — disable in production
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

// Validate period format MonthName-YYYY
$inPeriod = trim($_GET['period'] ?? '');
if (!preg_match('/^[A-Za-z]+-\d{4}$/', $inPeriod)) {
    sendResponse('error', 'Invalid or missing "period" query parameter. Use “MonthName-YYYY” format, e.g. April-2025');
}
$period = $inPeriod;

try {
    // 1) Distinct date+client combos for Mediplan
    $comboStmt = $pdo->prepare(<<<'SQL'
        SELECT DISTINCT o.client_id, o.date
          FROM orders o
          JOIN clients c ON o.client_id = c.client_id
         WHERE o.period   = :period
           AND c.insurance = 'MEDIPLAN'
           AND o.insured   = 1
         ORDER BY o.date ASC, o.client_id ASC
    SQL
    );

    // 2) Client lookup
    $clientStmt = $pdo->prepare(<<<'SQL'
        SELECT
            client_id,
            serie             AS feuille,
            police            AS police_no,
            insurance_code    AS affiliation,
            age,
            sex,
            beneficiary,
            adherent,
            department_aff,
            categorie
          FROM clients
         WHERE client_id = :cid
           AND insurance = 'MEDIPLAN'
         LIMIT 1
    SQL
    );

    // 3) Line-items per combo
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

    // Execute combos
    $comboStmt->execute(['period' => $period]);
    while ($combo = $comboStmt->fetch(PDO::FETCH_ASSOC)) {
        $no++;
        $cid  = (int)$combo['client_id'];
        $date = $combo['date'];

        // Fetch client details
        $clientStmt->execute(['cid' => $cid]);
        $cl = $clientStmt->fetch(PDO::FETCH_ASSOC);
        if (!$cl) {
            // skip if not found
            continue;
        }

        // Sum per type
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

        // Totals
        $total   = $tcons + $tlab + $timg + $thosp + $tacts + $tconso + $tmed;
        // Mediplan share: (100 - categorie)%
        $cat     = (int)$cl['categorie'];
        $share   = $total * ((100 - $cat) / 100);

        // Format helper
        $fmt = fn($v) => $v > 0 ? number_format($v,0,',',' ') . ' FRW' : '';

        // Assemble
        $results[] = [
            'no'               => $no,
            'client_id'        => $cid,
            'date'             => $date,
            'feuille'          => $cl['feuille'] ?? '',
            'police_no'        => $cl['police_no'] ?? '',
            'affiliation'      => $cl['affiliation'] ?? '',
            'age'              => $cl['age'] ?? '',
            'sex'              => $cl['sex'] ?? '',
            'beneficiary'      => $cl['beneficiary'] ?? '',
            'adherent'         => $cl['adherent'] ?? '',
            'department_aff'   => $cl['department_aff'] ?? '',

            'consultation'     => $fmt($tcons),
            'laboratory'       => $fmt($tlab),
            'imaging'          => $fmt($timg),
            'hospitalisation'  => $fmt($thosp),
            'procedures'       => $fmt($tacts),
            'ambulance'        => $fmt($tambu),
            'consumables'      => $fmt($tconso),
            'medicines'        => $fmt($tmed),

            'total_amount'     => $fmt($total),
            'mediplan_share'   => $fmt($share),
        ];
    }

    sendResponse('success', $results);

} catch (PDOException $e) {
    sendResponse('error', 'Database error: ' . $e->getMessage());
}
