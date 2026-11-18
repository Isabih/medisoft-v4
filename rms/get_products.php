<?php
include(__DIR__ . '/link.php');
global $dbh;

$program = $_GET['program'] ?? '';

if (!$program) {
    echo json_encode([]);
    exit;
}

$query = "SELECT npc_code, material_description FROM rms_products WHERE program = ? AND material_description IS NOT NULL ORDER BY material_description";
$stmt = $dbh->prepare($query);
$stmt->execute([$program]);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($products);
?>