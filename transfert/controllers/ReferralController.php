<?php

require_once '../models/ReferralModel.php';

class ReferralController
{
  private $model;

  public function __construct()
  {
    $this->model = new ReferralModel();
  }

  public function saveReferral()
  {

$input = json_decode(file_get_contents("php://input"), true);

$data = [

    'referral_type'               => trim($input['referral_type'] ?? ''),
    'referral_date'               => trim($input['referral_date'] ?? ''),
    'referral_reason'             => trim($input['referral_reason'] ?? ''),
    'referral_status'             => trim($input['referral_status'] ?? ''),
    'ambulance_call_time'         => trim($input['ambulance_call_time'] ?? '') ?: null,
    'departure_time'              => trim($input['departure_time'] ?? '') ?: null,
    'receiving_clinician_contact' => trim($input['receiving_clinician_contact'] ?? ''),
    'receiving_clinician_name'    => trim($input['receiving_clinician_name'] ?? ''),
    'receiving_clinician_title'   => trim($input['receiving_clinician_title'] ?? '') ?: null,
    'insurance_type'              => trim($input['insurance_type'] ?? ''),
    'caregiver_id'                => trim($input['caregiver_id'] ?? '') ?: null,
    'caregiver_contact'           => trim($input['caregiver_contact'] ?? ''),
    'service_type'                => trim($input['service_type'] ?? '')

];
    
    $errors = [];

    if ($data['referral_type'] == '') {
      $errors[] = "Referral type is required";
    }

    if ($data['referral_date'] == '') {
      $errors[] = "Referral date is required";
    }

    if ($data['referral_reason'] == '') {
      $errors[] = "Referral reason is required";
    }

    if ($data['referral_status'] == '') {
      $errors[] = "Referral status is required";
    }

    if ($data['insurance_type'] == '') {
      $errors[] = "Insurance type is required";
    }

    if ($data['service_type'] == '') {
      $errors[] = "Service type is required";
    }

    if (!empty($errors)) {

      echo json_encode([
        "status" => "error",
        "errors" => $errors
      ]);

      return;
    }

    $insert = $this->model->insertReferral($data);

    if ($insert) {

      echo json_encode([
        "status" => "success",
        "message" => "Referral saved successfully"
      ]);
    } else {

      echo json_encode([
        "status" => "error",
        "message" => "Failed to save referral"
      ]);
    }
  }
}
