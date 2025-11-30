<?php
// cpn/anc/php/list_vitals.php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../link2.php';
try { $pdo = (new Database())->connect(); } catch(Throwable $e){ http_response_code(500); echo json_encode(['status'=>'error','message'=>$e->getMessage()]); exit; }

$client = isset($_GET['client']) ? (int)$_GET['client'] : 0;
if (!$client) { http_response_code(400); echo json_encode(['status'=>'error','message'=>'client required']); exit; }

/*
CREATE TABLE IF NOT EXISTS anc_vitals (
  id INT AUTO_INCREMENT PRIMARY KEY,
  visit_id INT NULL,
  client_id INT NOT NULL,
  temperature_c DECIMAL(5,2) NULL,
  muac_cm DECIMAL(5,2) NULL,
  height_cm DECIMAL(5,2) NULL,
  respiratory_rate INT NULL,
  weight_kg DECIMAL(5,2) NULL,
  heart_rate INT NULL,
  fundal_height_cm DECIMAL(5,2) NULL,
  fetal_presentation VARCHAR(20) NULL,
  blood_pressure VARCHAR(20) NULL,
  fetal_heart_beat_bpm INT NULL,
  fetal_movement ENUM('no','yes') NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX(client_id), INDEX(visit_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
*/

try {
  $stmt = $pdo->prepare("SELECT * FROM anc_vitals WHERE client_id=:c ORDER BY id DESC LIMIT 1");
  $stmt->execute([':c'=>$client]);
  $row = $stmt->fetch(PDO::FETCH_ASSOC);
  echo json_encode(['status'=>'success','rows'=>$row ? [$row] : []]);
} catch (Throwable $e) {
  http_response_code(500); echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}
