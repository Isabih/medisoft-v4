<?php
// temporary schema probe — removed after use
include __DIR__ . '/../../link.php';
header('Content-Type: application/json');
$r = $link->query("SELECT COLUMN_NAME, COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lab_results'");
echo json_encode($r->fetch_all(MYSQLI_ASSOC));
