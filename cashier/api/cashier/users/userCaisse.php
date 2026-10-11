<?php
/**
 * api/cashier/users/userCaisse.php
 *
 * Returns cash and debt summaries for a specific user between two dates.
 * - Fetches user fullname from `users` table.
 * - Sums quantities × unit prices from `orders` joined through `receipts`.
 * - Sums debts from `dettes2` table for that user.
 * - Returns JSON with raw and nicely formatted values.
 *
 * @package MedisoftV2\Api\Cashier\Users
 */

session_start();
header('Content-Type: application/json');

// Development error reporting (disable in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Load PDO database connection
require_once __DIR__ . '/../../../config/db.php';

/**
 * Send a JSON response and exit.
 *
 * @param string $status  'success' or 'error'
 * @param mixed  $payload Data or error message
 */
function sendResponse(string $status, $payload): void {
    echo json_encode(['status' => $status, 'data' => $payload]);
    exit;
}

// Only POST allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse('error', 'Invalid request method. Use POST.');
}

// Parse JSON body
$input = json_decode(file_get_contents('php://input'), true) ?: [];
$userId = isset($input['userId']) ? (int)$input['userId'] : null;
$from   = trim($input['from']   ?? '');
$to     = trim($input['to']     ?? '');

if (!$userId || !$from || !$to) {
    sendResponse('error', 'Missing required parameters: userId, from, to.');
}

try {
    // 1) Lookup user fullname
    $stmt = $pdo->prepare("SELECT fullname FROM users WHERE id = :id LIMIT 1");
    $stmt->execute(['id' => $userId]);
    $fullname = $stmt->fetchColumn();

    if (!$fullname) {
        sendResponse('error', 'User not found.');
    }

    // 2) Calculate total cash from orders
    //    Join orders → receipts to filter by receipt_date and active flag,
    //    join orders.user either as ID or fullname via a conditional JOIN
    $cashSql = <<<SQL
SELECT 
  COALESCE(SUM(o.quantity * o.unityp), 0) AS cash_total
FROM orders AS o
JOIN receipts AS r 
  ON o.order_id = r.order_id
  AND r.active = 1
  AND r.receipt_date BETWEEN :from AND :to
JOIN users AS u
  ON (o.user = u.id OR o.user = u.fullname)
WHERE u.id = :userId
SQL;
    $stmt = $pdo->prepare($cashSql);
    $stmt->execute(['from' => $from, 'to' => $to, 'userId' => $userId]);
    $cashTotal = (float)$stmt->fetchColumn();

    // 3) Calculate total debts from dettes2
    //    We assume dettes2.user stores the fullname
    $debtStmt = $pdo->prepare("
        SELECT COALESCE(SUM(reste), 0) AS debt_total
        FROM dettes2
        WHERE date BETWEEN :from AND :to
          AND user = :fullname
    ");
    $debtStmt->execute(['from' => $from, 'to' => $to, 'fullname' => $fullname]);
    $debtTotal = (float)$debtStmt->fetchColumn();

    // 4) Grand total
    $grandTotal = $cashTotal + $debtTotal;

    // 5) Send response
    sendResponse('success', [
        'userId'             => $userId,
        'fullname'           => $fullname,
        'from'               => $from,
        'to'                 => $to,
        'cash_total_raw'     => $cashTotal,
        'cash_total_formatted'=> number_format($cashTotal, 0, '.', ',') . ' FRW',
        'debt_total_raw'     => $debtTotal,
        'debt_total_formatted'=> number_format($debtTotal, 0, '.', ',') . ' FRW',
        'grand_total_raw'    => $grandTotal,
        'grand_total_formatted'=> number_format($grandTotal, 0, '.', ',') . ' FRW',
    ]);

} catch (PDOException $e) {
    sendResponse('error', 'Database error: ' . $e->getMessage());
}
