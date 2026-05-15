<?php
header('Content-Type: application/json');
include(__DIR__ . '/../link.php');
session_start();
$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {    
    $orderId = isset($_GET['orderId']) ? intval($_GET['orderId']) : null;
    
    if ($orderId) {        
        $query = "SELECT po.id, po.order_number, po.facility_id, po.program, po.order_date, po.status, po.total_amount, po.delivery_date,
                         poi.npc_code, poi.item_name, poi.quantity, poi.price
                  FROM purchase_orders po
                  LEFT JOIN purchase_order_items poi ON po.id = poi.order_id
                  WHERE po.id = ?
                  ORDER BY po.id DESC, poi.id ASC";
        
        $stmt = mysqli_prepare($link, $query);
        if (!$stmt) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to prepare query: ' . mysqli_error($link)]);
            exit;
        }
        
        mysqli_stmt_bind_param($stmt, 'i', $orderId);
        if (!mysqli_stmt_execute($stmt)) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to execute query: ' . mysqli_stmt_error($stmt)]);
            exit;
        }
        
        $result = mysqli_stmt_get_result($stmt);
        $order = null;
        while ($row = mysqli_fetch_assoc($result)) {
            if (!$order) {
                $order = [
                    'id' => $row['id'],
                    'orderNumber' => $row['order_number'],
                    'facilityId' => $row['facility_id'],
                    'program' => $row['program'],
                    'date' => $row['order_date'],
                    'status' => $row['status'],
                    'totalAmount' => $row['total_amount'],
                    'deliveryDate' => $row['delivery_date'],
                    'orderDetails' => []
                ];
            }
            if ($row['npc_code']) {
                $order['orderDetails'][] = [
                    'npcCode' => $row['npc_code'],
                    'itemName' => $row['item_name'],
                    'quantity' => $row['quantity'],
                    'price' => $row['price']
                ];
            }
        }
        mysqli_stmt_close($stmt);
        
        if ($order) {
            echo json_encode(['order' => $order]);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Order not found']);
        }
        exit;
    }
        
    $query = "SELECT po.id, po.order_number, po.facility_id, po.program, po.order_date, po.status, po.total_amount, po.delivery_date,
                     poi.npc_code, poi.item_name, poi.quantity, poi.price
              FROM purchase_orders po
              LEFT JOIN purchase_order_items poi ON po.id = poi.order_id
              WHERE po.created_by = ? AND po.status = 'draft'
              ORDER BY po.updated_at DESC, po.id DESC";

    $stmt = mysqli_prepare($link, $query);
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to prepare query: ' . mysqli_error($link)]);
        exit;
    }

    mysqli_stmt_bind_param($stmt, 's', $user_id);
    if (!mysqli_stmt_execute($stmt)) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to execute query: ' . mysqli_stmt_error($stmt)]);
        exit;
    }

    $result = mysqli_stmt_get_result($stmt);
    $drafts = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $draftId = $row['id'];
        if (!isset($drafts[$draftId])) {
            $drafts[$draftId] = [
                'id' => $draftId,
                'orderNumber' => $row['order_number'],
                'facilityId' => $row['facility_id'],
                'program' => $row['program'],
                'date' => $row['order_date'],
                'status' => $row['status'],
                'totalAmount' => $row['total_amount'],
                'deliveryDate' => $row['delivery_date'],
                'orderDetails' => []
            ];
        }
        if ($row['npc_code']) {
            $drafts[$draftId]['orderDetails'][] = [
                'npcCode' => $row['npc_code'],
                'itemName' => $row['item_name'],
                'quantity' => $row['quantity'],
                'price' => $row['price']
            ];
        }
    }
    mysqli_stmt_close($stmt);

    echo json_encode(array_values($drafts));
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON payload']);
    exit;
}

if (isset($input['action']) && $input['action'] === 'update_status') {
    $orderNumber = isset($input['orderNumber']) ? trim($input['orderNumber']) : '';
    $newStatus = isset($input['status']) ? trim($input['status']) : '';

    if (!$orderNumber || !$newStatus) {
        http_response_code(400);
        echo json_encode(['error' => 'orderNumber and status are required for update_status']);
        exit;
    }

    $updateStatusSql = "UPDATE purchase_orders SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE order_number = ? AND created_by = ?";
    $stmt = mysqli_prepare($link, $updateStatusSql);
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to prepare status update: ' . mysqli_error($link)]);
        exit;
    }
    mysqli_stmt_bind_param($stmt, 'sss', $newStatus, $orderNumber, $user_id);
    if (!mysqli_stmt_execute($stmt)) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to update status: ' . mysqli_stmt_error($stmt)]);
        exit;
    }
    mysqli_stmt_close($stmt);

    echo json_encode(['success' => true, 'message' => 'Order status updated']);
    exit;
}

$orderNumber = isset($input['orderNumber']) ? trim($input['orderNumber']) : '';
$facilityId = isset($input['facilityId']) ? trim($input['facilityId']) : '';
$program = isset($input['program']) ? trim($input['program']) : '';
$orderDate = isset($input['date']) ? trim($input['date']) : date('Y-m-d');
$deliveryDate = isset($input['deliveryDate']) ? trim($input['deliveryDate']) : $orderDate;
$status = isset($input['status']) ? trim($input['status']) : 'pending';
$user = isset($input['user']) ? trim($input['user']) : (isset($input['createdBy']) ? trim($input['createdBy']) : 'unknown');
$orderDetails = isset($input['orderDetails']) && is_array($input['orderDetails']) ? $input['orderDetails'] : [];
$totalAmount = isset($input['totalAmount']) ? floatval($input['totalAmount']) : 0.00;

if ($orderNumber === '' || $facilityId === '' || $program === '' || empty($orderDetails)) {
    http_response_code(400);
    echo json_encode(['error' => 'orderNumber, facilityId, program, user, and orderDetails are required']);
    exit;
}

$createOrdersTable = "CREATE TABLE IF NOT EXISTS purchase_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(100) NOT NULL,
    facility_id VARCHAR(100) NOT NULL,
    program VARCHAR(100) NOT NULL,
    order_date DATE NOT NULL,
    status VARCHAR(50) NOT NULL,
    created_by VARCHAR(150) NOT NULL,
    total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY (order_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

$createItemsTable = "CREATE TABLE IF NOT EXISTS purchase_order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    npc_code VARCHAR(100) NOT NULL,
    item_name VARCHAR(255) NOT NULL,
    quantity INT NOT NULL DEFAULT 0,
    price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES purchase_orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

if (!mysqli_query($link, $createOrdersTable)) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to create purchase_orders table', 'details' => mysqli_error($link)]);
    exit;
}

if (!mysqli_query($link, $createItemsTable)) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to create purchase_order_items table', 'details' => mysqli_error($link)]);
    exit;
}

mysqli_begin_transaction($link);

try {
        $checkQuery = "SELECT id FROM purchase_orders WHERE order_number = ?";
        $checkStmt = mysqli_prepare($link, $checkQuery);
        mysqli_stmt_bind_param($checkStmt, 's', $orderNumber);
        mysqli_stmt_execute($checkStmt);
        $checkResult = mysqli_stmt_get_result($checkStmt);
        $existingOrder = mysqli_fetch_assoc($checkResult);
        mysqli_stmt_close($checkStmt);

        if ($existingOrder) {            
            $orderId = $existingOrder['id'];
            $updateOrderSql = "UPDATE purchase_orders SET facility_id = ?, program = ?, order_date = ?, status = ?, total_amount = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
            $stmt = mysqli_prepare($link, $updateOrderSql);
            mysqli_stmt_bind_param($stmt, 'ssssdi', $facilityId, $program, $orderDate, $status, $totalAmount, $orderId);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception('Failed to update order: ' . mysqli_stmt_error($stmt));
            }
            mysqli_stmt_close($stmt);
            
            $deleteItemsSql = "DELETE FROM purchase_order_items WHERE order_id = ?";
            $stmt = mysqli_prepare($link, $deleteItemsSql);
            mysqli_stmt_bind_param($stmt, 'i', $orderId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        } else {            
            $insertOrderSql = "INSERT INTO purchase_orders (order_number, facility_id, program, order_date, status, created_by, total_amount, delivery_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($link, $insertOrderSql);
            mysqli_stmt_bind_param($stmt, 'ssssssds', $orderNumber, $facilityId, $program, $orderDate, $status, $user_id, $totalAmount, $deliveryDate);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception('Failed to insert order: ' . mysqli_stmt_error($stmt));
            }
            $orderId = mysqli_insert_id($link);
            mysqli_stmt_close($stmt);
        }
    $itemStmt = mysqli_prepare($link, "INSERT INTO purchase_order_items (order_id, npc_code, item_name, quantity, price, total) VALUES (?, ?, ?, ?, ?, ?)");

    if (!$itemStmt) {
        throw new Exception('Failed to prepare order items insert statement: ' . mysqli_error($link));
    }

    foreach ($orderDetails as $item) {
        $total = $item['requestQuantity'] * $item['unitPrice'];
        mysqli_stmt_bind_param($itemStmt, 'issidd', $orderId, $item['itemName'], $item['itemDescription'], $item['requestQuantity'], $item['unitPrice'], $total);
        if (!mysqli_stmt_execute($itemStmt)) {
            throw new Exception('Failed to insert order item: ' . mysqli_stmt_error($itemStmt));
        }
    }
    mysqli_stmt_close($itemStmt);

    mysqli_commit($link);

    echo json_encode([
        'success' => true,
        'message' => 'Order saved successfully',
        'orderId' => $orderId,
        'orderNumber' => $orderNumber,
        'totalAmount' => number_format($totalAmount, 2, '.', '')
    ]);
} catch (Exception $e) {
    mysqli_rollback($link);
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
