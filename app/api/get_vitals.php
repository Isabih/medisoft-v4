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
            MAX(CASE WHEN indicator_id = 7 THEN value END) AS poids,
            MAX(CASE WHEN indicator_id = 8 THEN value END) AS taille,
            MAX(CASE WHEN indicator_id = 37 THEN value END) AS temperature,
            MAX(CASE WHEN indicator_id = 45 THEN comment END) AS tension,
            MAX(CASE WHEN indicator_id = 38 THEN value END) AS oxygen,
            MAX(CASE WHEN indicator_id = 46 THEN value END) AS bmi,
            MAX(CASE WHEN indicator_id = 47 THEN value END) AS muac,
            MAX(CASE WHEN indicator_id = 48 THEN value END) AS pain_score
        FROM evaluations_old
        WHERE client_id = ? AND date = ?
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
            MAX(CASE WHEN indicator_id = 7 THEN value END) AS poids,
            MAX(CASE WHEN indicator_id = 8 THEN value END) AS taille,
            MAX(CASE WHEN indicator_id = 37 THEN value END) AS temperature,
            MAX(CASE WHEN indicator_id = 45 THEN comment END) AS tension,
            MAX(CASE WHEN indicator_id = 38 THEN value END) AS oxygen
        FROM evaluations_old
        WHERE client_id = ?
        GROUP BY date
        ORDER BY date DESC
        LIMIT 5
    ";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$client_id]);
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($result);
}
