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
        MAX(CASE WHEN indicator_id = 7 THEN value END) AS poids,
        MAX(CASE WHEN indicator_id = 8 THEN value END) AS taille,
        MAX(CASE WHEN indicator_id = 37 THEN value END) AS temperature,
        MAX(CASE WHEN indicator_id = 45 THEN comment END) AS tension,
        MAX(CASE WHEN indicator_id = 38 THEN value END) AS oxygen,
        MAX(CASE WHEN indicator_id = 46 THEN value END) AS bmi,
        MAX(CASE WHEN indicator_id = 47 THEN value END) AS muac,
        MAX(CASE WHEN indicator_id = 48 THEN value END) AS pain_score

    FROM evaluations_old
    WHERE client_id = ?
    GROUP BY date
    ORDER BY date DESC
";

$stmt = $conn->prepare($sql);
$stmt->execute([$client_id]);

$history = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($history);
