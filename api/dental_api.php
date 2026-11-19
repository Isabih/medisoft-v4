<?php
session_start();
include '../link.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized', 'debug_session' => array_keys($_SESSION)]);
    exit;
}

$action = $_GET['action'] ?? '';

if ($action === 'get_capacity') {
    $date = mysqli_real_escape_string($link, $_GET['date'] ?? date('Y-m-d'));
    
    $query = "SELECT max_capacity FROM service_capacity WHERE service_id = 9 AND date = '$date'";
    $res = mysqli_query($link, $query);
    if ($row = mysqli_fetch_assoc($res)) {
        echo json_encode(['max_capacity' => (int)$row['max_capacity']]);
    } else {
        echo json_encode(['max_capacity' => null]);
    }

} elseif ($action === 'set_capacity') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['error' => 'Invalid method']);
        exit;
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $date = mysqli_real_escape_string($link, $data['date'] ?? '');
    $max_capacity = (int)($data['max_capacity'] ?? 0);

    if (!$date) {
        echo json_encode(['error' => 'Date is required']);
        exit;
    }

    $query = "INSERT INTO service_capacity (service_id, date, max_capacity) 
              VALUES (9, '$date', $max_capacity) 
              ON DUPLICATE KEY UPDATE max_capacity = $max_capacity";
    
    if (mysqli_query($link, $query)) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['error' => mysqli_error($link)]);
    }

} elseif ($action === 'get_appointments') {
    $date = mysqli_real_escape_string($link, $_GET['date'] ?? date('Y-m-d'));

    $sql = "SELECT a.client_id, p.beneficiary, a.status 
            FROM appointement a 
            JOIN patients p ON a.client_id = p.patient_id 
            WHERE a.app_date = '$date' AND a.deleted = 0 AND (a.service = 9 OR a.service = '9' OR a.service = 'DENTISTRY')
            UNION
            SELECT ct.client_id, p.beneficiary, IF(ct.token_end IS NOT NULL, '2', '1') as status
            FROM clientts ct 
            JOIN patients p ON ct.client_id = p.patient_id 
            WHERE ct.date = '$date' AND ct.service_id = 9";

    $result = mysqli_query($link, $sql);
    $appointments = [];
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $appointments[$row['client_id']] = $row;
        }
        echo json_encode(['appointments' => array_values($appointments)]);
    } else {
        echo json_encode(['error' => mysqli_error($link)]);
    }

} elseif ($action === 'mark_received') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['error' => 'Invalid method']);
        exit;
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $client_id = mysqli_real_escape_string($link, $data['client_id'] ?? '');
    $date = mysqli_real_escape_string($link, $data['date'] ?? date('Y-m-d'));

    if (!$client_id) {
        echo json_encode(['error' => 'Client ID is required']);
        exit;
    }

    // Update clientts (using token_end instead of discharge)
    $update_clientts = "UPDATE clientts SET token_end = NOW() WHERE client_id = '$client_id' AND date = '$date'";
    mysqli_query($link, $update_clientts);

    // Update appointement
    $update_app = "UPDATE appointement SET status = 2 WHERE client_id = '$client_id' AND app_date = '$date'";
    mysqli_query($link, $update_app);

    echo json_encode(['success' => true]);

} else {
    echo json_encode(['error' => 'Invalid action']);
}
?>
