<?php
/**
 * api/cashier/invoice/cancelReceipt.php
 *
 * Cancels a receipt (marks it inactive/deleted) and archives it in recyclebin.
 * Uses the new `receipts` table and aggregates total from `orders`.
 *
 * @package MedisoftV2\Api\Cashier\Invoice
 */

session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../../../config/db.php';

/**
 * Send JSON response and exit.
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

// Decode input
$input     = json_decode(file_get_contents('php://input'), true) ?: [];
$receiptId = $input['receipt'] ?? null;
$reason    = trim($input['reason'] ?? '');

if (empty($receiptId) || $reason === '') {
    sendResponse('error', 'Missing receipt ID or reason.');
}

$user = $_SESSION['name'] ?? 'system';

try {
    $pdo->beginTransaction();

    // 1) Fetch the receipt metadata
    $stmt = $pdo->prepare(<<<'SQL'
        SELECT r.client_id, r.order_id, r.receipt_date, r.active
          FROM receipts AS r
         WHERE r.receipt_id = :rid
           AND r.deleted = 0
         LIMIT 1
    SQL
    );
    $stmt->execute(['rid' => $receiptId]);
    $receipt = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$receipt) {
        // Receipt not found or already deleted; rollback and error out
        $pdo->rollBack();
        sendResponse('error', 'Receipt not found or already canceled.');
    }

    // 2) Mark receipt as canceled/deleted
    $update = $pdo->prepare("
        UPDATE receipts
           SET active     = 0,
               deleted    = 1,
               deleted_at = NOW(),
               why        = :reason
         WHERE receipt_id = :rid
    ");
    $update->execute([
        'rid'    => $receiptId,
        'reason' => $reason
    ]);

    // 3) Compute total amount for recyclebin: sum(quantity * unityp) from orders
    $sumStmt = $pdo->prepare("
        SELECT SUM(o.quantity * o.unityp) AS total
          FROM orders AS o
         WHERE o.order_id = :oid
           AND o.deleted = 0
    ");
    $sumStmt->execute(['oid' => $receipt['order_id']]);
    $total = (float)($sumStmt->fetchColumn() ?: 0);

    // 4) Prepare recyclebin entry
    $period = date("F-Y", strtotime($receipt['receipt_date']));
    $type   = 'Receipt-#' . $receiptId;

    $recycle = $pdo->prepare("
        INSERT INTO recyclebin
            (client_id, item, type, quantity, unityp, period, date, status, insured, user, reason)
        VALUES
            (:client_id, :item, 'Receipt', 1, :amount, :period, CURDATE(), '0', '0', :user, :reason)
    ");
    $recycle->execute([
        'client_id' => $receipt['client_id'],
        'item'      => $type,
        'amount'    => $total,
        'period'    => $period,
        'user'      => $user,
        'reason'    => $reason
    ]);

    $pdo->commit();
    sendResponse('success', 'Receipt successfully canceled.');

} catch (PDOException $e) {
    $pdo->rollBack();
    sendResponse('error', 'Database error: ' . $e->getMessage());
}
