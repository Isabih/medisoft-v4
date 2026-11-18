<?php
require_once __DIR__ . '/cbhi_role_guard.php';
cbhi_require_access();
header('Content-Type: application/json');
error_reporting(0);
ini_set('display_errors', 0);

$link = mysqli_connect('localhost', 'root', '', 'medisoft');
if (!$link) {
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit;
}

if (isset($_GET['ajax_detail'])) {
    $cid = isset($_GET['client_id']) ? mysqli_real_escape_string($link, $_GET['client_id']) : '';
    $vdate = isset($_GET['visit_date']) ? mysqli_real_escape_string($link, $_GET['visit_date']) : '';

    if (!$cid || !$vdate) {
        echo json_encode(['success' => false, 'error' => 'Missing parameters']);
        exit;
    }

    $detail_sql = "SELECT o.*, p.beneficiary, s.service as service_name
                   FROM orders o
                   JOIN patients p ON o.client_id = p.patient_id
                   LEFT JOIN services s ON o.service_id = s.id
                   WHERE o.client_id = '$cid'
                     AND o.date = '$vdate'
                     AND o.deleted = 0
                   ORDER BY o.time";
    $detail_res = mysqli_query($link, $detail_sql);

    if (!$detail_res) {
        echo json_encode(['success' => false, 'error' => mysqli_error($link)]);
        exit;
    }

    $orders = [];
    while ($row = mysqli_fetch_assoc($detail_res)) {
        $orders[] = $row;
    }

    echo json_encode(['success' => true, 'orders' => $orders]);
    exit;
}

echo json_encode(['success' => false, 'error' => 'No action specified']);
