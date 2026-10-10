<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../link2.php';

try {
    // Get parameters from the URL query string
    $client_id   = $_GET['client_id'] ?? null;
    $service     = $_GET['service'] ?? null;     // optional
    $record_date = $_GET['record_date'] ?? null; // optional
    $latest      = isset($_GET['latest']) ? (int)$_GET['latest'] : 0;

    // Check if the client_id is provided
    if (!$client_id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'client_id is required']);
        exit;
    }

    // Connect to the database
    $database = new Database();
    $dbh = $database->connect();

    // Prepare the SQL query depending on the parameters
    if ($latest) {
        // Query for the latest row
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

    // Execute the query
    $stmt->execute();
    
    // Fetch the result
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    // Return the data in JSON format
    echo json_encode(['success' => true, 'data' => $row ?: (object)[]]);
} catch (Throwable $e) {
    // If an error occurs, return the error message
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
    error_log('Error: ' . $e->getMessage()); // Log the error to the server logs
}
