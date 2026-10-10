<?php
require __DIR__.'/../../link2.php';
$db = new Database();
$conn = $db->connect();

$prod_id = $_POST['prod_id'] ?? null;
$ncds = $_POST['ncds'] ?? null;

if (!$prod_id || !$ncds) {
	echo json_encode(['success' => false, 'message' => 'Missing prod_id or ncds']);
	exit;
}

$sql = "UPDATE products SET ncds = :ncds WHERE prod_id = :prod_id";
$stmt = $conn->prepare($sql);

try {
	$stmt->execute([':ncds' => $ncds, ':prod_id' => $prod_id]);
	echo json_encode(['success' => true]);
} catch (PDOException $e) {
	echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
