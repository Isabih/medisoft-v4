<?php
header("Content-Type: application/json");

<<<<<<< HEAD
$host = "localhost";
$dbname = "gihogwe";
$user = "root";
$password = "";
=======
require_once '../config/database.php'; // Make sure the path is correct

$database = new Database();
$pdo = $database->connect();
>>>>>>> 69e17772e370016cb3fc346415998c021963f521

try {
    $query = "SELECT id, service FROM services";
    $stmt = $pdo->query($query);
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(["status" => "success", "data" => $services]);
} catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>
