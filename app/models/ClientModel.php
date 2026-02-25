<?php
require_once __DIR__ . '/../../link2.php';

class ClientModel {

    private $conn;

    public function __construct() {
        global $link;
        $this->conn = $link;
    }

    // Get patient
    public function getPatient($code) {

        $stmt = $this->conn->prepare("
            SELECT DISTINCT patient_id, insurance_code, beneficiary
            FROM patients
            WHERE insurance_code = ? OR patient_id = ?
        ");

        $stmt->bind_param("ss", $code, $code);
        $stmt->execute();

        return $stmt->get_result();
    }

    // Get orders
    public function getOrders($client_id) {

        $stmt = $this->conn->prepare("
            SELECT orders.*, diag_client.user AS username
            FROM orders
            LEFT JOIN diag_client 
            ON orders.client_id = diag_client.client_id
            WHERE orders.client_id = ?
            ORDER BY orders.time DESC
        ");

        $stmt->bind_param("i", $client_id);
        $stmt->execute();

        return $stmt->get_result();
    }

    // Delete order
    public function deleteOrder($order_id) {

        $stmt = $this->conn->prepare(
            "DELETE FROM orders WHERE order_id = ?"
        );

        $stmt->bind_param("i", $order_id);
        return $stmt->execute();
    }
}