<?php

class UploadEncounterController
{
  private $model;

  public function __construct($model)
  {
    $this->model = $model;
  }

  public function uploadMainEncounter($data)
  {
    $payload = [
      "resourceType" => "Encounter",
      "id" => $data['encount_id'],
      "status" => "finished",
      "subject" => ["reference" => "Patient/{$data['upid']}"]
    ];
    return $this->uploadToApi($payload);
  }

  public function uploadMedicationEncounter($data, $mainEncounterID)
  {
    $payload = [
      "resourceType" => "MedicationStatement",
      "status" => "active",
      "medicationCodeableConcept" => ["text" => $data['item_description']],
      "subject" => ["reference" => "Patient/{$data['upid']}"]
    ];
    return $this->uploadToApi($payload);
  }

  private function uploadToApi($payload)
  {
    $url = "https://hie.moh.gov.rw/fhir"; // Replace with real endpoint
    $token = "Bearer example_token"; // Replace with your token logic

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
      'Content-Type: application/fhir+json',
      'Authorization: ' . $token
    ]);

    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpcode >= 200 && $httpcode < 300) {
      return ["success" => true, "response" => $response];
    } else {
      return ["success" => false, "response" => $response];
    }
  }
}
