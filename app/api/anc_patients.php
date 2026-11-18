<?php
require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../controllers/AncController.php';

header('Content-Type: application/json');
ob_start();

$db = new Database();
$conn = $db->connect();
$controller = new AncController($conn);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // --- FETCH ANC DATA OR SEARCH MALE BY UPID ---
    $from = $_GET['from'] ?? null;
    $to   = $_GET['to'] ?? null;
    $sex  = $_GET['sex'] ?? 2; // default female
    $upid = $_GET['upid'] ?? null;

    if ($sex == 1 && !empty($upid)) {
        // Search for male by UPID
        $controller->searchMaleByUPID($upid);
    } elseif (!empty($from) && !empty($to)) {
        // Get female ANC patients
        $controller->getPaymentStatusByDateRange($from, $to);
    } else {
        echo json_encode(["error" => "Missing required parameters."]);
    }
} elseif ($method === 'POST') {
    // --- LINK PARTNER (female_id + male_id) ---
    $input = json_decode(file_get_contents("php://input"), true);
    $femaleId = $input['female_id'] ?? null;
    $maleId   = $input['male_id'] ?? null;

    if (!$femaleId || !$maleId) {
        http_response_code(400);
        echo json_encode(["error" => "Missing required parameters."]);
        exit;
    }

    $controller->linkPartner($femaleId, $maleId);
} else {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed"]);
}

ob_end_flush();