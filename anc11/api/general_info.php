<?php
require_once __DIR__.'/../common/db.php';
require_once __DIR__.'/../common/helpers.php';

$clientId = isset($_GET['client_id']) ? intval($_GET['client_id']) : 0;
if ($clientId <= 0) json_out(["error"=>"Invalid client_id"],400);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
  $stmt = $pdo->prepare("
    SELECT gi.*, c.visit_date
    FROM anc_general_info gi
    JOIN anc_consultation c ON c.anc_consultation_id = gi.consultation_id
    WHERE gi.patient_id=?
    ORDER BY c.visit_date DESC, gi.anc_general_info_id DESC");
  $stmt->execute([$clientId]);
  json_out($stmt->fetchAll());
}

if ($method === 'POST') {
  $data = body_json();
  $data['patient_id'] = $clientId;

  require_fields($data, ['consultation_id','surgical_cervical_trauma','kidney_history','taking_medicines','diabetes_history','lung_disease_history','medical_allergies','hypertension_history','alcohol_use','mental_illness','tobacco_use','hiv_test','sti_screening']);

  // normalize multi-select SET
  $torch = null;
  if (!empty($data['torch_screening']) && is_array($data['torch_screening'])) {
    $allowed = ['Toxoplasmosis','Rubella','Cytomegalovirus','Herpes','Hepatitis'];
    $sel = array_values(array_intersect($allowed, $data['torch_screening']));
    $torch = implode(',', $sel); // MySQL SET accepts comma-separated values
  }

  $isUpdate = !empty($data['anc_general_info_id']);
  if ($isUpdate) {
    $sql = "UPDATE anc_general_info SET
              consultation_id=:consultation_id,
              surgical_cervical_trauma=:sct, kidney_history=:kidney_history,
              taking_medicines=:taking_medicines, diabetes_history=:diabetes_history,
              lung_disease_history=:lung_disease_history, medical_allergies=:medical_allergies,
              allergy_spec=:allergy_spec, hypertension_history=:hypertension_history,
              alcohol_use=:alcohol_use, mental_illness=:mental_illness, tobacco_use=:tobacco_use,
              hiv_test=:hiv_test, torch_screening=:torch_screening, sti_screening=:sti_screening
            WHERE anc_general_info_id=:id AND patient_id=:patient_id";
  } else {
    $sql = "INSERT INTO anc_general_info
            (patient_id, consultation_id, surgical_cervical_trauma, kidney_history, taking_medicines, diabetes_history,
             lung_disease_history, medical_allergies, allergy_spec, hypertension_history, alcohol_use, mental_illness, tobacco_use,
             hiv_test, torch_screening, sti_screening)
            VALUES
            (:patient_id, :consultation_id, :sct, :kidney_history, :taking_medicines, :diabetes_history,
             :lung_disease_history, :medical_allergies, :allergy_spec, :hypertension_history, :alcohol_use, :mental_illness, :tobacco_use,
             :hiv_test, :torch_screening, :sti_screening)";
  }

  $stmt = $pdo->prepare($sql);
  $stmt->execute([
    ':patient_id'=>$clientId,
    ':consultation_id'=>$data['consultation_id'],
    ':sct'=>$data['surgical_cervical_trauma'],
    ':kidney_history'=>$data['kidney_history'],
    ':taking_medicines'=>$data['taking_medicines'],
    ':diabetes_history'=>$data['diabetes_history'],
    ':lung_disease_history'=>$data['lung_disease_history'],
    ':medical_allergies'=>$data['medical_allergies'],
    ':allergy_spec'=>$data['allergy_spec']??null,
    ':hypertension_history'=>$data['hypertension_history'],
    ':alcohol_use'=>$data['alcohol_use'],
    ':mental_illness'=>$data['mental_illness'],
    ':tobacco_use'=>$data['tobacco_use'],
    ':hiv_test'=>$data['hiv_test'],
    ':torch_screening'=>$torch,
    ':sti_screening'=>$data['sti_screening'],
    ':id'=>$data['anc_general_info_id']??null
  ]);

  json_out(['ok'=>true]);
}

if ($method === 'DELETE') {
  $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
  if ($id<=0) json_out(["error"=>"Missing id"],400);
  $stmt = $pdo->prepare("DELETE FROM anc_general_info WHERE anc_general_info_id=? AND patient_id=?");
  $stmt->execute([$id,$clientId]);
  json_out(['ok'=>true]);
}

json_out(["error"=>"Method not allowed"],405);
