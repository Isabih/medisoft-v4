<?php
// cpn/anc/php/lab_create_request.php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../link2.php';
try { $pdo = (new Database())->connect(); } catch(Throwable $e){ http_response_code(500); echo json_encode(['status'=>'error','message'=>$e->getMessage()]); exit; }

$body = json_decode(file_get_contents('php://input'), true) ?? [];
$visit_id = (int)($body['visit_id'] ?? 0);
$client   = (int)($body['client_id'] ?? 0);
$reason   = $body['lab_request_reason'] ?? 'check_up';
$billable = $body['is_billable'] ?? 'no';
$info     = $body['clinical_info'] ?? '';

/*
CREATE TABLE IF NOT EXISTS anc_lab_request (
  id INT AUTO_INCREMENT PRIMARY KEY,
  visit_id INT NOT NULL,
  client_id INT NOT NULL,
  reason VARCHAR(50) NULL,
  is_billable ENUM('no','yes') NOT NULL DEFAULT 'no',
  clinical_info TEXT NULL,
  request_datetime DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS anc_lab_result (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lab_request_id INT NOT NULL,
  analyte_name VARCHAR(80) NOT NULL,
  analyte_code VARCHAR(20) NULL,
  result_text VARCHAR(100) NULL,
  result_numeric DECIMAL(12,4) NULL,
  unit VARCHAR(20) NULL,
  normal_range VARCHAR(50) NULL,
  result_status VARCHAR(20) NULL,
  result_datetime DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX(lab_request_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
*/

try {
  $stmt = $pdo->prepare("INSERT INTO anc_lab_request (visit_id, client_id, reason, is_billable, clinical_info, request_datetime)
                         VALUES (:v,:c,:r,:b,:i, NOW())");
  $stmt->execute([':v'=>$visit_id, ':c'=>$client, ':r'=>$reason, ':b'=>$billable, ':i'=>$info]);
  echo json_encode(['status'=>'success','lab_request_id'=>(int)$pdo->lastInsertId()]);
} catch(Throwable $e){
  http_response_code(500); echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}
