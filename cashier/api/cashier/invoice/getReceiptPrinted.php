<?php
/**
 * api/cashier/invoice/getReceiptPrinted.php
 *
 * Paginated API to list all receipts for a given date.
 * Retrieves each receipt's beneficiary, client code, receipt ID,
 * all line-item descriptions (resolved via type), total amount, date, and handling user.
 *
 * Request:
 *   POST { "date": "YYYY-MM-DD", "page": 1 }
 *
 * Response:
 *   {
 *     "status": "success",
 *     "data": {
 *       "page": 1,
 *       "per_page": 7,
 *       "total_records": 26,
 *       "total_pages": 4,
 *       "rows": [
 *         {
 *           "no": 1,
 *           "beneficiary": "Joseline Uwineza",
 *           "code": 76,
 *           "receipt_id": 16,
 *           "items": ["Attestations Medical", "FLACON URINE", ...],
 *           "total": 11113.00,
 *           "date": "2025-04-22",
 *           "user": "1"
 *         },
 *         ...
 *       ]
 *     }
 *   }
 *
 * @package MedisoftV2\Api\Invoice
 */

session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../../../config/db.php';

/**
 * Send a standardized JSON response and exit.
 *
 * @param string $status  'success' or 'error'
 * @param mixed  $payload Data or error message
 */
function sendResponse(string $status, $payload): void {
    echo json_encode(['status' => $status, 'data' => $payload]);
    exit;
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse('error', 'Invalid request method; POST required.');
}

// Decode JSON body
$input = json_decode(file_get_contents('php://input'), true) ?: [];

$date = $input['date'] ?? null;
$page = max(1, (int)($input['page'] ?? 1));

if (!$date) {
    sendResponse('error', 'Missing required field: date');
}

$perPage = 7;
$offset  = ($page - 1) * $perPage;

try {
    // 1) Count total receipts for the given date
    $countStmt = $pdo->prepare("
        SELECT COUNT(*) 
          FROM receipts r
          JOIN clients  c ON r.client_id = c.client_id
         WHERE r.receipt_date = :date
           AND r.active = 1
    ");
    $countStmt->execute(['date' => $date]);
    $totalRecords = (int)$countStmt->fetchColumn();
    $totalPages   = max(1, (int)ceil($totalRecords / $perPage));

    // 2) Fetch page of receipts (with beneficiary)
    $listStmt = $pdo->prepare("
        SELECT 
            r.receipt_id,
            r.client_id,
            r.order_id,
            c.beneficiary
          FROM receipts r
          JOIN clients  c ON r.client_id = c.client_id
         WHERE r.receipt_date = :date
           AND r.active = 1
         ORDER BY r.receipt_id DESC
         LIMIT :offset, :limit
    ");
    $listStmt->bindValue(':date',   $date);
    $listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $listStmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
    $listStmt->execute();

    $receipts = $listStmt->fetchAll(PDO::FETCH_ASSOC);

    // 3) Prepare statement to fetch line-items for each receipt
    $detailStmt = $pdo->prepare("
        SELECT item, type, quantity, unityp, user
          FROM orders
         WHERE order_id = :oid
           AND deleted = 0
    ");

    $rows = [];
    $no   = $offset + 1;

    foreach ($receipts as $r) {
        $rid      = (int)$r['receipt_id'];
        $code     = (int)$r['client_id'];
        $name     = $r['beneficiary'];
        $user     = '';
        $rowTotal = 0.0;
        $items    = [];

        // Fetch all orders for this receipt
        $detailStmt->execute(['oid' => $r['order_id']]);
        $details = $detailStmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($details as $d) {
            $qty    = (float)$d['quantity'];
            $unit   = (float)$d['unityp'];
            $user   = $d['user'];  // last user wins
            $rowTotal += $qty * $unit;

            // Resolve item description
            $desc = (string)$d['item'];
            switch ($d['type']) {
                case 'consommable':
                    $q = $pdo->prepare("SELECT name_consommable FROM consommables WHERE id = :id LIMIT 1");
                    $q->execute(['id' => $d['item']]);
                    $desc = $q->fetchColumn() ?: $desc;
                    break;

                case 'med':
                    $q = $pdo->prepare("SELECT description FROM products WHERE prod_id = :id LIMIT 1");
                    $q->execute(['id' => $d['item']]);
                    $desc = $q->fetchColumn() ?: $desc;
                    break;

                case 'TM':
                    if ($d['item'] === 'MUSA-TM') {
                        $desc = 'MUSA-TM';
                    } else {
                        $a = $pdo->prepare("SELECT act FROM acts WHERE act_id = :id LIMIT 1");
                        $a->execute(['id' => $d['item']]);
                        $act = $a->fetchColumn();
                        $desc = $act ? "TM-{$act}" : $desc;
                    }
                    break;

                default:
                    $q = $pdo->prepare("SELECT act FROM acts WHERE act_id = :id LIMIT 1");
                    $q->execute(['id' => $d['item']]);
                    $desc = $q->fetchColumn() ?: $desc;
                    break;
            }

            $items[] = $desc;
        }

        $rows[] = [
            'no'          => $no++,
            'beneficiary' => $name,
            'code'        => $code,
            'receipt_id'  => $rid,
            'items'       => $items,
            'total'       => round($rowTotal, 2),
            'date'        => $date,
            'user'        => $user,
        ];
    }

    // 4) Return paginated payload
    $payload = [
        'page'          => $page,
        'per_page'      => $perPage,
        'total_records' => $totalRecords,
        'total_pages'   => $totalPages,
        'rows'          => $rows,
    ];

    // Debug information - remove in production
    error_log("API Response for date $date: " . json_encode($payload));

    sendResponse('success', $payload);

} catch (PDOException $e) {
    error_log("Database error in getReceiptPrinted.php: " . $e->getMessage());
    sendResponse('error', 'Database error: ' . $e->getMessage());
}