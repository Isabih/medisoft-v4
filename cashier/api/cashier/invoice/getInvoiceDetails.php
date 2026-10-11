<?php
/**
 * api/cashier/invoice/getInvoiceDetails.php
 *
 * Returns full invoice details (header + line items) for one receipt.
 * Updated:
 *  - Uses `beneficiary` and `user` from clients table (not from orders).
 *  - Removes fetching user from `orders`.
 *
 * @package MedisoftV2\Api\Cashier\Invoice
 */

session_start();
header('Content-Type: application/json');

// Load PDO connection
require_once __DIR__ . '/../../../config/db.php';

/**
 * Send a JSON response then exit.
 *
 * @param string $status 'success' or 'error'
 * @param mixed  $data   payload or error message
 */
function sendResponse(string $status, $data): void {
    echo json_encode(['status' => $status, 'data' => $data]);
    exit;
}

// Only POST allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse('error', 'Invalid request method. Use POST.');
}

// Parse JSON body
$input     = json_decode(file_get_contents('php://input'), true) ?: [];
$receiptId = $input['receipt'] ?? null;

if (empty($receiptId)) {
    sendResponse('error', 'Missing receipt ID.');
}

try {
    // 1) Fetch receipt header + beneficiary + handling user from clients
    $hdrStmt = $pdo->prepare(<<<'SQL'
        SELECT 
            r.client_id,
            r.order_id,
            r.receipt_date,
            r.active,
            r.why,
            c.beneficiary,
            c.user AS handled_by
          FROM receipts AS r
          JOIN clients  AS c ON r.client_id = c.client_id
         WHERE r.receipt_id = :rid
         LIMIT 1
    SQL
    );
    $hdrStmt->execute(['rid' => $receiptId]);
    $hdr = $hdrStmt->fetch(PDO::FETCH_ASSOC);

    if (!$hdr) {
        sendResponse('error', 'Receipt not found.');
    }

    // Prepare header with formatted date, cancellation, beneficiary, and user
    $header = [
        'receipt_id'           => (int)$receiptId,
        'client_id'            => (int)$hdr['client_id'],
        'beneficiary'          => $hdr['beneficiary'] ?? 'UNKNOWN',
        'date'                 => $hdr['receipt_date'],
        'canceled'             => ($hdr['active'] == 0),
        'reason'               => $hdr['why'] ?? '',
        'user'                 => $hdr['handled_by'] ?? 'UNKNOWN',
        'grand_total_raw'      => 0,    // set below
        'grand_total_formatted'=> '',   // set below
    ];

    // 2) Fetch all line-items from orders
    $itemStmt = $pdo->prepare(<<<'SQL'
        SELECT 
            o.item,
            o.type,
            o.quantity,
            o.unityp
          FROM orders AS o
         WHERE o.order_id = :oid
           AND o.deleted = 0
    SQL
    );
    $itemStmt->execute(['oid' => $hdr['order_id']]);

    $items      = [];
    $grandTotal = 0;
    $no         = 1;

    while ($row = $itemStmt->fetch(PDO::FETCH_ASSOC)) {
        $itemId = $row['item'];
        $type   = $row['type'];
        $qty    = (float)$row['quantity'];
        $unit   = (float)$row['unityp'];
        $total  = $qty * $unit;
        $desc   = (string)$itemId;

        // lookup the human description
        if ($type === 'consommable') {
            $q = $pdo->prepare("SELECT name_consommable FROM consommables WHERE id = :id LIMIT 1");
            $q->execute(['id' => $itemId]);
            $desc = $q->fetchColumn() ?: $desc;
        }
        elseif ($type === 'med') {
            $q = $pdo->prepare("SELECT description FROM products WHERE prod_id = :id LIMIT 1");
            $q->execute(['id' => $itemId]);
            $desc = $q->fetchColumn() ?: $desc;
        }
        elseif ($type === 'TM') {
            $q = $pdo->prepare("SELECT act FROM acts WHERE act_id = :id LIMIT 1");
            $q->execute(['id' => $itemId]);
            $act = $q->fetchColumn();
            $desc = $itemId === 'MUSA-TM' ? 'MUSA-TM' : ('TM-' . ($act ?: $itemId));
        }
        else {
            $q = $pdo->prepare("SELECT act FROM acts WHERE act_id = :id LIMIT 1");
            $q->execute(['id' => $itemId]);
            $desc = $q->fetchColumn() ?: $desc;
        }

        $items[] = [
            'no'                        => $no++,
            'description'               => $desc,
            'quantity'                  => $qty,
            'unit_price_raw'            => $unit,
            'unit_price_formatted'      => number_format($unit, 0, '.', ',') . ' FRW',
            'total_raw'                 => $total,
            'total_formatted'           => number_format($total, 0, '.', ',') . ' FRW',
        ];
        $grandTotal += $total;
    }

    // Attach grand totals
    $header['grand_total_raw']       = $grandTotal;
    $header['grand_total_formatted'] = number_format($grandTotal, 0, '.', ',') . ' FRW';

    // 3) Return assembled JSON
    sendResponse('success', [
        'header' => $header,
        'items'  => $items,
    ]);

} catch (PDOException $e) {
    sendResponse('error', 'Database error: ' . $e->getMessage());
}
