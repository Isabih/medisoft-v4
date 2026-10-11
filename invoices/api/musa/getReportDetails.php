<?php
/**
 * api/invoices/getReportDetails.php
 *
 * GET parameters:
 *   ?period=April-2025
 *
 * Returns a detailed “Mutuelle de Santé / MUSA” bill for that period,
 * including per-category line-item arrays, total_details, tm_details, etc.
 *
 * @package MedisoftV2\Api\Invoices
 */

session_start();
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors',1);
error_reporting(E_ALL);

require_once __DIR__.'/../../../config/db.php';

function sendResponse(string $status, $data): void {
    echo json_encode(['status'=>$status,'data'=>$data], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    // 1) Read & validate GET param
    $inPeriod = trim($_GET['period'] ?? '');
    if (!preg_match('/^[A-Za-z]+-\d{4}$/', $inPeriod)) {
        sendResponse('error', 'Invalid or missing "period" query parameter. Use “MonthName-YYYY” format, e.g. April-2025');
    }
    $dbPeriod = $inPeriod;

    // 2) Query distinct client/date combos
    $comboStmt = $pdo->prepare("
        SELECT DISTINCT client_id, date
          FROM orders
         WHERE period = :period
           AND (insured = 1 OR item = 'MUSA-TM')
    ");
    $comboStmt->execute(['period' => $dbPeriod]);
    $combos = $comboStmt->fetchAll(PDO::FETCH_ASSOC);

    // 3) Prepare lookups
    $clientStmt = $pdo->prepare("
        SELECT categorie, insurance_code, beneficiary
          FROM clients
         WHERE client_id = :cid
           AND insurance = 'MUSA'
    ");
    $orderStmt  = $pdo->prepare("
        SELECT type, quantity, unityp, insured, item
          FROM orders
         WHERE client_id = :cid
           AND date      = :date
           AND period    = :period
           AND (insured = 1 OR item = 'MUSA-TM')
    ");
    $actStmt    = $pdo->prepare("SELECT act FROM acts WHERE act_id = :id LIMIT 1");
    $consStmt   = $pdo->prepare("SELECT name_consommable FROM consommables WHERE id = :id LIMIT 1");
    $prodStmt   = $pdo->prepare("SELECT description FROM products WHERE prod_id = :id LIMIT 1");

    $categories = [
        'consultation'     => 'Consultation',
        'laboratoire'      => 'Laboratory',
        'img'              => 'Imaging',
        'hospitalisation'  => 'Hospitalization',
        'procedures'       => 'Procedures',
        'ambulance'        => 'Ambulance',
        'consommable'      => 'Consumables',
        'med'              => 'Medicines'
    ];

    // 4) Build results
    $results = [];
    $no = 0;

    foreach ($combos as $c) {
        $cid  = (int)$c['client_id'];
        $date = $c['date'];

        $clientStmt->execute(['cid' => $cid]);
        $cl = $clientStmt->fetch(PDO::FETCH_ASSOC);
        if (!$cl) continue;

        $cat     = (int)$cl['categorie'];
        $insCode = $cl['insurance_code'];
        $ben     = $cl['beneficiary'];

        // sums & details
        $sums    = array_fill_keys(array_keys($categories), 0.0);
        $details = array_fill_keys(array_keys($categories), []);

        $orderStmt->execute([
            'cid'    => $cid,
            'date'   => $date,
            'period' => $dbPeriod
        ]);
        while ($r = $orderStmt->fetch(PDO::FETCH_ASSOC)) {
            $type = $r['type'];
            if (!isset($sums[$type])) continue;
            $qty = (float)$r['quantity'];
            $up  = (float)$r['unityp'];
            $amt = $qty * $up;

            // description lookup
            switch ($type) {
                case 'consultation': case 'laboratoire':
                case 'img': case 'hospitalisation':
                case 'procedures': case 'ambulance':
                    $actStmt->execute(['id' => $r['item']]);
                    $desc = $actStmt->fetchColumn() ?: $r['item'];
                    break;
                case 'consommable':
                    $consStmt->execute(['id' => $r['item']]);
                    $desc = $consStmt->fetchColumn() ?: $r['item'];
                    break;
                case 'med':
                    $prodStmt->execute(['id' => $r['item']]);
                    $desc = $prodStmt->fetchColumn() ?: $r['item'];
                    break;
                default:
                    $desc = $r['item'];
            }

            $sums[$type]     += $amt;
            $details[$type][] = [
                'description' => $desc,
                'quantity'    => $qty,
                'unit_price'  => number_format($up,0,',',' ').' FRW',
                'amount'      => number_format($amt,0,',',' ').' FRW',
            ];
        }

        $total  = array_sum($sums);
        $tm     = ($cat === 1 || $sums['consultation'] == 0) ? 0 : 200;
        $tmAmb  = $sums['ambulance'] * 0.1;
        $tm    += $tmAmb;
        $net    = $total - $tm;

        $no++;
        $row = [
            'no'             => $no,
            'client_id'      => $cid,
            'date'           => $date,
            'category'       => $cat,
            'insurance_code' => $insCode,
            'beneficiary'    => $ben,
        ];

        // per-category
        foreach ($categories as $key => $label) {
            $row["{$key}_cost"]    = $sums[$key] > 0
                ? number_format($sums[$key],0,',',' ').' FRW'
                : '';
            $row["{$key}_details"] = $details[$key];
        }

        // total_details
        $totalDetails = [];
        foreach ($categories as $key => $label) {
            $totalDetails[] = [
                'label'  => $key,
                'amount' => $sums[$key] > 0
                    ? number_format($sums[$key],0,',',' ').' FRW'
                    : ''
            ];
        }
        $totalDetails[] = [
            'label'  => 'grand_total',
            'amount' => $total>0 
                ? number_format($total,0,',',' ').' FRW'
                : ''
        ];
        $row['total_details'] = $totalDetails;

        // tm_details
        $tmDetails = [];
        if ($tmAmb > 0) {
            $tmDetails[] = [
                'label'  => 'ambulance_10%',
                'amount' => number_format($tmAmb,0,',',' ').' FRW'
            ];
        }
        if ($tm > 0 && $tmAmb == 0) {
            $tmDetails[] = [
                'label'  => 'base_tm',
                'amount' => number_format($tm,0,',',' ').' FRW'
            ];
        }
        $row['tm_fee']     = $tm>0 
            ? number_format($tm,0,',',' ').' FRW'
            : '';
        $row['tm_details'] = $tmDetails;

        $row['net_payable'] = $net>0 
            ? number_format($net,0,',',' ').' FRW' 
            : '';

        $results[] = $row;
    }

    sendResponse('success', $results);

} catch (PDOException $e) {
    sendResponse('error', 'Database error: '.$e->getMessage());
}
