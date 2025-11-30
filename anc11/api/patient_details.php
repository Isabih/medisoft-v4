<?php
require_once __DIR__.'/../common/db.php';
require_once __DIR__.'/../common/helpers.php';

$clientId = isset($_GET['client_id']) ? intval($_GET['client_id']) : 0;
if ($clientId <= 0) json_out(["error"=>"Invalid client_id"],400);

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
  case 'GET': // list
    $stmt = $pdo->prepare("SELECT * FROM anc_patient_details WHERE patient_id=? ORDER BY visit_date DESC, anc_patient_details_id DESC");
    $stmt->execute([$clientId]);
    json_out($stmt->fetchAll());
    break;

  case 'POST': // create or update
    $data = body_json();
    $data['patient_id'] = $clientId;

    $required = ['visit_date','marital_status','gravida','abortions','lmp_date','edd_date'];
    require_fields($data, $required);

    $isUpdate = !empty($data['anc_patient_details_id']);
    if ($isUpdate) {
      $sql = "UPDATE anc_patient_details SET
                upid=:upid, religion=:religion, marital_status=:marital_status, blood_group=:blood_group,
                phone_number=:phone_number, accompanied_by_partner=:accompanied_by_partner, partner_name=:partner_name,
                visit_date=:visit_date, invoiced=:invoiced, gravida=:gravida, abortions=:abortions,
                lmp_date=:lmp_date, edd_date=:edd_date
              WHERE anc_patient_details_id=:id AND patient_id=:patient_id";
    } else {
      $sql = "INSERT INTO anc_patient_details
              (patient_id, upid, religion, marital_status, blood_group, phone_number, accompanied_by_partner, partner_name,
               visit_date, invoiced, gravida, abortions, lmp_date, edd_date)
               VALUES
              (:patient_id, :upid, :religion, :marital_status, :blood_group, :phone_number, :accompanied_by_partner, :partner_name,
               :visit_date, :invoiced, :gravida, :abortions, :lmp_date, :edd_date)";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
      ':patient_id'=>$clientId,
      ':upid'=>$data['upid']??null,
      ':religion'=>$data['religion']??null,
      ':marital_status'=>$data['marital_status'],
      ':blood_group'=>$data['blood_group']??null,
      ':phone_number'=>$data['phone_number']??null,
      ':accompanied_by_partner'=>(isset($data['accompanied_by_partner']) && (int)$data['accompanied_by_partner']===1)?1:0,
      ':partner_name'=>$data['partner_name']??null,
      ':visit_date'=>$data['visit_date'],
      ':invoiced'=>!empty($data['invoiced'])?1:0,
      ':gravida'=>$data['gravida'],
      ':abortions'=>$data['abortions'],
      ':lmp_date'=>$data['lmp_date'],
      ':edd_date'=>$data['edd_date'],
      ':id'=>$data['anc_patient_details_id']??null
    ]);

    json_out(['ok'=>true]);
    break;

  case 'DELETE':
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    if ($id<=0) json_out(["error"=>"Missing id"],400);
    $stmt = $pdo->prepare("DELETE FROM anc_patient_details WHERE anc_patient_details_id=? AND patient_id=?");
    $stmt->execute([$id,$clientId]);
    json_out(['ok'=>true]);
    break;

  default:
    json_out(["error"=>"Method not allowed"], 405);
}
