<?php
header("Content-Type: application/json");
include_once "../../../link2.php";

$service = isset($_GET['service']) ? (int) $_GET['service'] : 0;
$date    = (isset($_GET['date']) && $_GET['date'] !== '') ? $_GET['date'] : date('Y-m-d');

if (!$service) {
    echo json_encode(["status" => "error", "message" => "No service provided", "count" => 0]);
    exit;
}

try {
    $db   = new Database();
    $conn = $db->connect();

    /* -----------------------------------------------------------------------
     * Mirrors getLabResultsCount() in app/api/get_one_client_info.php (same
     * WHERE conditions, same COUNT(DISTINCT client_id)) so this poll's count
     * always agrees with the badge already rendered on the Lab Results
     * button at page load - just reachable over AJAX (with parameterized
     * SQL) so opd/js/navbar.js can poll it and detect when the count rises.
     * ------------------------------------------------------------------- */
    $stmt = $conn->prepare("
        SELECT COUNT(DISTINCT lr.client_id) AS count
        FROM lab_results lr
        INNER JOIN clientts c ON lr.client_id = c.client_id
        WHERE lr.date = :date AND c.service_id = :service AND c.token_end IS NULL
    ");
    $stmt->bindValue(':date', $date, PDO::PARAM_STR);
    $stmt->bindValue(':service', $service, PDO::PARAM_INT);
    $stmt->execute();

    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        "status" => "success",
        "count" => (int) ($row['count'] ?? 0),
    ]);
} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage(),
        "count" => 0,
    ]);
}
