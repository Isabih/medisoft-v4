<?php
require_once '../models/UploadEncounterModel.php';
require_once '../rhie/FhirApi.php';
require_once '../../link2.php'; // DB connection
require_once '../rhie/hie_credential.php';

class EncounterUploader
{
  private $model;
  private $api;
  private $logFile = '../logs/batch_encounter_log.txt';

  public function __construct($dbh, $hie_url, $hie_username, $hie_password)
  {
    $this->model = new EncounterModel($dbh);
    $this->api = new ApiHelper($hie_url, $hie_username, $hie_password);
  }

  public function runBatchUpload($data)
  {
    $grouped = [];

    foreach ($data['data'] as $item) {
      $grouped[$item['main_encount_id']][] = $item;
    }

    foreach ($grouped as $main_encount_id => $observations) {
      $allUploaded = true;

      foreach ($observations as $obs) {
        $obsPayload = $this->createObservationPayload($obs);
        $res = $this->api->post("Observation", $obsPayload);

        $this->log("Observation: {$obs['med_encount_id']} → " . json_encode($res));

        if ($res['success']) {
          $this->model->markObservationUploaded($obs['med_encount_id']);
        } else {
          $allUploaded = false;
        }
      }

      if ($allUploaded) {
        $encounterPayload = $this->createEncounterPayload($observations[0]);
        $res = $this->api->post("Encounter", $encounterPayload);

        $this->log("Encounter: $main_encount_id → " . json_encode($res));

        if ($res['success']) {
          $this->model->markMainEncounterUploaded($main_encount_id);
        }
      }
    }
  }

  private function createObservationPayload($obs)
  {
    return [
      "resourceType" => "Observation",
      "id" => $obs['med_encount_id'],
      "status" => "final",
      "code" => [
        "coding" => [[
          "system" => "http://loinc.org",
          "code" => $obs['code'],
          "display" => "Medication"
        ]]
      ],
      "subject" => [
        "reference" => "Patient/" . $obs['upid'],
        "identifier" => [
          "value" => $obs['upid']
        ]
      ],
      "encounter" => [
        "reference" => "Encounter/" . $obs['main_encount_id']
      ],
      "effectiveDateTime" => $obs['order_time'],
      "valueCodeableConcept" => [
        "coding" => [[
          "display" => $obs['full_desc']
        ]]
      ]
    ];
  }

  private function createEncounterPayload($obs)
  {
    return [
      "resourceType" => "Encounter",
      "id" => $obs['main_encount_id'],
      "status" => "finished",
      "type" => [[
        "coding" => [[
          "system" => "http://fhir.openmrs.org/code-system/encounter-type",
          "code" => "a4b7b206-da96-4c54-83bf-6fb31551a993",
          "display" => "Prescription Encounter"
        ]]
      ]],
      "period" => [
        "start" => date('Y-m-d\TH:i:s', strtotime($obs['main_date']))
      ],
      "subject" => [
        "reference" => "Patient/" . $obs['upid']
      ],
      "location" => [[
        "location" => [
          "display" => "Health Center"
        ]
      ]]
    ];
  }

  private function log($message)
  {
    file_put_contents($this->logFile, "[" . date('Y-m-d H:i:s') . "] $message\n", FILE_APPEND);
  }
}
