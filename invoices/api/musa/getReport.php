<?php
/**
 * api/invoices/musa/getReport.php
 *
 * GET parameters:
 *   ?period=April-2025
 *
 * Returns a JSON array of vouchers for that period:
 *  - one element per voucher_no/date/client
 *  - costs broken out by category
 *  - total amount, TM fee, and net payable
 *
 * @package MedisoftV2\Api\Vouchers
 */

session_start();
header('Content-Type: application/json; charset=utf-8');
// dev-only error reporting
ini_set('display_errors',1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../../config/db.php';

function sendResponse(string $status, $data): void {
    echo json_encode(['status'=>$status, 'data'=>$data], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    // 1) validate period
    $in = trim($_GET['period'] ?? '');
    if (!$in || !strtotime(str_replace('-', ' ', $in))) {
        sendResponse('error', 'Missing or invalid period. Use e.g. ?period=April-2025');
    }
    // normalize to DB value
    $period = $in;

    // 2) fetch all distinct voucher combos
    $comboStmt = $pdo->prepare(<<<'SQL'
        SELECT DISTINCT
            o.voucher_no,
            o.client_id,
            o.date,
            c.categorie,
            c.beneficiary,
            c.famille,
            c.age,
            c.sex,
            c.chef,
            c.insurance_code
          FROM orders AS o
          JOIN clients AS c ON o.client_id = c.client_id
         WHERE o.period        = :period
           AND c.insurance     = 'MUSA'
           AND o.voucher_no   != 0
           AND (o.insured = 1 OR o.item = 'MUSA-TM')
         ORDER BY o.date ASC, o.voucher_no ASC
    SQL
    );
    $comboStmt->execute(['period' => $period]);
    $combos = $comboStmt->fetchAll(PDO::FETCH_ASSOC);

    // 3) prepare per-voucher items lookup
    $itemStmt = $pdo->prepare(<<<'SQL'
        SELECT type, quantity, unityp, insured, item
          FROM orders
         WHERE client_id  = :cid
           AND date       = :date
           AND period     = :period
           AND voucher_no = :vno
    SQL
    );

    $results = [];
    $no = 0;

    foreach ($combos as $row) {
        $no++;
        $cid    = (int)$row['client_id'];
        $vno    = $row['voucher_no'];
        $date   = $row['date'];
        $cat    = (int)$row['categorie'];

        // sums
        $tcons = $tlab = $timg = $thosp = $tacts = $tconso = $tmed = $tamb = $tmoder = 0;

        $itemStmt->execute([
            'cid'    => $cid,
            'date'   => $date,
            'period' => $period,
            'vno'    => $vno
        ]);
        while ($it = $itemStmt->fetch(PDO::FETCH_ASSOC)) {
            $amt = $it['quantity'] * $it['unityp'];
            if ($it['type'] === 'TM' && $it['insured']==0 && $it['item']==='MUSA-TM') {
                $tmoder += $it['unityp'];
            }
            if ($it['insured']==1) {
                switch ($it['type']) {
                    case 'consultation':    $tcons  += $amt; break;
                    case 'laboratoire':     $tlab   += $amt; break;
                    case 'img':             $timg   += $amt; break;
                    case 'hospitalisation': $thosp  += $amt; break;
                    case 'soins':           $tacts  += $amt; break;
                    case 'consommable':     $tconso += $amt; break;
                    case 'med':             $tmed   += $amt; break;
                    case 'ambulance':
                        $tamb += $amt;
                        break;
                }
            }
        }

        // total & fees
        $total   = $tcons + $tlab + $timg + $thosp + $tacts + $tconso + $tmed + $tamb;
        $tm      = $tmoder;
        // ambulance 10% if cat>1
        if ($tamb>0 && $cat>1) {
            $tm += $tamb * 0.10;
        }
        $net = $total - $tm;

        // build row
        $results[] = [
            'no'               => $no,
            'voucher_no'       => $vno,
            'client_id'        => $cid,
            'date'             => $date,
            'category'         => $cat,
            'beneficiary'      => $row['beneficiary'],
            'famille'          => $row['famille'],
            'age'              => $row['age'],
            'sex'              => $row['sex'],
            'chef'             => $row['chef'],
            'insurance_code'   => $row['insurance_code'],

            // costs (formatted or blank)
            'consultation'     => $tcons  > 0 ? number_format($tcons,0,',',' ') . ' FRW' : '',
            'laboratoire'      => $tlab   > 0 ? number_format($tlab,0,',',' ') . ' FRW' : '',
            'imaging'          => $timg   > 0 ? number_format($timg,0,',',' ') . ' FRW' : '',
            'hospitalisation'  => $thosp  > 0 ? number_format($thosp,0,',',' ') . ' FRW' : '',
            'procedures'       => $tacts  > 0 ? number_format($tacts,0,',',' ') . ' FRW' : '',
            'ambulance'        => $tamb   > 0 ? number_format($tamb,0,',',' ') . ' FRW' : '',
            'consumables'      => $tconso > 0 ? number_format($tconso,0,',',' ') . ' FRW' : '',
            'medicines'        => $tmed   > 0 ? number_format($tmed,0,',',' ') . ' FRW' : '',

            'total_amount'     => $total  > 0 ? number_format($total,0,',',' ') . ' FRW' : '',
            'tm_fee'           => $tm     > 0 ? number_format($tm,0,',',' ') . ' FRW' : '',
            'net_payable'      => $net    > 0 ? number_format($net,0,',',' ') . ' FRW' : '',
        ];
    }

    sendResponse('success', $results);

} catch (PDOException $e) {
    sendResponse('error', 'Database error: ' . $e->getMessage());
}
