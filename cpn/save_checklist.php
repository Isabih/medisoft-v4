<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../link2.php';

$database = new Database();
$db = $database->connect();

try {
    $raw = file_get_contents("php://input");
    $data = json_decode($raw, true);

    if (!$data || empty($data['client_id']) || !isset($data['items'])) {
        echo json_encode(["success" => false, "message" => "Invalid data"]);
        exit;
    }

    $client_id = (int)$data['client_id'];
    $items = $data['items']; // array of {item: "...", value: 0/1}

    $stmt = $db->prepare("REPLACE INTO supportive_care (client_id, item, value) VALUES (?, ?, ?)");

    foreach ($items as $row) {
        $stmt->execute([$client_id, $row['item'], $row['value']]);
    }

    echo json_encode(["success" => true, "message" => "Checklist saved"]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
