<?php
require_once  __DIR__ . '/../../link2.php'; // Make sure the path is correct
header('Content-Type: application/json');
ob_start(); // optional, to catch unexpected output

// Initialize database connection
$database = new Database();
$pdo = $database->connect();
session_start(); // Start the session to access session variables
if (!$pdo) {
	echo json_encode(["status" => "error", "message" => "Database connection error"]);
	exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$client_id = $_POST['client_id'] ?? null;
	$service_id = $_POST['service_id'] ?? null;
	$date = $_POST['date'] ?? null;
	$user_id = $_SESSION['user_id']; // Replace with session user ID if needed

	if (!$client_id || !$service_id || !$date) {
		echo json_encode(["status" => "error", "message" => "Missing data"]);
		exit;
	}

	try {
		// 1. Check if the client already received the service on this day
		$stmt = $pdo->prepare("SELECT COUNT(*) FROM clientts WHERE client_id = ? AND service_id = ? AND date = ?");
		$stmt->execute([$client_id, $service_id, $date]);
		$count = $stmt->fetchColumn();

		if ($count > 0) {
			echo json_encode([
				"status" => "exists",
				"message" => "Service already assigned",
				"client_id" => $client_id,
				"service_id" => $service_id,
				"date" => $date
			]);
			exit;
		}

		// 2. Get the number of services the client has already selected for this day
		$stmt = $pdo->prepare("SELECT COUNT(*) FROM clientts WHERE client_id = ? AND date = ?");
		$stmt->execute([$client_id, $date]);
		$servicesCount = $stmt->fetchColumn();

		// The token for the new service is the number of services they already have + 1
		$token = $servicesCount + 1;
		// 3. Insert the new service entry with the token
		$stmt = $pdo->prepare("INSERT INTO clientts (client_id, service_id, date, token, time, user_id) VALUES (?, ?, ?, ?, NOW(), ?)");
		if ($stmt->execute([$client_id, $service_id, $date, $token, $user_id])) {
			echo json_encode(["status" => "success", "message" => "Service added", "token" => $token, "client_id" => $client_id, "service_id" => $service_id, "date" => $date]);
		} else {
			echo json_encode(["status" => "error", "message" => "Database insert failed"]);
		}
	} catch (PDOException $e) {
		echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()]);
	}
} else {
	echo json_encode(["status" => "error", "message" => "Invalid request"]);
}
