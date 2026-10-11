<?php
/**
 * api/cashier/report/getSummary.php
 *
 * Cashier report API: returns total cash in caisse, debts, and their sum between two selected dates.
 * Now uses the new receipts→orders schema:
 *   - `receipts.order_id` → join `orders` for date, quantity, unityp
 *   - filters on `orders.date` between :from/:to
 *   - filters out inactive receipts (`receipts.active NOT IN (0,2)`)
 *
 * @package MedisoftV2\Api\Cashier
 */

session_start();
header('Content-Type: application/json');

// DEV: Enable error reporting here only in development.
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Load your PDO connection
require_once __DIR__ . '/../../../config/db.php';

/**
 * Send a JSON response and exit.
 *
 * @param string $status  'success' or 'error'
 * @param mixed  $data    payload or error message
 */
function sendResponse(string $status, $data): void {
    echo json_encode(['status' => $status, 'data' => $data]);
    exit;
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse('error', 'Invalid request method. Use POST.');
}

try {
    // parse JSON body or form-data fallback
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $from  = trim($input['from']  ?? '');
    $to    = trim($input['to']    ?? '');

    if (!$from || !$to) {
        sendResponse('error', 'Both "from" and "to" dates are required.');
    }

    // --- 1) Cash total via receipts → orders join ---
    $cashStmt = $pdo->prepare(<<<'SQL'
        SELECT o.unityp, o.quantity
          FROM receipts AS r
          JOIN orders   AS o ON r.order_id = o.order_id
         WHERE o.date   BETWEEN :from AND :to
           AND r.active NOT IN (0,2)
    SQL
    );
    $cashStmt->execute(['from' => $from, 'to' => $to]);

    $cashTotal = 0.0;
    while ($row = $cashStmt->fetch(PDO::FETCH_ASSOC)) {
        $cashTotal += (float)$row['unityp'] * (float)$row['quantity'];
    }
    $_SESSION['tcashier'] = $cashTotal;

    // --- 2) Debt total (unchanged) ---
    $debtStmt = $pdo->prepare(<<<'SQL'
        SELECT SUM(reste) AS total_dette 
          FROM dettes2 
         WHERE date BETWEEN :from AND :to
    SQL
    );
    $debtStmt->execute(['from' => $from, 'to' => $to]);
    $debtRow   = $debtStmt->fetch(PDO::FETCH_ASSOC);
    $debtTotal = (float)($debtRow['total_dette'] ?? 0);
    $_SESSION['tdette'] = $debtTotal;

    // --- 3) Grand total ---
    $grandTotal = $cashTotal + $debtTotal;

    sendResponse('success', [
        'from'        => $from,
        'to'          => $to,
        'cash_total'  => $cashTotal,
        'debt_total'  => $debtTotal,
        'grand_total' => $grandTotal,
        'formatted'   => [
            'cash_total'  => number_format($cashTotal)  . ' FRW',
            'debt_total'  => number_format($debtTotal)  . ' FRW',
            'grand_total' => number_format($grandTotal) . ' FRW',
        ],
    ]);

} catch (PDOException $e) {
    sendResponse('error', 'Database error: ' . $e->getMessage());
} catch (Exception $e) {
    sendResponse('error', 'Error: ' . $e->getMessage());
}
