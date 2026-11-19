<?php
// header('Content-Type: application/json');
require_once  __DIR__ . '/../../link2.php'; // Make sure the path is correct

// Initialize PDO connection
$database = new Database();
$pdo = $database->connect();

// facility
$facilityStmt = $pdo->query("SELECT * FROM address");
$facilityRow = $facilityStmt->fetch(PDO::FETCH_ASSOC);
$facility = $facilityRow['hc'] ?? 'Unknown Facility';
$hc = htmlspecialchars($facilityRow['hc']); // Escape special characters
$ds = htmlspecialchars($facilityRow['district']); // Escape special characters
