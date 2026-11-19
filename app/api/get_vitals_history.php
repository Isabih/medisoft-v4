<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../link2.php';

if (!isset($_GET['client_id'])) {
    echo json_encode(['error' => 'Missing client_id']);
    exit;
}

$client_id = $_GET['client_id'];

$db = new Database();
$conn = $db->connect();

// Fetch distinct dates with vitals for this client
$sql = "
    SELECT 
        date,
        MAX(CASE WHEN vital_id = 3 THEN value END) AS poids,
        MAX(CASE WHEN vital_id = 2 THEN value END) AS taille,
        MAX(CASE WHEN vital_id = 29 THEN value END) AS temperature,
        MAX(CASE WHEN vital_id = 11 THEN value END) AS systolic,
        MAX(CASE WHEN vital_id = 12 THEN value END) AS diastolic,
        MAX(CASE WHEN vital_id = 20 THEN value END) AS oxygen,
        MAX(CASE WHEN vital_id = 1 THEN value END) AS bmi,
        MAX(CASE WHEN vital_id = 27 THEN value END) AS muac,
        MAX(CASE WHEN vital_id = 28 THEN value END) AS pain_score,
        MAX(CASE WHEN vital_id = 30 THEN value END) AS heart_rate,
        MAX(CASE WHEN vital_id = 5 THEN value END) AS respiration_rate

    FROM vital_sign
    WHERE patient_id = ?
    GROUP BY date
    ORDER BY date DESC
";

$stmt = $conn->prepare($sql);
$stmt->execute([$client_id]);

$history = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($history);