<?php
header('Content-Type: application/json');
require "../../link.php";
try {

    $stmt = $dbh->prepare("SELECT district_id, district FROM districts_client ORDER BY district");
    $stmt->execute();
    $countries = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($countries);
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
