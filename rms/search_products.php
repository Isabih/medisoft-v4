<?php
include(__DIR__ . '/../link.php');
global $dbh;

$program = $_GET['program'] ?? '';
$search = $_GET['search'] ?? '';

if (!$program || !$search) {
    echo json_encode([]);
    exit;
}

$searchTerm = '%' . $search .'%';
$query = "SELECT npc_code, material_description FROM rms_products 
          WHERE program = ? AND material_description LIKE ? 
          ORDER BY material_description ASC
          LIMIT 10";
$stmt = $dbh->prepare($query);
$stmt->execute([$program, $searchTerm]);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($products);
?>
