<?php
// cpn/anc/php/save_preventive.php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../link2.php';
try { $pdo = (new Database())->connect(); } catch(Throwable $e){ http_response_code(500); echo json_encode(['status'=>'error','message'=>$e->getMessage()]); exit; }

$body = json_decode(file_get_contents('php://input'), true) ?? [];
$visit_id = (int)($body['visit_id'] ?? 0);
$client   = (int)($body['client_id'] ?? 0);
$keys = ['iron_folic_acid','mebendazole','treat_urinary_infection','mms','calcium','mosquito_net'];
$vals = [];
foreach($keys as $k){ $vals[$k] = ($body[$k] ?? 'no') === 'yes' ? 'yes' : 'no'; }

/*
CREATE TABLE IF NOT EXISTS anc_preventive (
  id INT AUTO_INCREMENT PRIMARY KEY,
  visit_id INT NOT NULL,
  client_id INT NOT NULL,
  iron_folic_acid ENUM('no','yes') NOT NULL DEFAULT 'no',
  mebendazole ENUM('no','yes') NOT NULL DEFAULT 'no',
  treat_urinary_infection ENUM('no','yes') NOT NULL DEFAULT 'no',
  mms ENUM('no','yes') NOT NULL DEFAULT 'no',
  calcium ENUM('no','yes') NOT NULL DEFAULT 'no',
  mosquito_net ENUM('no','yes') NOT NULL DEFAULT 'no',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_visit (visit_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
*/

try {
  $sql = "INSERT INTO anc_preventive
          (visit_id,client_id,iron_folic_acid,mebendazole,treat_urinary_infection,mms,calcium,mosquito_net)
          VALUES (:v,:c,:ifa,:meb,:uti,:mms,:cal,:mos)
          ON DUPLICATE KEY UPDATE
            iron_folic_acid=VALUES(iron_folic_acid),
            mebendazole=VALUES(mebendazole),
            treat_urinary_infection=VALUES(treat_urinary_infection),
            mms=VALUES(mms),
            calcium=VALUES(calcium),
            mosquito_net=VALUES(mosquito_net)";
  $stmt = $pdo->prepare($sql);
  $stmt->execute([
    ':v'=>$visit_id, ':c'=>$client,
    ':ifa'=>$vals['iron_folic_acid'], ':meb'=>$vals['mebendazole'], ':uti'=>$vals['treat_urinary_infection'],
    ':mms'=>$vals['mms'], ':cal'=>$vals['calcium'], ':mos'=>$vals['mosquito_net']
  ]);
  echo json_encode(['status'=>'success']);
} catch(Throwable $e){
  http_response_code(500); echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}
