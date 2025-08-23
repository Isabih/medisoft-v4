<?php
// File: models/ReceiptModel.php
require_once '../config/Database.php';

class ReceiptModel {
	private $conn;

	public function __construct() {
		$database = new Database();
		$this->conn = $database->connect();
	}

	public function getReceiptDetails($client_id) {
		$stmt = $this->conn->prepare("
			SELECT r.*, o.item, o.status, o.total
			FROM receipts r
			JOIN orders o ON r.order_id = o.order_id
			WHERE r.client_id = ? AND r.deleted = 0
		");
		$stmt->execute([$client_id]);
		return $stmt->fetchAll(PDO::FETCH_ASSOC);
	}

	public function hasFinishedStatus($client_id) {
		$stmt = $this->conn->prepare("
			SELECT COUNT(*) FROM orders
			WHERE client_id = ? AND status = 'finished'
		");
		$stmt->execute([$client_id]);
		return $stmt->fetchColumn() > 0;
	}
}
