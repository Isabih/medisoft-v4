<?php
require_once __DIR__.'/../common/db.php';
require_once __DIR__.'/../common/helpers.php';

$clientId = isset($_GET['client_id']) ? intval($_GET['client_id']) : 0;
if ($clientId <= 0) json_out(["error"=>"Invalid client_id"],400);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
  $who = isset($_GET['who']) && in_array($_GET['who'],['Woman','Partner']) ? $_GET['who'] : 'Woman';
  $stmt = $pdo->prepare("
    SELECT lo.*, c.visit_date
    FROM anc_lab_orders lo
    JOIN anc_consultation c ON c.anc_consultation_id=lo.consultation_id
    WHERE lo.patient_id=? AND lo.who=?
    ORDER BY requested_at DESC");
  $stmt->execute([$clientId, $who]);
  json_out($stmt->fetchAll());
}

if ($method === 'POST') {
  $data = body_json();
  $data['patient_id'] = $clientId;

  require_fields($data, ['consultation_id','requested_at','lab_test_code','request_reason','who']);

  $isUpdate = !empty($data['anc_lab_order_id']);
  if ($isUpdate) {
    $sql = "UPDATE anc_lab_orders SET
              consultation_id=:consultation_id, who=:who, lab_test_code=:code, lab_test_name=:name,
              clinical_info=:info, request_reason=:reason, is_billable=:billable, non_insured_consumables=:cons,
              test_requested=:requested, invoiced=:invoiced, requested_at=:requested_at
            WHERE anc_lab_order_id=:id AND patient_id=:patient_id";
  } else {
    $sql = "INSERT INTO anc_lab_orders
            (patient_id, consultation_id, who, lab_test_code, lab_test_name, clinical_info, request_reason,
             is_billable, non_insured_consumables, test_requested, invoiced, requested_at)
            VALUES
            (:patient_id, :consultation_id, :who, :code, :name, :info, :reason,
             :billable, :cons, :requested, :invoiced, :requested_at)";
  }

  $stmt = $pdo->prepare($sql);
  $stmt->execute([
    ':patient_id'=>$clientId,
    ':consultation_id'=>$data['consultation_id'],
    ':who'=>$data['who'],
    ':code'=>$data['lab_test_code'],
    ':name'=>$data['lab_test_name']??null,
    ':info'=>$data['clinical_info']??null,
    ':reason'=>$data['request_reason'],
    ':billable'=>!empty($data['is_billable'])?1:0,
    ':cons'=>$data['non_insured_consumables']??null,
    ':requested'=>!empty($data['test_requested'])?1:0,
    ':invoiced'=>!empty($data['invoiced'])?1:0,
    ':requested_at'=>$data['requested_at'],
    ':id'=>$data['anc_lab_order_id']??null
  ]);

  json_out(['ok'=>true]);
}

if ($method === 'DELETE') {
  $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
  if ($id<=0) json_out(["error"=>"Missing id"],400);
  $stmt = $pdo->prepare("DELETE FROM anc_lab_orders WHERE anc_lab_order_id=? AND patient_id=?");
  $stmt->execute([$id,$clientId]);
  json_out(['ok'=>true]);
}

json_out(['error'=>'Method not allowed'],405);
