<?php
class UploadEncounterModel
{
  private $conn;

  public function __construct($db)
  {
    $this->conn = $db;
  }

  public function getVisitEncounterData($client_id, $date)
  {
    $url = BASE_URL . "rhie/api/get_visit_encounter_api.php?date=$date&client_id=$client_id";
    $response = file_get_contents($url);
    return json_decode($response, true)['data'] ?? [];
  }

  public function getEncounterData($client_id, $date)
  {
    $url = BASE_URL . "rhie/api/get_encounter_api.php?date=$date&client_id=$client_id";
    $response = file_get_contents($url);
    return json_decode($response, true)['data'] ?? [];
  }

  public function getDiagEncounterData($client_id, $date)
  {
    $url = BASE_URL . "rhie/api/get_diag_encounter_api.php?date=$date&client_id=$client_id";
    $response = file_get_contents($url);
    return json_decode($response, true)['data'] ?? [];
  }

  public function getPlaintEncounterData($client_id, $date)
  {
    $url = BASE_URL . "rhie/api/get_plaint_encounter_api.php?date=$date&client_id=$client_id";
    $response = file_get_contents($url);
    return json_decode($response, true)['data'] ?? [];
  }

  public function getVitalEncounterData($client_id, $date)
  {
    $url = BASE_URL . "rhie/api/get_vital_encounter_api.php?date=$date&client_id=$client_id";
    $response = file_get_contents($url);
    return json_decode($response, true)['data'] ?? [];
  }

  public function getLaboEncounterData($client_id, $date)
  {
    $url = BASE_URL . "rhie/api/get_labo_encounter_api.php?date=$date&client_id=$client_id";
    $response = file_get_contents($url);
    return json_decode($response, true)['data'] ?? [];
  }

  public function getNCDsVitalEncounterData($client_id, $date)
  {
    $url = BASE_URL . "rhie/api/ncds/get_ncds_vital_encounter_api.php?date=$date&client_id=$client_id";
    $response = file_get_contents($url);
    return json_decode($response, true)['data'] ?? [];
  }

  public function getNCDsPlainteEncounterData($client_id, $date)
  {
    $url = BASE_URL . "rhie/api/ncds/get_ncds_plaint_encounter_api.php?date=$date&client_id=$client_id";
    $response = file_get_contents($url);
    return json_decode($response, true)['data'] ?? [];
  }

  public function getNCDsDiagEncounterData($client_id, $date)
  {
    $url = BASE_URL . "rhie/api/ncds/get_ncds_diag_encounter_api.php?date=$date&client_id=$client_id";
    $response = file_get_contents($url);
    return json_decode($response, true)['data'] ?? [];
  }

  public function getFosaDetails()
  {
    $stmt = $this->conn->query("SELECT hc, fosaid FROM address WHERE address_id = 1");
    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  public function markEncounterUploaded($encount_id)
  {
    $sql = "UPDATE encounter_main SET rhie_status = 1, rhie_uploaded_at = NOW() WHERE encount_id = ?";
    $stmt = $this->conn->prepare($sql);
    return $stmt->execute([$encount_id]);
  }

  public function markObservationUploaded($encount_id)
  {
    $sql = "UPDATE encounter_patients SET rhie_status = 1, rhie_uploaded_at = NOW() WHERE encount_id = ?";
    $stmt = $this->conn->prepare($sql);
    return $stmt->execute([$encount_id]);
  }
}
