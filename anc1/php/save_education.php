<?php
// cpn/anc/php/save_education.php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../link2.php';
try { $pdo = (new Database())->connect(); } catch(Throwable $e){ http_response_code(500); echo json_encode(['status'=>'error','message'=>$e->getMessage()]); exit; }

$body = json_decode(file_get_contents('php://input'), true) ?? [];
$visit_id = (int)($body['visit_id'] ?? 0);
$client   = (int)($body['client_id'] ?? 0);

// whitelist of flags coming from your UI
$flags = [
 'family_planning','post_partum_family_planning','malaria_prevention','hiv_prevention','nutrition',
 'birth_preparedness','anc_calendar','pregnancy_complications','danger_signs','mental_health',
 'avoid_domestic_violence','avoid_tobacco_alcohol_unprescribed_meds','cafeine_prevention','hygiene','vital_signs_fetched'
];

$data = [];
foreach ($flags as $f) { $data[$f] = ($body[$f] ?? 'no') === 'yes' ? 'yes' : 'no'; }

/*
CREATE TABLE IF NOT EXISTS anc_education (
  id INT AUTO_INCREMENT PRIMARY KEY,
  visit_id INT NOT NULL,
  client_id INT NOT NULL,
  family_planning ENUM('no','yes') DEFAULT 'no',
  post_partum_family_planning ENUM('no','yes') DEFAULT 'no',
  malaria_prevention ENUM('no','yes') DEFAULT 'no',
  hiv_prevention ENUM('no','yes') DEFAULT 'no',
  nutrition ENUM('no','yes') DEFAULT 'no',
  birth_preparedness ENUM('no','yes') DEFAULT 'no',
  anc_calendar ENUM('no','yes') DEFAULT 'no',
  pregnancy_complications ENUM('no','yes') DEFAULT 'no',
  danger_signs ENUM('no','yes') DEFAULT 'no',
  mental_health ENUM('no','yes') DEFAULT 'no',
  avoid_domestic_violence ENUM('no','yes') DEFAULT 'no',
  avoid_tobacco_alcohol_unprescribed_meds ENUM('no','yes') DEFAULT 'no',
  cafeine_prevention ENUM('no','yes') DEFAULT 'no',
  hygiene ENUM('no','yes') DEFAULT 'no',
  vital_signs_fetched ENUM('no','yes') DEFAULT 'no',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_visit (visit_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
*/

try {
  $cols = "visit_id,client_id," . implode(',', $flags);
  $holders = ':v,:c,' . implode(',', array_map(fn($f)=>':'.$f, $flags));
  $sql = "INSERT INTO anc_education ($cols) VALUES ($holders)
          ON DUPLICATE KEY UPDATE " . implode(',', array_map(fn($f)=>"$f=VALUES($f)", $flags));
  $stmt = $pdo->prepare($sql);

  $params = [':v'=>$visit_id, ':c'=>$client];
  foreach ($flags as $f) $params[':'.$f] = $data[$f];

  $stmt->execute($params);
  echo json_encode(['status'=>'success']);
} catch(Throwable $e){
  http_response_code(500); echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}
