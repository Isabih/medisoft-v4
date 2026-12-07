<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');

require_once __DIR__ . '/../../link2.php';

try {
    $db = new Database();
    $conn = $db->connect();

    $stmt = $conn->query("SELECT ip.id, i.insurance, ip.percentage, ip.categorie FROM insurances i JOIN insurance_patients ip ON ip.insu_id = i.id ORDER BY i.insurance ASC, ip.categorie ASC, ip.percentage ASC");
    $insurances = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($insurances);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => "Failed to fetch insurances", "details" => $e->getMessage()]);
}