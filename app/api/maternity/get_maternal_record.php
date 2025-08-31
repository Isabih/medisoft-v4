<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../link2.php';

try {
    $client_id   = $_GET['client_id'] ?? null;
    $service     = $_GET['service']   ?? null;     // optional
    $record_date = $_GET['record_date'] ?? null;   // optional
    $latest      = isset($_GET['latest']) ? (int)$_GET['latest'] : 0;

    if (!$client_id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'client_id is required']);
        exit;
    }

    $database = new Database();
    $dbh = $database->connect();

    if ($latest) {
        // Get the latest row
        $sql = "SELECT * FROM maternal_records
                WHERE client_id = :client_id"
              . ($service ? " AND service = :service" : "")
              . " ORDER BY COALESCE(created_at, record_date) DESC LIMIT 1";
        $stmt = $dbh->prepare($sql);
        $stmt->bindValue(':client_id', $client_id);
        if ($service) $stmt->bindValue(':service', $service);
    } else {
        // Default to today if no date is passed
        $date = $record_date ?: date('Y-m-d');
        $sql = "SELECT * FROM maternal_records
                WHERE client_id = :client_id
                  AND record_date = :record_date"
              . ($service ? " AND service = :service" : "")
              . " LIMIT 1";
        $stmt = $dbh->prepare($sql);
        $stmt->bindValue(':client_id', $client_id);
        $stmt->bindValue(':record_date', $date);
        if ($service) $stmt->bindValue(':service', $service);
    }

    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'data' => $row ?: (object)[]]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: '.$e->getMessage()]);
}
