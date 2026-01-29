<?php
// app/controllers/zakhealth/VitalSignOnlineController.php

require_once __DIR__ . '/../../models/zakhealth/VitalSignOnlineModel.php';

class VitalSignOnlineController
{
  private $model;

  public function __construct()
  {
    $this->model = new VitalSignOnlineModel();
  }

  public function fetchByPatient($patientId)
  {
    if (empty($patientId) || !is_numeric($patientId)) {
      http_response_code(400);
      return [
        "status" => "error",
        "message" => "Invalid patient_id"
      ];
    }

    $data = $this->model->getByPatientId($patientId);

    // ✅ KEY FIX
    if (empty($data)) {
      http_response_code(404);
      return [
        "status" => "error",
        "patient_id" => (int)$patientId,
        "message" => "No vital signs found for this patient"
      ];
    }

    return [
      "status" => "success",
      "patient_id" => (int)$patientId,
      "count" => count($data),
      "data" => $data
    ];
  }
}
