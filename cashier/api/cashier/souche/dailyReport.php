<?php
/**
 * api/cashier/souche/dailyReport.php
 *
 * Returns either “copies des factures” or “relevé de caisse” for a given date.
 * POST body JSON:
 *   {
 *     "type": "souche"   // or "tableau"
 *     "date": "YYYY-MM-DD"
 *   }
 *
 * Response JSON for souche:
 * {
 *   "status": "success",
 *   "data": {
 *     "type": "souche",
 *     "date": "2025-01-01",
 *     "copies": [
 *       {
 *         "receipt_id": 32253,
 *         "client_id": 12,
 *         "beneficiary": "Alice Doe",
 *         "items": [
 *           {"description":"Paracetamol","quantity":2,"unit_price":100,"total":200},
 *           ...
 *         ],
 *         "total": 320
 *       },
 *       ...
 *     ],
 *     "total_all": 12400,
 *     "total_dettes": 500,
 *     "grand_total": 12900
 *   }
 * }
 *
 * Response JSON for tableau:
 * {
 *   "status": "success",
 *   "data": {
 *     "type": "tableau",
 *     "date": "2025-01-01",
 *     "rows": [
 *       {
 *         "receipt_id": 32253,
 *         "client_id": 12,
 *         "items": ["Paracetamol(2x100)=200", ...],
 *         "total": 320
 *       },
 *       ...
 *     ],
 *     "total_all": 12400,
 *     "total_dettes": 500,
 *     "grand_total": 12900
 *   }
 * }
 *
 * @package MedisoftV2\Api\Cashier\Invoice
 */

session_start();
header('Content-Type: application/json');
// Load PDO connection
require_once __DIR__ . '/../../../config/db.php';

function sendResponse(string $status, $data): void {
    echo json_encode(['status' => $status, 'data' => $data]);
    exit;
}

// Only POST allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse('error', 'Invalid request method. Use POST.');
}

// Parse JSON body
$input = json_decode(file_get_contents('php://input'), true) ?: [];
$type  = $input['type'] ?? null;
$date  = $input['date'] ?? null;

// Validate inputs
if (!in_array($type, ['souche','tableau'], true)) {
    sendResponse('error', 'Type must be "souche" or "tableau".');
}
if (!$date || !preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)) {
    sendResponse('error', 'Invalid or missing date.');
}

try {
    // 1) Fetch debts for the day
    $dStmt = $pdo->prepare("SELECT SUM(reste) AS total_dettes FROM dettes2 WHERE date = :date");
    $dStmt->execute(['date' => $date]);
    $detRow = $dStmt->fetch(PDO::FETCH_ASSOC);
    $totalDettes = (float)($detRow['total_dettes'] ?? 0);

    // Initialize accumulators
    $totalAll = 0;
    $copies   = [];
    $rows     = [];

    // 2) Fetch all receipts for that date
    $rStmt = $pdo->prepare(<<<'SQL'
        SELECT r.receipt_id, r.client_id, c.beneficiary, r.order_id
          FROM receipts r
          JOIN clients  c ON r.client_id = c.client_id
         WHERE r.receipt_date = :date
           AND r.active = 1
         ORDER BY r.receipt_id DESC
    SQL
    );
    $rStmt->execute(['date' => $date]);

    // Prepare item lookup
    $iStmt = $pdo->prepare(<<<'SQL'
        SELECT o.item, o.type, o.quantity, o.unityp
          FROM orders o
         WHERE o.order_id = :oid
           AND o.deleted = 0
    SQL
    );

    while ($r = $rStmt->fetch(PDO::FETCH_ASSOC)) {
        $receiptId = (int)$r['receipt_id'];
        $clientId  = (int)$r['client_id'];
        $benef    = $r['beneficiary'];
        $orderId   = (int)$r['order_id'];

        // fetch items
        $iStmt->execute(['oid' => $orderId]);
        $itemLines = [];
        $itemTotal = 0;

        while ($it = $iStmt->fetch(PDO::FETCH_ASSOC)) {
            $qty   = (float)$it['quantity'];
            $unit  = (float)$it['unityp'];
            $sum   = $qty * $unit;
            $desc  = (string)$it['item'];

            // lookup description
            if ($it['type']==='consommable') {
                $q = $pdo->prepare("SELECT name_consommable FROM consommables WHERE id=:id");
                $q->execute(['id'=>$it['item']]);
                $desc = $q->fetchColumn() ?: $desc;
            } elseif ($it['type']==='med') {
                $q = $pdo->prepare("SELECT description FROM products WHERE prod_id=:id");
                $q->execute(['id'=>$it['item']]);
                $desc = $q->fetchColumn() ?: $desc;
            } elseif ($it['type']==='TM') {
                $q = $pdo->prepare("SELECT act FROM acts WHERE act_id=:id");
                $q->execute(['id'=>$it['item']]);
                $act = $q->fetchColumn();
                $desc= $it['item']==='MUSA-TM'? 'MUSA-TM' : ('TM-'.($act?:$it['item']));
            } else {
                $q = $pdo->prepare("SELECT act FROM acts WHERE act_id=:id");
                $q->execute(['id'=>$it['item']]);
                $desc = $q->fetchColumn() ?: $desc;
            }

            if ($type==='souche') {
                $itemLines[] = [
                    'description' => $desc,
                    'quantity'    => $qty,
                    'unit_price'  => $unit,
                    'total'       => $sum
                ];
            } else { // tableau
                $itemLines[] = "{$desc}({$qty}x{$unit})={$sum}";
            }

            $itemTotal += $sum;
        }

        $totalAll += $itemTotal;

        if ($type==='souche') {
            $copies[] = [
                'receipt_id' => $receiptId,
                'client_id'  => $clientId,
                'beneficiary'=> $benef,
                'items'      => $itemLines,
                'total'      => $itemTotal
            ];
        } else {
            $rows[] = [
                'receipt_id' => $receiptId,
                'client_id'  => $clientId,
                'items'      => $itemLines,
                'total'      => $itemTotal
            ];
        }
    }

    // Assemble response
    $data = [
        'type'         => $type,
        'date'         => $date,
        'total_all'    => $totalAll,
        'total_dettes'=> $totalDettes,
        'grand_total' => $totalAll + $totalDettes
    ];
    if ($type==='souche') {
        $data['copies'] = $copies;
    } else {
        $data['rows'] = $rows;
    }

    sendResponse('success', $data);

} catch (PDOException $ex) {
    sendResponse('error', 'Database error: '.$ex->getMessage());
}
