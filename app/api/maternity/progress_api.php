<?php
header("Content-Type: application/json");
require_once 'link.php';

$pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
]);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (!isset($_GET['client_id'])) {
        echo json_encode(["status" => "error", "message" => "Missing client_id"]);
        exit;
    }

    $client_id = intval($_GET['client_id']);
    $stmt = $pdo->prepare("SELECT * FROM progress_note WHERE patient_id = :client_id ORDER BY created_at DESC");
    $stmt->execute([':client_id' => $client_id]);
    echo json_encode($stmt->fetchAll());
    exit;
}

if ($method === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    if (!isset($data['client_id'])) {
        echo json_encode(["status" => "error", "message" => "Missing client_id"]);
        exit;
    }

    $stmt = $pdo->prepare("
        INSERT INTO progress_note
        (patient_id, practitionel, consultation, date_time, subjective, objective, assessement, plan, user_id, created_at)
        VALUES 
        (:client_id, :practitionel, :consultation, :date_time, :subjective, :objective, :assessement, :plan, :user_id, NOW())
    ");
    $stmt->execute([
        ':client_id' => $data['client_id'],
        ':practitionel' => $data['practitionel'],
        ':consultation' => $data['consultation'],
        ':date_time' => $data['date_time'],
        ':subjective' => $data['subjective'],
        ':objective' => $data['objective'],
        ':assessement' => $data['assessement'],
        ':plan' => $data['plan'],
        ':user_id' => $data['user_id']
    ]);

    echo json_encode(["status" => "success", "message" => "Progress note saved"]);
    exit;
}

echo json_encode(["status" => "error", "message" => "Invalid request"]);
exit;
?>
