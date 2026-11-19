<?php
require __DIR__ . '/../api_auth_guard.php';
require __DIR__ . '/../link2.php';

$client_id = $_GET['client_id'] ?? '';
if (!$client_id) {
  echo json_encode([]);
  exit;
}

try {
  $db = (new Database())->connect();
  $stmt = $db->prepare("SELECT id, section, complaint, cpon1, cpon2, cpon3, cpon4, comments 
                          FROM cpon_records WHERE patient_id = :client_id ORDER BY id ASC");
  $stmt->execute(['client_id' => $client_id]);
  $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
  echo json_encode($data);
} catch (Exception $e) {
  echo json_encode(['error' => $e->getMessage()]);
}
