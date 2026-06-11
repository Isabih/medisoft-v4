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

  public function getVisitEncounterData($client_id, $date, $facilityId)
  {
    // echo ">>> Fetching visit encounter data for client_id: $client_id, date: $date\n";
    // echo "BASE URL: " . BASE_URL_ONLINE . "\n";

    $url =  BASE_URL_ONLINE . "rhie/api/get_visit_encounter_api.php?date=$date&client_id=$client_id&facility_id=$facilityId";

    $response = file_get_contents($url);

    if ($response === false) {
      echo ">>> FAILED to fetch API\n";
      return [];
    }

    // $json = json_decode($response, true);

    // if ($json === null) {
    //   echo ">>> FAILED to decode JSON\n";
    //   return [];
    // }

    // return ($json['status'] === 'success') ? $json['data'] : [];

    $json = json_decode($response, true);

    echo "API URL: $url\n";
    echo "API RESPONSE:\n";
    print_r($json);

    return ($json['status'] === 'success') ? $json['data'] : [];
  }
  public function getVisitEncounterRefData($client_id, $date, $facilityId)
  {
    return $this->getTransferEncounterData($client_id, $date, $facilityId);
  }

  public function getTransferEncounterData($client_id, $date, $facilityId)
  {
    $url = BASE_URL_ONLINE
      . "rhie/api/get_referral_encounter_api.php?date=$date&client_id=$client_id&facility_id=$facilityId";

    $response = file_get_contents($url);

    if ($response === false) {
      echo ">>> FAILED to fetch transfer API\n";
      return [];
    }

    $json = json_decode($response, true);

    echo "API URL: $url\n";
    echo "API RESPONSE:\n";
    print_r($json);

    return ($json['status'] === 'success') ? ($json['data'] ?? []) : [];
  }
  
  /* ================= OBSERVATIONS ================= */

  public function getConsultationEncounterData($client_id, $date)
  {
    return $this->fetchApi(BASE_URL_ONLINE . "rhie/api/consultation/get_consultation_api.php?date=$date&client_id=$client_id");
  }

  public function getComplaintEncounterData($client_id, $date, $facilityId)
  {
    echo ">>> Fetching complaint encounter data for client_id: $client_id, date: $date, facilityId: $facilityId\n";
    return $this->fetchApi(BASE_URL_ONLINE . "rhie/api/get_complaint_encounter_api.php?date=$date&client_id=$client_id&facility_id=$facilityId");
  }

  public function getVitalEncounterData($client_id, $date, $facilityId)
  {
    return $this->fetchApi(BASE_URL_ONLINE . "rhie/api/get_vital_encounter_api.php?date=$date&client_id=$client_id&facility_id=$facilityId");
  }

  public function getLabRequestEncounterData($client_id, $date, $facilityId)
  {
    return $this->fetchApi(BASE_URL_ONLINE . "rhie/api/get_lab_request_encounter_api.php?date=$date&client_id=$client_id&facility_id=$facilityId");
  }

  public function getLaboEncounterData($client_id, $date, $facilityId)
  {
    return $this->fetchApi(BASE_URL_ONLINE . "rhie/api/get_labo_encounter_api.php?date=$date&client_id=$client_id&facility_id=$facilityId");
  }


  public function getDiagEncounterData($client_id, $date, $facilityId)
  {
    return $this->fetchApi(BASE_URL_ONLINE . "rhie/api/get_diag_encounter_api.php?date=$date&client_id=$client_id&facility_id=$facilityId");
  }

  /* ================= MEDICATION ================= */

  public function getMedicationData($client_id, $date, $facilityId)
  {
    return $this->fetchApi(BASE_URL_ONLINE . "rhie/api/get_medication_encounter_api.php?date=$date&client_id=$client_id&facility_id=$facilityId");
  }

  public function getMedicationAdmitData($client_id, $date, $facilityId)
  {
    return $this->fetchApi(BASE_URL_ONLINE . "rhie/api/get_medication_admin_encounter_api.php?date=$date&client_id=$client_id&facility_id=$facilityId");
  }

  // +================= REFERRAL ENCOUNTER =================
  public function getReferralEncounterData($client_id, $date, $facilityId)
  {
    return $this->fetchApi(BASE_URL_ONLINE . "rhie/api/get_referral_encounter_api.php?date=$date&client_id=$client_id&facility_id=$facilityId");
  }

  /* ================= COMMON ================= */

  private function fetchApi($url)
  {
    $response = file_get_contents($url);
    return json_decode($response, true)['data'] ?? [];
  }

  public function getFosaDetails()
  {
    return $this->conn->query("SELECT hc, fosaid FROM address WHERE address_id = 1")->fetch(PDO::FETCH_ASSOC);
  }

  /* ================= STATUS UPDATES ================= */

  public function markVisitUploaded($visit_id)
  {
    $sql = "UPDATE encounter_main SET rhie_status = 1, rhie_uploaded_at = NOW() WHERE encount_id = ?";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$visit_id]);
  }

  public function markObservationUploaded($encount_id)
  {
    $stmt = $this->conn->prepare("UPDATE encounter_patients SET rhie_status = 1, rhie_uploaded_at = NOW() WHERE encount_id = ?");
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
