<?php

class UploadEncounterController
{
  private $model;

  public function __construct($model)
  {
    $this->model = $model;
  }

  /**
   * Upload the main encounter (type: 'encountermedicine') as an Encounter FHIR resource.
   */
  public function uploadMainEncounter($data)
  {
    $payload = [
      "resourceType" => "Encounter",
      "id" => $data['encount_id'],
      "status" => "finished",
      "subject" => ["reference" => "Patient/{$data['upid']}"],
      "period" => [
        "start" => $data['date'],  // Optional: include start date
        "end" => $data['date']     // Optional: include end date
      ]
    ];

    return $this->uploadToApi($payload);
  }

  /**
   * Upload each medication as a MedicationStatement FHIR resource.
   */
  public function uploadMedicationEncounter($data, $mainEncounterID = null)
  {
    $payload = [
      "resourceType" => "MedicationStatement",
      "status" => "active",
      "medicationCodeableConcept" => ["text" => $data['item_description']],
      "subject" => ["reference" => "Patient/{$data['upid']}"],
      "effectiveDateTime" => $data['date']
    ];

    // Optionally, if you want to relate to the main encounter:
    if ($mainEncounterID) {
      $payload["context"] = ["reference" => "Encounter/{$mainEncounterID}"];
    }

    return $this->uploadToApi($payload);
  }

  /**
   * Send data to FHIR endpoint using HTTP Basic Auth.
   */
  private function uploadToApi($payload)
  {
    $url = "https://devhie.moh.gov.rw:5000"; // Replace with actual endpoint
    $username = "MRS_MEDISOFT";
    $password = "Medisoft@hie2025";

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
      'Content-Type: application/fhir+json',
      'Accept: application/fhir+json'
    ]);
    curl_setopt($ch, CURLOPT_USERPWD, "$username:$password");
    curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);

    // These two can be kept false for development or self-signed certs
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [
      "success" => $httpcode >= 200 && $httpcode < 300,
      "http_code" => $httpcode,
      "response" => $response
    ];
  }
}
