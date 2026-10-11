<?php
/**
 * api/cashier/analysis/notPaidItems.php
 *
 * Returns a paginated list of clients with unpaid items for a given date.
 * Input (JSON POST):
 *   - date: YYYY-MM-DD
 *   - page: integer (default 1)
 *
 * Response:
 * {
 *   status: "success",
 *   data: {
 *     page, per_page, total_records, total_pages,
 *     records: [
 *       { no, client_id, beneficiary, insurance, items: [{ description, quantity, unit_price, total }], due }
 *     ],
 *     total_due_all
 *   }
 * }
 *
 * @package MedisoftV2\Api\Analysis
 */

session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../../../config/db.php';

function sendResponse(string $status, $data): void {
    echo json_encode(['status'=>$status,'data'=>$data]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse('error','Only POST allowed');
}

$input = json_decode(file_get_contents('php://input'), true) ?: [];
$date  = $input['date'] ?? null;
$page  = max(1, (int)($input['page'] ?? 1));
$perPage = 7;

if (!$date) {
    sendResponse('error','`date` is required');
}

try {
    // 1) count distinct clients
    $countStmt = $pdo->prepare("
        SELECT COUNT(DISTINCT client_id) 
          FROM orders 
         WHERE date = :date 
           AND status != 1 
           AND item NOT IN (288)
    ");
    $countStmt->execute(['date'=>$date]);
    $totalRecords = (int)$countStmt->fetchColumn();
    $totalPages   = (int)ceil($totalRecords / $perPage);
    $offset       = ($page - 1) * $perPage;

    // 2) fetch paginated client list
    $listStmt = $pdo->prepare("
        SELECT c.client_id, c.beneficiary, c.insurance 
          FROM orders o
          JOIN clients c ON o.client_id = c.client_id
         WHERE o.date = :date 
           AND o.status != 1 
           AND o.item NOT IN (288)
         GROUP BY c.client_id, c.beneficiary, c.insurance
         ORDER BY c.client_id DESC
         LIMIT :lim OFFSET :off
    ");
    $listStmt->bindValue('date', $date);
    $listStmt->bindValue('lim',  $perPage, PDO::PARAM_INT);
    $listStmt->bindValue('off',  $offset,  PDO::PARAM_INT);
    $listStmt->execute();

    $records = [];
    $no = $offset + 1;
    $totalDueAll = 0;

    while ($row = $listStmt->fetch(PDO::FETCH_ASSOC)) {
        $cid  = (int)$row['client_id'];
        $items = [];
        $due = 0;

        // fetch this client's unpaid orders
        $itemStmt = $pdo->prepare("
            SELECT item, type, quantity, unityp 
              FROM orders 
             WHERE client_id = :cid 
               AND date = :date 
               AND status != 1 
               AND item NOT IN (288)
        ");
        $itemStmt->execute(['cid'=>$cid, 'date'=>$date]);

        while ($i = $itemStmt->fetch(PDO::FETCH_ASSOC)) {
            $desc = $i['item'];
            // resolve description
            if ($i['type']==='consommable') {
                $q = $pdo->prepare("SELECT name_consommable FROM consommables WHERE id=:id");
                $q->execute(['id'=>$i['item']]);
                $desc = $q->fetchColumn() ?: $desc;
            } elseif ($i['type']==='med') {
                $q = $pdo->prepare("SELECT description FROM products WHERE prod_id=:id");
                $q->execute(['id'=>$i['item']]);
                $desc = $q->fetchColumn() ?: $desc;
            } elseif ($i['type']==='TM') {
                $desc = $i['item']==='MUSA-TM'
                      ? 'MUSA-TM'
                      : 'TM‑'+$i['item'];
            } else {
                $q = $pdo->prepare("SELECT act FROM acts WHERE act_id=:id");
                $q->execute(['id'=>$i['item']]);
                $desc = $q->fetchColumn() ?: $desc;
            }

            $qty   = (float)$i['quantity'];
            $unit  = (float)$i['unityp'];
            $tot   = $qty * $unit;
            $due  += $tot;
            $items[] = [
                'description' => $desc,
                'quantity'    => $qty,
                'unit_price'  => number_format($unit,0,'.',',').' FRW',
                'total'       => number_format($tot,0,'.',',').' FRW'
            ];
        }

        $totalDueAll += $due;
        $records[] = [
            'no'           => $no++,
            'client_id'    => $cid,
            'beneficiary'  => $row['beneficiary'],
            'insurance'    => $row['insurance'],
            'items'        => $items,
            'due'          => number_format($due,0,'.',',').' FRW'
        ];
    }

    sendResponse('success', [
        'page'           => $page,
        'per_page'       => $perPage,
        'total_records'  => $totalRecords,
        'total_pages'    => $totalPages,
        'records'        => $records,
        'total_due_all'  => number_format($totalDueAll,0,'.',',').' FRW'
    ]);

} catch (PDOException $e) {
    sendResponse('error','Database error: '.$e->getMessage());
}
