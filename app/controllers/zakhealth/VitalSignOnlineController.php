<?php
// app/controllers/zakhealth/VitalSignOnlineController.php
require_once __DIR__ . '/../../models/zakhealth/VitalSignOnlineModel.php';
require_once __DIR__ . '/../../../link2.php';

class VitalSignOnlineController
{
  private VitalSignOnlineModel $model;
  private PDO $db;

  public function __construct()
  {
    $this->model = new VitalSignOnlineModel();
    $this->db    = (new OnlineDatabase())->connect();
  }

  public function fetchByPatient(array $params): array
  {
    if (empty($params['patient_id']) && empty($params['ms_patient_id'])) {
      http_response_code(400);
      return [
        "status" => "error",
        "message" => "patient_id or ms_patient_id is required"
      ];
    }

    /* =========================================================
           RESOLVE FOSAID (FROM DB IF NOT PROVIDED)
        ========================================================= */
    if (!empty($params['fosaid'])) {
      $fosaid = trim($params['fosaid']);
    } else {
      $stmt = $this->db->query("SELECT fosaid FROM address LIMIT 1");
      $row  = $stmt->fetch(PDO::FETCH_ASSOC);
      $fosaid = $row['fosaid'] ?? '0025';
    }

    /* =========================================================
           RESOLVE MS_PATIENT_ID (CRITICAL FIX)
        ========================================================= */
    if (!empty($params['ms_patient_id'])) {
      // Explicit MS patient id wins
      $msPatientId = trim($params['ms_patient_id']);
    } else {
      $rawPatientId = trim((string)$params['patient_id']);

      if (strpos($rawPatientId, '-') !== false) {
        // already MS format
        $msPatientId = $rawPatientId;
      } else {
        // build MS id
        $msPatientId = $fosaid . '-' . $rawPatientId;
      }
    }

    /* =========================================================
           FETCH DATA
        ========================================================= */
    $data = $this->model->getByMsPatientId($msPatientId);

    if (empty($data)) {
      http_response_code(404);
      return [
        "status" => "error",
        "MS_patient_id" => $msPatientId,
        "message" => "No vital signs found for this patient"
      ];
    }

    return [
      "status" => "success",
      "MS_patient_id" => $msPatientId,
      "count" => count($data),
      "data" => $data
    ];
  }
}
