<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

define('PRODUCTION', false);  // Change to true in production

require_once __DIR__ . '/../../../link2.php';


function respond($data, int $httpStatus = 200) {
    http_response_code($httpStatus);
    echo json_encode($data);
    exit;
}

$database = new Database();
$db = $database->connect();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (!isset($_GET['client_id'])) {
        respond(["success" => false, "message" => "Missing client_id"], 400);
    }

    $client_id = (int)$_GET['client_id'];
    $stmt = $db->prepare("SELECT item, value FROM health_education WHERE client_id = ?");
    
    if ($stmt->execute([$client_id])) {
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        respond(["success" => true, "data" => $rows]);
    } else {
        respond(["success" => false, "message" => "Failed to fetch data"], 500);
    }
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents("php://input"), true);

    if (!$input || !isset($input['client_id']) || !isset($input['items'])) {
        respond(["success" => false, "message" => "Invalid input"], 400);
    }

    $client_id = (int)$input['client_id'];
    $items = $input['items'];

    if (!is_array($items)) {
        respond(["success" => false, "message" => "Items must be an array"], 400);
    }

    foreach ($items as $index => $entry) {
        if (!isset($entry['item']) || !isset($entry['value'])) {
            respond([
                "success" => false,
                "message" => "Each item must have 'item' and 'value' keys. Problem at index $index."
            ], 400);
        }
    }

    try {
        $db->beginTransaction();

        $stmtDelete = $db->prepare("DELETE FROM health_education WHERE client_id = ?");
        $stmtDelete->execute([$client_id]);

        $stmtInsert = $db->prepare("INSERT INTO health_education (client_id, item, value) VALUES (?, ?, ?)");

        foreach ($items as $entry) {
            $item = $entry['item'];
            $value = $entry['value'];  // Not casting here, in case values aren't integers

            $stmtInsert->execute([$client_id, $item, $value]);
        }

        $db->commit();

        respond(["success" => true, "message" => "Checklist saved successfully"]);

    } catch (PDOException $e) {
        $db->rollBack();

        if (PRODUCTION) {
            respond(["success" => false, "message" => "Database error occurred"], 500);
        } else {
            respond(["success" => false, "message" => "Database error: " . $e->getMessage()], 500);
        }
    }
}

// Unsupported HTTP method
respond(["success" => false, "message" => "Unsupported request method"], 405);
