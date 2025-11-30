<?php
// cpn/anc/php/lab_add_result.php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../link2.php';
try { $pdo = (new Database())->connect(); } catch(Throwable $e){ http_response_code(500); echo json_encode(['status'=>'error','message'=>$e->getMessage()]); exit; }

$body = json_decode(file_get_contents('php://input'), true) ?? [];
$params = [
  ':req'   => (int)($body['lab_request_id'] ?? 0),
  ':name'  => $body['analyte_name'] ?? '',
  ':code'  => $body['analyte_code'] ?? null,
  ':rtxt'  => $body['result_text'] ?? null,
  ':rnum'  => isset($body['result_numeric']) ? $body['result_numeric'] : null,
  ':unit'  => $body['unit'] ?? null,
  ':range' => $body['normal_range'] ?? null,
  ':stat'  => $body['result_status'] ?? 'final',
  ':dt'    => $body['result_datetime'] ?? null
];

try {
  $sql = "INSERT INTO anc_lab_result
          (lab_request_id, analyte_name, analyte_code, result_text, result_numeric, unit, normal_range, result_status, result_datetime)
          VALUES (:req,:name,:code,:rtxt,:rnum,:unit,:range,:stat,:dt)";
  $stmt = $pdo->prepare($sql);
  $stmt->execute($params);
  echo json_encode(['status'=>'success','lab_result_id'=>(int)$pdo->lastInsertId()]);
} catch(Throwable $e){
  http_response_code(500); echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}
