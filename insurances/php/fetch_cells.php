<?php
header('Content-Type: application/json');
require "../../link.php";

if (!isset($_GET['sector_id'])) {
    echo json_encode(['error' => 'Country ID not provided']);
    exit;
}

$countryId = $_GET['sector_id'];

try {
    // $pdo = new PDO("mysql:host=localhost;dbname=your_database", "your_username", "your_password");
    // $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $dbh->prepare("SELECT cell_id, cell FROM cells_client WHERE sector_id = :sector_id");
    $stmt->bindParam(':sector_id', $countryId, PDO::PARAM_INT);
    $stmt->execute();
    $cities = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($cities);
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
