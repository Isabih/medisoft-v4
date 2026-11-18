<?php
session_start();
require_once __DIR__ . '/../../../controllers/cashier/ReceiptController.php';
require_once __DIR__ . '/../../../models/cashier/ReceiptModel.php';


require_once __DIR__ . '/../../../../link2.php';


header('Content-Type: application/json');

$db = (new Database())->connect();

$controller = new ReceiptController($db);

$action = $_GET['action'] ?? '';

if ($action == "list") {
    $date = $_GET['date'] ?? date('Y-m-d');
    $page = $_GET['page'] ?? 1;

    echo json_encode(
        $controller->listByDate($date, $page)
    );
}

if ($action == "find") {
    $receipt = $_GET['receipt'];

    echo json_encode(
        $controller->findReceipt($receipt)
    );
}
if ($action == "getClientInfo") {

    $client_id = $_GET['client_id'] ?? null;

    echo json_encode(
        $controller->getClientInfo($client_id)
    );
}
if ($action == "registerDebt") {

    $data = [
        "receipt"   => $_POST['receipt'],
        "client_id" => $_POST['client_id'],
        "nid"       => $_POST['nid'],
        "tel"       => $_POST['tel'],
        "district"  => $_POST['district'],
        "sec"       => $_POST['sec'],
        "cell"      => $_POST['cell'],
        "village"   => $_POST['village'],
        "amount"    => $_POST['amount'],
        "dispo"     => $_POST['dispo'],
        "date"      => $_POST['date'],
        "pdate"     => $_POST['pdate'],
        "user"      => $_SESSION['name']
    ];

    echo json_encode(
        $controller->registerDebt($data)
    );
}
if ($action == "cancel") {

    $data = json_decode(file_get_contents("php://input"), true);

    $receipt = $data['receipt'] ?? null;
    $reason  = $data['why'] ?? null;

    if (!$receipt || !$reason) {
        echo json_encode([
            "success" => false,
            "message" => "Missing receipt or reason"
        ]);
        exit;
    }

    $result = $controller->cancelReceipt($receipt, $reason);

    echo json_encode($result);
    exit;
}
