<?php
require_once "consult_class.php";

class Orders extends Database {
    public function __construct() {
        parent::__construct("orders");
    }

    // Insert selected act into orders
    public function insertOrder($client_id, $act, $type, $unit_price) {
        $data = [
            "client_id" => $client_id,
            "item" => $act,
            "type" => $type,
            "unityp" => $unit_price,
            "quantity" => 1
        ];
        return $this->create($data);
    }
}

// Handle order insertion
if (isset($_POST["act"]) && isset($_POST["client_id"]) && isset($_POST["unityp"])) {
    $orders = new Orders();
    if ($orders->insertOrder($_POST["client_id"], $_POST["act"], 'consultation', $_POST["unityp"])) {
        echo json_encode(["status" => "success", "message" => "Order placed successfully"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Failed to place order"]);
    }
}
?>
