<?php
require_once __DIR__ . '/config/database.php';
$pdo = HivDatabase::pdo();
if (!$pdo) die("No DB");

try {
    $stmt = $pdo->query("DESCRIBE hivcare_clients_extra");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
