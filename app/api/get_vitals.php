<?php
header('Content-Type: application/json'); // ✅ Tell the browser it's JSON

require_once __DIR__ . '/../../link2.php'; // your DB connection

// Basic validation
if (!isset($_GET['client_id']) || !isset($_GET['date'])) {
    echo json_encode(['error' => 'Missing parameters']);
    exit;
}

$client_id = $_GET['client_id'];
$date = $_GET['date'];

$db = new Database();
$conn = $db->connect();

// Query existing vitals
$sql = "
    SELECT 
        MAX(CASE WHEN indicator_id = 7 THEN value END) AS poids,
        MAX(CASE WHEN indicator_id = 8 THEN value END) AS taille,
        MAX(CASE WHEN indicator_id = 37 THEN value END) AS temperature,
        MAX(CASE WHEN indicator_id = 45 THEN comment END) AS tension,
        MAX(CASE WHEN indicator_id = 38 THEN value END) AS oxygen
    FROM evaluations_old
    WHERE client_id = ? AND date = ?
";

$stmt = $conn->prepare($sql);
$stmt->execute([$client_id, $date]);
$result = $stmt->fetch(PDO::FETCH_ASSOC);

if ($result) {
    echo json_encode($result);
} else {
    echo json_encode([]);
}
