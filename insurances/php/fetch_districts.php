<?php
header('Content-Type: application/json');
require "../../link.php";
try {
    // $pdo = new PDO("mysql:host=localhost;dbname=remerakgl", "root", "your_password");
    // $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $dbh->prepare("SELECT district_id, district FROM districts_client ORDER BY district");
    $stmt->execute();
    $countries = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($countries);
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
