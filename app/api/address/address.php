<?php

// JSON response headers
header("Content-Type: application/json");

// Include your controller
require_once __DIR__ . '/../../controllers/address/AddressController.php';

$controller = new AddressController();
$method = $_SERVER['REQUEST_METHOD'];

try {

    if ($method === 'GET') {
        // GET request must include fosaid
        if (isset($_GET['fosaid'])) {
            echo $controller->getAddressByFosaId($_GET['fosaid']);
        } else {
            echo json_encode([
                "status" => "error",
                "message" => "FOSAID is required"
            ]);
        }

    } elseif ($method === 'POST') {
        // address.percentage is the insurance billing method (Settings >
        // Insurance Billing) - only an Admin may change it, same rule as the
        // Settings page (settings/admin_guard.php).
        require_once __DIR__ . '/../../../settings/admin_guard.php';
        if (!medisoft_is_admin()) {
            http_response_code(403);
            echo json_encode([
                "status" => "error",
                "message" => "Access denied"
            ]);
            exit;
        }

        // Read JSON body
        $data = json_decode(file_get_contents("php://input"), true);

        if (!$data || !is_array($data)) {
            echo json_encode([
                "status" => "error",
                "message" => "Invalid JSON input"
            ]);
            exit;
        }

        echo $controller->updateAddress($data);

    } else {
        echo json_encode([
            "status" => "error",
            "message" => "Invalid request method"
        ]);
    }

} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Server error: " . $e->getMessage()
    ]);
}