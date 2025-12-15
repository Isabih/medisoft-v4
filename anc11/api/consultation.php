<?php
require_once __DIR__.'/../common/db.php';
require_once __DIR__.'/../common/helpers.php';

$clientId = isset($_GET['client_id']) ? intval($_GET['client_id']) : 0;
if ($clientId <= 0) json_out(["error"=>"Invalid client_id"],400);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
  $stmt = $pdo->prepare("SELECT * FROM anc_consultation WHERE patient_id=? ORDER BY visit_date DESC, anc_consultation_id DESC");
  $stmt->execute([$clientId]);
  json_out($stmt->fetchAll());
}

if ($method === 'POST') {
  $data = body_json();
  $data['patient_id'] = $clientId;
  require_fields($data, ['visit_date','catchment_area']);
  $isUpdate = !empty($data['anc_consultation_id']);

  if ($isUpdate) {
    $sql = "UPDATE anc_consultation SET practitioner_name=:practitioner_name, catchment_area=:catchment_area,
            visit_date=:visit_date, is_risky=:is_risky, comment=:comment
            WHERE anc_consultation_id=:id AND patient_id=:patient_id";
  } else {
    $sql = "INSERT INTO anc_consultation (patient_id, practitioner_name, catchment_area, visit_date, is_risky, comment)
            VALUES (:patient_id, :practitioner_name, :catchment_area, :visit_date, :is_risky, :comment)";
  }

  $stmt = $pdo->prepare($sql);
  $stmt->execute([
    ':patient_id'=>$clientId,
    ':practitioner_name'=>$data['practitioner_name']??null,
    ':catchment_area'=>$data['catchment_area'],
    ':visit_date'=>$data['visit_date'],
    ':is_risky'=>($data['is_risky']===''||!isset($data['is_risky']))?null:(int)$data['is_risky'],
    ':comment'=>$data['comment']??null,
    ':id'=>$data['anc_consultation_id']??null
  ]);

  json_out(['ok'=>true]);
}

if ($method === 'DELETE') {
  $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
  if ($id<=0) json_out(["error"=>"Missing id"],400);
  $stmt = $pdo->prepare("DELETE FROM anc_consultation WHERE anc_consultation_id=? AND patient_id=?");
  $stmt->execute([$id,$clientId]);
  json_out(['ok'=>true]);
}

json_out(["error"=>"Method not allowed"],405);
