<?php
header('Content-Type: application/json');

include(__DIR__ . '/../link.php');
include(__DIR__ . '/delivery_confirmation_save_helper.php');

/**
 * Helper: find local prod_id from RMS NPC code using rms_product_map
 */
function findProdIdByNpcCode(mysqli $link, string $npcCode): ?int
{
    $stmt = mysqli_prepare($link, 'SELECT prod_id FROM rms_product_map WHERE rms_npc_code = ? LIMIT 1');
    if (!$stmt) return null;
    mysqli_stmt_bind_param($stmt, 's', $npcCode);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    return $row ? (int)$row['prod_id'] : null;
}

/**
 * Helper: get latest stock balance for a product
 */
function getLatestStockBalance(mysqli $link, int $prodId): int
{
    $stmt = mysqli_prepare($link, 'SELECT balance FROM stock WHERE prod_id = ? ORDER BY stock_id DESC LIMIT 1');
    if (!$stmt) return 0;
    mysqli_stmt_bind_param($stmt, 'i', $prodId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    return $row ? (int)$row['balance'] : 0;
}

/**
 * Apply delivery confirmation to local pharmacy stock ledger.
 * Mirrors the logic in pharmacy/stock/api/stock.php?action=receive
 */
function applyDeliveryToStockLedger(mysqli $link, array $input): array
{
    $applied = [];
    $skipped = [];

    if (!isset($input['items']) || !is_array($input['items'])) {
        return ['applied' => $applied, 'skipped' => $skipped];
    }

    $deliveryDate = $input['deliveryDate'] ?? date('Y-m-d');
    $supplier = 'RMS Delivery'; // matches the "from_to" field convention
    $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

    foreach ($input['items'] as $item) {
        $npcCode = trim((string)($item['npcCode'] ?? ''));
        $acceptedQty = (int)($item['acceptedQuantity'] ?? 0);

        if ($npcCode === '' || $acceptedQty <= 0) {
            continue; // nothing to apply
        }

        // Map NPC code to local prod_id
        $prodId = findProdIdByNpcCode($link, $npcCode);
        if (!$prodId) {
            $skipped[] = [
                'npc_code' => $npcCode,
                'reason' => 'No local product mapped to this NPC code'
            ];
            continue;
        }

        // Check if product exists
        $chk = mysqli_prepare($link, 'SELECT prod_id FROM products WHERE prod_id = ?');
        if (!$chk) {
            $skipped[] = ['npc_code' => $npcCode, 'reason' => 'DB prepare failed'];
            continue;
        }
        mysqli_stmt_bind_param($chk, 'i', $prodId);
        mysqli_stmt_execute($chk);
        if (!mysqli_stmt_get_result($chk)->fetch_assoc()) {
            mysqli_stmt_close($chk);
            $skipped[] = ['npc_code' => $npcCode, 'reason' => 'Product not found in local catalogue'];
            continue;
        }
        mysqli_stmt_close($chk);

        // Buying price: try to get from the item, else leave price unchanged
        $pa = isset($item['buyingPrice']) ? (float)$item['buyingPrice'] : 0;
        $pv = $pa > 0 ? $pa + (20 * $pa) / 100 : null;

        // Get current balance
        $balance = getLatestStockBalance($link, $prodId) + $acceptedQty;

        // Update products table (price + date) if we have a buying price
        if ($pv !== null) {
            $upd = mysqli_prepare($link, 'UPDATE products SET unit_price = ?, date = ?, verified = 0 WHERE prod_id = ?');
            if ($upd) {
                mysqli_stmt_bind_param($upd, 'dsi', $pv, $deliveryDate, $prodId);
                mysqli_stmt_execute($upd);
                mysqli_stmt_close($upd);
            }
        } else {
            // At minimum update the date
            $upd = mysqli_prepare($link, 'UPDATE products SET date = ?, verified = 0 WHERE prod_id = ?');
            if ($upd) {
                mysqli_stmt_bind_param($upd, 'si', $deliveryDate, $prodId);
                mysqli_stmt_execute($upd);
                mysqli_stmt_close($upd);
            }
        }

        // Insert into stock ledger
        $batch = trim((string)($item['batch'] ?? ''));
        $expdate = trim((string)($item['expiryDate'] ?? ''));
        if ($expdate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $expdate)) {
            $expdate = '0000-00-00';
        }

        $ins = mysqli_prepare($link, 'INSERT INTO stock (prod_id, date, from_to, batchno, expdate, received, balance, user) VALUES (?,?,?,?,?,?,?,?)');
        if (!$ins) {
            $skipped[] = ['npc_code' => $npcCode, 'reason' => 'Failed to prepare stock insert'];
            continue;
        }
        mysqli_stmt_bind_param($ins, 'issssiii', $prodId, $deliveryDate, $supplier, $batch, $expdate, $acceptedQty, $balance, $userId);
        if (mysqli_stmt_execute($ins)) {
            $applied[] = ['npc_code' => $npcCode, 'prod_id' => $prodId, 'qty' => $acceptedQty];
        } else {
            $skipped[] = ['npc_code' => $npcCode, 'reason' => 'Stock insert failed: ' . mysqli_stmt_error($ins)];
        }
        mysqli_stmt_close($ins);
    }

    return ['applied' => $applied, 'skipped' => $skipped];
}

function getAuthorizationHeader() {
    if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
        return trim($_SERVER['HTTP_AUTHORIZATION']);
    }
    if (function_exists('apache_request_headers')) {
        $requestHeaders = apache_request_headers();
        foreach ($requestHeaders as $key => $value) {
            if (strtolower($key) === 'authorization') {
                return trim($value);
            }
        }
    }
    if (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        return trim($_SERVER['REDIRECT_HTTP_AUTHORIZATION']);
    }
    return null;
}

$authHeader = getAuthorizationHeader();
$token = null;
if ($authHeader) {
    if (stripos($authHeader, 'bearer ') === 0) {
        $token = trim(substr($authHeader, 7));
    } else {
        $token = trim($authHeader);
    }
}

if (!$token) {
    http_response_code(401);
    echo json_encode(['error' => 'No token provided']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || !is_array($input)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON payload']);
    exit;
}

// $baseUrl = 'http://197.243.23.190:8089'; //Testing
$baseUrl = 'https://api.rms.rw/emr';
$url = $baseUrl . '/api/integration/delivery-confirmation';

// Use cacert.pem for SSL verification
$caBundle = __DIR__ . '/../pharmacy/stock/api/cacert.pem';
if (!file_exists($caBundle)) {
    $caBundle = 'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt';
}

$options = [
    'http' => [
        'method' => 'POST',
        'header' => [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Bearer ' . $token
        ],
        'content' => json_encode($input),
        'ignore_errors' => true,
        'timeout' => 10
    ],
    'ssl' => [
        'verify_peer' => true,
        'verify_peer_name' => true,
        'cafile' => file_exists($caBundle) ? $caBundle : null,
    ]
];

if (!file_exists($caBundle)) {
    unset($options['ssl']['cafile']);
}

$context = stream_context_create($options);
$response = @file_get_contents($url, false, $context);

if ($response === false) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to connect to API server']);
    exit;
}

$statusCode = 200;
if (!empty($http_response_header)) {
    foreach ($http_response_header as $header) {
        if (strpos($header, 'HTTP') === 0) {
            preg_match('/HTTP\/\d\.\d (\d{3})/', $header, $matches);
            if (!empty($matches[1])) {
                $statusCode = (int)$matches[1];
            }
        }
    }
}

$decodedResponse = json_decode($response, true);
// Ensure we have an array to merge into
if (!is_array($decodedResponse)) {
    $decodedResponse = ['rawResponse' => $response];
}

if ($statusCode === 200) {
    $saveResult = saveDeliveryConfirmationLocal($link, $input);
    if (!$saveResult['success']) {
        http_response_code(500);
        echo json_encode([
            'error' => 'Remote API succeeded but local save failed',
            'localSaveError' => $saveResult['error'],
            'remoteResponse' => $decodedResponse
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Apply delivery to pharmacy stock ledger
    $stockResult = applyDeliveryToStockLedger($link, $input);

    // Include stock result in response
    $decodedResponse['localStock'] = $stockResult;

    http_response_code(200);
    echo json_encode($decodedResponse, JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code($statusCode);
echo $response;
?>
