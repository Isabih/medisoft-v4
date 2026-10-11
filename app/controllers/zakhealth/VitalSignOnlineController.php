<?php
// app/controllers/zakhealth/VitalSignOnlineController.php
require_once __DIR__ . '/../../models/zakhealth/VitalSignOnlineModel.php';
require_once __DIR__ . '/../../../link2.php';

class VitalSignOnlineController
{
  private VitalSignOnlineModel $model;

  public function __construct()
  {
    $this->model = new VitalSignOnlineModel();
  }

  public function fetchByPatient(array $params): array
  {
    /* =========================================================
           VALIDATION (ms_patient_id REQUIRED)
        ========================================================= */
    if (empty($params['ms_patient_id'])) {
      http_response_code(400);
      return [
        "status" => "error",
        "message" => "ms_patient_id is required (e.g. 25-2416)"
      ];
    }

    $msPatientId = trim($params['ms_patient_id']);

    /* =========================================================
           VALIDATE FORMAT: fosaid-patient_id
        ========================================================= */
    if (!preg_match('/^([0-9]+)-([0-9]+)$/', $msPatientId, $matches)) {
      http_response_code(400);
      return [
        "status" => "error",
        "message" => "Invalid ms_patient_id format. Expected fosaid-patient_id"
      ];
    }

    /* =========================================================
           EXTRACT fosaid & patient_id (NEVER NULL)
        ========================================================= */
    $fosaid     = $matches[1];
    $patient_id = $matches[2];

    /* =========================================================
           FETCH DATA
        ========================================================= */
    $data = $this->model->getByMsPatientId($msPatientId);

    if (empty($data)) {
      http_response_code(404);
      return [
        "status" => "error",
        "MS_patient_id" => $msPatientId,
        "patient_id" => $patient_id,
        "fosaid" => $fosaid,
        "message" => "No vital signs found for this patient"
      ];
    }

    return [
      "status" => "success",
      "MS_patient_id" => $msPatientId,
      "patient_id" => $patient_id,
      "fosaid" => $fosaid,
      "count" => count($data),
      "data" => $data
    ];
  }
}
