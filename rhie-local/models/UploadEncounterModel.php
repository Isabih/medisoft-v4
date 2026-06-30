<?php
// rhie/models/UploadEncounterModel.php
require_once __DIR__ . '/../../link_base_url.php';

class UploadEncounterModel
{
  private $conn;

  public function __construct($db)
  {
    $this->conn = $db;
  }

  public function getVisitEncounterData($client_id, $date)
  {

    $url = BASE_URL . "rhie-local/api/get_visit_encounter_api.php?date=$date&client_id=$client_id";
    $response = @file_get_contents($url);

    if ($response === false) {
      return [];
    }

    $json = json_decode($response, true);

    return ($json['status'] ?? '') === 'success' ? ($json['data'] ?? []) : [];
  }

  public function getVisitEncounterRefData($client_id, $date)
  {
    if ($this->reader) {
      return $this->readDirect($client_id, $date);
    }

    return $this->fetchApi(
      BASE_URL . "rhie-local/api/get_referral_encounter_api.php?date=$date&client_id=$client_id"
    );
  }

  public function getETransferEncounterData($client_id, $date)
  {
    $url = BASE_URL . "rhie-local/api/get_etransfer_encounter_api.php?date=$date&client_id=$client_id";
    $response = @file_get_contents($url);

    if ($response === false) {
      return [];
    }

    $json = json_decode($response, true);

    return ($json['status'] ?? '') === 'success' ? ($json['data'] ?? []) : [];
  }

  public function getReferralEncounterData($client_id, $date)
  {
    $url = BASE_URL . "rhie-local/api/get_referral_encounter_api.php?date=$date&client_id=$client_id";
    $response = @file_get_contents($url);

    if ($response === false) {
      return [];
    }

    $json = json_decode($response, true);

    return ($json['status'] ?? '') === 'success' ? ($json['data'] ?? []) : [];

  }

  public function getConsultationEncounterData($client_id, $date)
  {
    $url = BASE_URL . "rhie-local/api/get_referral_encounter_api.php?date=$date&client_id=$client_id";
    $response = @file_get_contents($url);

    if ($response === false) {
      return [];
    }

    $json = json_decode($response, true);

    return ($json['status'] ?? '') === 'success' ? ($json['data'] ?? []) : [];
    return $this->fetchApi(
      BASE_URL . "rhie-local/api/consultation/get_consultation_api.php?date=$date&client_id=$client_id"
    );
  }

  public function getComplaintEncounterData($client_id, $date)
  {
    $url = BASE_URL . "rhie-local/api/get_referral_encounter_api.php?date=$date&client_id=$client_id";
    $response = @file_get_contents($url);

    if ($response === false) {
      return [];
    }

    $json = json_decode($response, true);

    return ($json['status'] ?? '') === 'success' ? ($json['data'] ?? []) : [];

    return $this->fetchApi(
      BASE_URL . "rhie-local/api/get_complaint_encounter_api.php?date=$date&client_id=$client_id"
    );
  }

  public function getVitalEncounterData($client_id, $date)
  {
    $url = BASE_URL . "rhie-local/api/get_referral_encounter_api.php?date=$date&client_id=$client_id";
    $response = @file_get_contents($url);

    if ($response === false) {
      return [];
    }

    $json = json_decode($response, true);

    return ($json['status'] ?? '') === 'success' ? ($json['data'] ?? []) : [];
    return $this->fetchApi(
      BASE_URL . "rhie-local/api/get_vital_encounter_api.php?date=$date&client_id=$client_id"
    );
  }

  public function getLabRequestEncounterData($client_id, $date)
  {
    $url = BASE_URL . "rhie-local/api/get_referral_encounter_api.php?date=$date&client_id=$client_id";
    $response = @file_get_contents($url);

    if ($response === false) {
      return [];
    }

    $json = json_decode($response, true);

    return ($json['status'] ?? '') === 'success' ? ($json['data'] ?? []) : [];

    return $this->fetchApi(
      BASE_URL . "rhie-local/api/get_lab_request_encounter_api.php?date=$date&client_id=$client_id"
    );
  }

  public function getLaboEncounterData($client_id, $date)
  {
    $url = BASE_URL . "rhie-local/api/get_referral_encounter_api.php?date=$date&client_id=$client_id";
    $response = @file_get_contents($url);

    if ($response === false) {
      return [];
    }

    $json = json_decode($response, true);

    return ($json['status'] ?? '') === 'success' ? ($json['data'] ?? []) : [];
    return $this->fetchApi(
      BASE_URL . "rhie-local/api/get_labo_encounter_api.php?date=$date&client_id=$client_id"
    );
  }

  public function getDiagEncounterData($client_id, $date)
  {
    $url = BASE_URL . "rhie-local/api/get_referral_encounter_api.php?date=$date&client_id=$client_id";
    $response = @file_get_contents($url);

    if ($response === false) {
      return [];
    }

    $json = json_decode($response, true);

    return ($json['status'] ?? '') === 'success' ? ($json['data'] ?? []) : [];
    return $this->fetchApi(
      BASE_URL . "rhie-local/api/get_diag_encounter_api.php?date=$date&client_id=$client_id"
    );
  }

  public function getMedicationData($client_id, $date)
  {
    $url = BASE_URL . "rhie-local/api/get_referral_encounter_api.php?date=$date&client_id=$client_id";
    $response = @file_get_contents($url);

    if ($response === false) {
      return [];
    }

    $json = json_decode($response, true);

    return ($json['status'] ?? '') === 'success' ? ($json['data'] ?? []) : [];

    return $this->fetchApi(
      BASE_URL . "rhie-local/api/get_medication_encounter_api.php?date=$date&client_id=$client_id"
    );
  }

  public function getMedicationAdmitData($client_id, $date)
  {
    $url = BASE_URL . "rhie-local/api/get_referral_encounter_api.php?date=$date&client_id=$client_id";
    $response = @file_get_contents($url);

    if ($response === false) {
      return [];
    }

    $json = json_decode($response, true);

    return ($json['status'] ?? '') === 'success' ? ($json['data'] ?? []) : [];

    return $this->fetchApi(
      BASE_URL . "rhie-local/api/get_medication_admin_encounter_api.php?date=$date&client_id=$client_id"
    );
  }

  public function getFosaDetails()
  {
    return $this->conn->query("SELECT hc, fosaid FROM address WHERE address_id = 1")->fetch(PDO::FETCH_ASSOC);
  }

  public function markVisitUploaded($visit_id)
  {
    $sql = "UPDATE encounter_main SET rhie_status = 1, rhie_uploaded_at = NOW() WHERE encount_id = ?";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$visit_id]);
  }

  public function markObservationUploaded($encount_id)
  {
    $stmt = $this->conn->prepare(
      "UPDATE encounter_patients SET rhie_status = 1, rhie_uploaded_at = NOW() WHERE encount_id = ?"
    );
    $stmt->execute([$encount_id]);
  }

  public function markTransferUploaded($encount_id)
  {
    $stmt = $this->conn->prepare(
      "UPDATE encounter_patients SET rhie_status = 1, rhie_uploaded_at = NOW() WHERE encount_id = ? AND type = 'referral'"
    );
    $stmt->execute([$encount_id]);
  }

  public function markMedicationUploaded($order_id)
  {
    $stmt = $this->conn->prepare("UPDATE orders SET rhie_status = 1, rhie_uploaded_at = NOW() WHERE order_id = ?");
    $stmt->execute([$order_id]);
  }
}
