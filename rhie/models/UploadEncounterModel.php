<?php

class UploadEncounterModel
{
  private $conn;

  public function __construct($db)
  {
    $this->conn = $db;
  }

  /* ================= VISIT ================= */

  public function getVisitEncounterData($client_id, $date)
  {
    $url = BASE_URL . "rhie/api/get_visit_encounter_api.php?date=$date&client_id=$client_id";
    return $this->fetchApi($url);
  }

  /* ================= OBSERVATIONS ================= */

  public function getVitalEncounterData($client_id, $date)
  {
    return $this->fetchApi(BASE_URL . "rhie/api/get_vital_encounter_api.php?date=$date&client_id=$client_id");
  }

  public function getLaboEncounterData($client_id, $date)
  {
    return $this->fetchApi(BASE_URL . "rhie/api/get_labo_encounter_api.php?date=$date&client_id=$client_id");
  }

  public function getPlaintEncounterData($client_id, $date)
  {
    return $this->fetchApi(BASE_URL . "rhie/api/get_plaint_encounter_api.php?date=$date&client_id=$client_id");
  }

  public function getDiagEncounterData($client_id, $date)
  {
    return $this->fetchApi(BASE_URL . "rhie/api/get_diag_encounter_api.php?date=$date&client_id=$client_id");
  }

  /* ================= MEDICATION ================= */

  public function getMedicationData($client_id, $date)
  {
    return $this->fetchApi(BASE_URL . "rhie/api/get_encounter_api.php?date=$date&client_id=$client_id");
  }

  /* ================= COMMON ================= */

  private function fetchApi($url)
  {
    $response = file_get_contents($url);
    return json_decode($response, true)['data'] ?? [];
  }

  public function getFosaDetails()
  {
    return $this->conn
      ->query("SELECT hc, fosaid FROM address WHERE address_id = 1")
      ->fetch(PDO::FETCH_ASSOC);
  }

  /* ================= STATUS UPDATES ================= */

  public function markVisitUploaded($visit_id, $fhir_id)
  {
    $sql = "UPDATE encounter_main
                SET rhie_status = 1, rhie_uploaded_at = NOW(), rhie_fhir_id = ?
                WHERE encount_id = ?";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$fhir_id, $visit_id]);
  }

  public function markObservationUploaded($encount_id)
  {
    $stmt = $this->conn->prepare(
      "UPDATE encounter_patients
             SET rhie_status = 1, rhie_uploaded_at = NOW()
             WHERE encount_id = ?"
    );
    $stmt->execute([$encount_id]);
  }

  public function markMedicationUploaded($order_id)
  {
    $stmt = $this->conn->prepare(
      "UPDATE orders
             SET rhie_status = 1, rhie_uploaded_at = NOW()
             WHERE order_id = ?"
    );
    $stmt->execute([$order_id]);
  }
}
