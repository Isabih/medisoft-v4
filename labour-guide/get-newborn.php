<?php
require __DIR__ . '/../api_auth_guard.php';
header('Content-Type: application/json');
require __DIR__ . '/../link2.php';
try {
    $db = (new Database())->connect();
    $id = $_GET['id'] ?? null;
    if (!$id) throw new Exception('Missing id');

    $stmt = $db->prepare("SELECT * FROM newborn_details WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) echo json_encode($row);
    else throw new Exception('Not found');
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}
