<?php
header('Content-Type: application/json'); // Ensure response is JSON

include("../../link.php"); // Use correct path to DB connection

try {
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        echo json_encode(["status" => "error", "message" => "Invalid request method."]);
        exit;
    }

    // Clean inputs
    $client_id = trim($_POST['client_id'] ?? '');
    $ppfp = trim($_POST['ppfp'] ?? '');
    $fp_method = trim($_POST['fp_method'] ?? '');

    if ($client_id === '' || $ppfp === '') {
        echo json_encode(["status" => "error", "message" => "Client ID and PPFP are required."]);
        exit;
    }

    // If 'yes', method must be present
    if ($ppfp === '1' && $fp_method === '') {
        echo json_encode(["status" => "waiting", "message" => "Waiting for method."]);
        exit;
    }

    // Ensure $pdo is set
    if (!isset($pdo)) {
        throw new Exception("PDO not defined");
    }

    // Check if entry exists with client_id
    $stmt = $pdo->prepare("SELECT id FROM cpns WHERE client_id = ?");
    $stmt->execute([$client_id]);
    $exists = $stmt->fetch();

    if ($exists) {
        // UPDATE existing
        $update = $pdo->prepare("UPDATE cpns SET ppfp_counselling = :ppfp, ppfp_counselling_method = :method WHERE client_id = :client_id");
        $update->execute([
            ':ppfp' => $ppfp,
            ':method' => $fp_method,
            ':client_id' => $client_id
        ]);
        echo json_encode(["status" => "success", "message" => "PPFP data updated."]);
    } else {
        // INSERT with safe minimal defaults
        $insert = $pdo->prepare("INSERT INTO cpns (client_id, ppfp_counselling, ppfp_counselling_method, marital_status, lmp, edd, age_gest, alv, arv, created_at)
        VALUES (:client_id, :ppfp, :method, 0, CURDATE(), CURDATE(), 0, 0, 0, CURDATE())");
        $insert->execute([
            ':client_id' => $client_id,
            ':ppfp' => $ppfp,
            ':method' => $fp_method
        ]);
        echo json_encode(["status" => "success", "message" => "PPFP data inserted."]);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "DB error: " . $e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Fatal error: " . $e->getMessage()]);
}
