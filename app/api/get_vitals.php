<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../link2.php';

$client_id = $_GET['client_id'] ?? null;
$date = $_GET['date'] ?? null;

if (!$client_id) {
    echo json_encode(['error' => 'Missing client_id']);
    exit;
}

$db = new Database();
$conn = $db->connect();

if ($date) {
    // ✅ Fetch vitals for a specific date
    $sql = "
        SELECT 
            MAX(CASE WHEN vital_id = 3 THEN value END) AS poids,
            MAX(CASE WHEN vital_id = 2 THEN value END) AS taille,
            MAX(CASE WHEN vital_id = 29 THEN value END) AS temperature,
            MAX(CASE WHEN vital_id = 11 THEN value END) AS systolic,
            MAX(CASE WHEN vital_id = 12 THEN value END) AS diastolic,
            MAX(CASE WHEN vital_id = 20 THEN value END) AS oxygen,
            MAX(CASE WHEN vital_id = 1 THEN value END) AS bmi,
            MAX(CASE WHEN vital_id = 27 THEN value END) AS muac,
            MAX(CASE WHEN vital_id = 28 THEN value END) AS pain_score

    FROM vital_sign WHERE patient_id = ? AND date = ?
    ";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$client_id, $date]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode($result ?: []);
} else {
    // ✅ Fetch vitals history (multiple dates)
    $sql = "
        SELECT 
            date,
            MAX(CASE WHEN vital_id = 3 THEN value END) AS poids,
            MAX(CASE WHEN vital_id = 2 THEN value END) AS taille,
            MAX(CASE WHEN vital_id = 29 THEN value END) AS temperature,
            MAX(CASE WHEN vital_id = 11 THEN value END) AS systolic,
            MAX(CASE WHEN vital_id = 12 THEN value END) AS diastolic,
            MAX(CASE WHEN vital_id = 38 THEN value END) AS oxygen,
        FROM vital_sign
        WHERE patient_id = ?
        GROUP BY date
        ORDER BY date DESC
        LIMIT 5
    ";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$client_id]);
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($result);
}