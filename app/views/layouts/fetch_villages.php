<?php
header('Content-Type: application/json');
require "../../link.php";

if (!isset($_GET['cell_id'])) {
    echo json_encode(['error' => 'Country ID not provided']);
    exit;
}

$countryId = $_GET['cell_id'];

try {
    $stmt = $dbh->prepare("SELECT village_id, village FROM villages WHERE cell_id = :cell_id");
    $stmt->bindParam(':cell_id', $countryId, PDO::PARAM_INT);
    $stmt->execute();
    $cities = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($cities);
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
