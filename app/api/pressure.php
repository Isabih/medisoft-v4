<?php

require_once  __DIR__ . '/../../link2.php';
require_once  __DIR__ . '/../models/ClientData.php';

$clientId = isset($_GET['client_id']) ? (int) $_GET['client_id'] : null;
$year = isset($_GET['year']) ? (int) $_GET['year'] : null;

if (!$clientId || !$year) {
    echo json_encode([
        'success' => false,
        'message' => 'Missing client_id or year'
    ]);
    exit;
}

error_log("📥 Pressure API request: client_id=$clientId, year=$year");

$database = new Database();
$dbh = $database->connect();

try {
    $query = "SELECT cd.client_id, cd.value, cd.comment, cd.vitael_id, v.vitael, cd.date
          FROM ncds cd 
          LEFT JOIN vitael_sign v ON cd.vitael_id = v.id 
          WHERE cd.client_id = :client_id
            AND cd.vitael_id IN (11, 12, 19)
            AND YEAR(cd.date) = :year
          ORDER BY cd.date ASC";

    $stmt = $dbh->prepare($query);
    $stmt->bindParam(':client_id', $clientId, PDO::PARAM_INT);
    $stmt->bindParam(':year', $year, PDO::PARAM_INT);
    $stmt->execute();

    $pressureVitals = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'client_id' => $clientId,
        'year' => $year,
        'vitals' => $pressureVitals
    ]);
} catch (PDOException $e) {
    error_log("❌ Pressure API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error'
    ]);
}
