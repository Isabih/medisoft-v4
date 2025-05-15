<?php
// header('Content-Type: application/json');
require_once '../../link2.php'; // Make sure the path is correct

// Initialize PDO connection
$database = new Database();
$pdo = $database->connect();

function formatNumber($num)
{
  return str_pad((int)$num, 4, "0", STR_PAD_LEFT);
}

// FOSA
$fosaStmt = $pdo->query("SELECT fosaid,percentage FROM address WHERE address_id = 1");
$fosaRow = $fosaStmt->fetch(PDO::FETCH_ASSOC);
$fosaid = formatNumber($fosaRow['fosaid'] ?? 0);

// facility
$facilityStmt = $pdo->query("SELECT * FROM address");
$facilityRow = $facilityStmt->fetch(PDO::FETCH_ASSOC);  
$facility = $facilityRow['hc'] ?? 'Unknown Facility';
$hc = htmlspecialchars($facilityRow['hc']); // Escape special characters
$ds = htmlspecialchars($facilityRow['district']); // Escape special characters
$ds = htmlspecialchars($facilityRow['percen']); // Escape special characters
$per= htmlspecialchars($facilityRow['percentage']); // Escape special characters