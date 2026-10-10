<?php
require __DIR__.'/../../link2.php';
$db = new Database();
$conn = $db->connect();

$sql = "SELECT prod_id, description, full_desc, ncds FROM products WHERE ncds != '0'";
$stmt = $conn->prepare($sql);
$stmt->execute();
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode($data);
