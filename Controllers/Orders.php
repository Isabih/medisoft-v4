<?php
require_once "consult_class.php";

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
header("Content-Type: application/json"); // Ensure response is JSON


class Orders extends Database
{

    public function __construct()
    {
        parent::__construct("orders"); // Connects to the "orders" table
    }

    /**
     * Insert an order into the database
     * @param int|null $client_id - If client_id is AUTO_INCREMENT, pass NULL
     * @param string $act - The act name/item
     * @param string $type - The type of order (e.g., consultation)
     * @param float $unit_price - The price of the act
     * @return array - Success or error response
     */
    public function insertOrder($client_id, $act, $type, $unit_price, $quantity, $date, $period)
    {
        try {
            // Check if client_id is provided (only if it's NOT auto-increment)
            if (!is_null($client_id) && !$this->isValidClient($client_id)) {
                return ["status" => "error", "message" => "Invalid client ID"];
            }

            // Insert query
            $query = "INSERT INTO orders (client_id, item, type, unityp, quantity,date,period) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("issdiss", $client_id, $act, $type, $unit_price, $quantity, $date, $period);

            // Execute and check result
            if ($stmt->execute()) {
                return ["status" => "success", "message" => "Order placed successfully"];
            } else {
                return ["status" => "error", "message" => "Failed to place order"];
            }
        } catch (PDOException $e) {
            error_log("Order insertion error: " . $e->getMessage());
            return ["status" => "error", "message" => "Database error: " . $e->getMessage()];
        }
    }

    /**
     * Check if the provided client ID exists in the database
     * @param int $client_id
     * @return bool - Returns true if client exists, false otherwise
     */
    private function isValidClient($client_id)
    {
        try {
            $stmt = $this->conn->prepare("SELECT client_id FROM clients WHERE client_id = ? LIMIT 1");
            $stmt->bind_param("i", $client_id); // "i" = integer
            $stmt->execute();
            $stmt->store_result();
            return $stmt->num_rows > 0;
        } catch (mysqli_sql_exception $e) {
            error_log("Client validation error: " . $e->getMessage());
            return false;
        }
    }
}

// Handle order insertion request
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    header("Content-Type: application/json");

    // Validate input
    if (!isset($_POST["act"], $_POST["unityp"])) {
        echo json_encode(["status" => "error", "message" => "Missing required fields"]);
        exit;
    }

    $client_id = $_POST["client_id"] ?? null; // Can be NULL if auto-increment
    $act = $_POST["act_id"];
    $unityp = floatval($_POST["unityp"]);
    $quantity = 1;
    $date = $_POST["date"];
    $period = date("F-Y", strtotime($date));

    $orders = new Orders();
    $response = $orders->insertOrder($client_id, $act, "consultation", $unityp, $quantity, $date, $period);

    echo json_encode($response);
}
