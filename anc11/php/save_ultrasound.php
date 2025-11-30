<?php
// cpn/anc/php/save_ultrasound.php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../link2.php';
try { $pdo = (new Database())->connect(); } catch(Throwable $e){ http_response_code(500); echo json_encode(['status'=>'error','message'=>$e->getMessage()]); exit; }

$body = json_decode(file_get_contents('php://input'), true) ?? [];
$visit_id = (int)($body['visit_id'] ?? 0);
$done     = ($body['done'] ?? 'no') === 'yes' ? 'yes' : 'no';

/*
CREATE TABLE IF NOT EXISTS anc_ultrasound (
  id INT AUTO_INCREMENT PRIMARY KEY,
  visit_id INT NOT NULL,
  done ENUM('no','yes') NOT NULL DEFAULT 'no',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_visit (visit_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
*/

try {
  // upsert
  $stmt = $pdo->prepare("INSERT INTO anc_ultrasound (visit_id, done) VALUES (:v,:d)
                         ON DUPLICATE KEY UPDATE done=VALUES(done)");
  $stmt->execute([':v'=>$visit_id, ':d'=>$done]);
  echo json_encode(['status'=>'success']);
} catch(Throwable $e){
  http_response_code(500); echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}
