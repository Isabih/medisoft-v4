<?php
header('Content-Type: application/json');
require "../../link.php";

if (!isset($_GET['district_id'])) {
    echo json_encode(['error' => 'Country ID not provided']);
    exit;
}

$countryId = $_GET['district_id'];

try {
    // $pdo = new PDO("mysql:host=localhost;dbname=your_database", "your_username", "your_password");
    // $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $dbh->prepare("SELECT sector_id, sector FROM sectors_client WHERE district_id = :district_id");
    $stmt->bindParam(':district_id', $countryId, PDO::PARAM_INT);
    $stmt->execute();
    $cities = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($cities);
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
