<?php
class UploadEncounterController
{
  private $model;
  private $hie_url, $hie_username, $hie_password;

  public function __construct($model, $creds)
  {
    $this->model = $model;
    $this->hie_url = $creds['url'];
    $this->hie_username = $creds['username'];
    $this->hie_password = $creds['password'];
  }

  public function upload($client_id, $date, $type)
  {
    // Determine the correct data retrieval method
    switch ($type) {
      case "encountermedicine":
        $allData = $this->model->getEncounterData($client_id, $date);
        break;
      case "encountervital":
        $allData = $this->model->getVitalEncounterData($client_id, $date);
        break;
      case "consultation":
        // Combine multiple sources for consultation
        $diagData = $this->model->getDiagEncounterData($client_id, $date);
        $plaintData = $this->model->getPlaintEncounterData($client_id, $date);
        $allData = array_merge($diagData ?? [], $plaintData ?? []);
        break;
      case "encounterlabo":
        $allData = $this->model->getLaboEncounterData($client_id, $date);
        break;
      case "encounterNCDsDiagnostic":
        $allData = $this->model->getNCDsDiagEncounterData($client_id, $date);
        break;
      case "encounterNCDsPlaintes":
        $allData = $this->model->getNCDsPlainteEncounterData($client_id, $date);
        break;
      case "encounterNCDsvital":
        $allData = $this->model->getNCDsVitalEncounterData($client_id, $date);
        break;
      default:
        echo "❌ Unknown encounter type: $type\n";
        return;
    }

    if (empty($allData)) {
      echo "❌ No data found for type: $type\n";
      return;
    }

    $fosa = $this->model->getFosaDetails();
    $grouped = [];

    // Group observations by main_encount_id
    foreach ($allData as $row) {
      $mainId = $row['main_encount_id'];
      if (!isset($grouped[$mainId])) {
        $grouped[$mainId]['main'] = $row;
        $grouped[$mainId]['obs'] = [];
      }
      $grouped[$mainId]['obs'][] = $row;
    }

    foreach ($grouped as $main_id => $group) {
      $main = $group['main'];
      $observations = $group['obs'];

      foreach ($observations as $obs) {
        $obsPayload = $this->prepareObservationPayload($obs, $main_id);
        $resp = $this->sendObservationToRHIE('Observation', $obsPayload);

        if ($resp['success']) {
          $this->model->markObservationUploaded($obs['med_encount_id']);
          echo "✅ Observation uploaded: {$obs['full_description']}\n";
        } else {
          echo "❌ Observation upload failed: {$obs['med_encount_id']}\n";
          echo "➡ HTTP Status: {$resp['info_code']}\n";
          echo "➡ Response: {$resp['response']}\n";
        }
      }

      // Upload main encounter
      $encounterPayload = $this->prepareEncounterPayload($main, $fosa);
      $response = $this->sendToRHIE('Encounter', $encounterPayload);

      if ($response['success']) {
        $this->model->markEncounterUploaded($main_id);
        echo "✅ Encounter uploaded: $main_id\n";
      } else {
        echo "❌ Encounter upload failed: $main_id\n";
        echo "➡ HTTP Status: {$response['info_code']}\n";
        echo "➡ Response: {$response['response']}\n";
      }
    }
  }


  private function prepareEncounterPayload($data, $fosa)
  {
    return [
      "resourceType" => "Encounter",
      "id" => $data['main_encount_id'],
      "status" => "finished",
      "type" => [[
        "coding" => [[
          "system" => "http://fhir.openmrs.org/code-system/encounter-type",
          "code" => "a4b7b206-da96-4c54-83bf-6fb31551a993",
          "display" => $data['main_display']
        ]]
      ]],
      "period" => ["start" => $data['main_date'] . "T00:00:00"],
      "subject" => [
        "reference" => "Patient/" . $data['upid'],
        "identifier" => [
          "type" => ["coding" => [["display" => "UPI"]]],
          "value" => $data['upid']
        ]
      ],
      "location" => [[
        "location" => [
          "reference" => "Location/00ec961c-e95c-469e-b9f6-386bd59f8700",
          "identifier" => ["value" => "FOSAID: " . str_pad($fosa['fosaid'], 4, "0", STR_PAD_LEFT)],
          "display" => $fosa['hc']
        ]
      ]]
    ];
  }

  private function prepareObservationPayload($data, $encounter_id)
  {
    if ($data['display'] === "Lab Result" || $data['display'] === "Vital Sign") {
      $display = $data['full_description'];
      $descript = $data['result'];
    } else {
      $display = $data['display'];
      $descript = $data['full_description'];
    }
    return [
      "resourceType" => "Observation",
      "id" => $data['med_encount_id'],
      "text" => [
        "status" => "generated",
        "div" => "<div xmlns='http://www.w3.org/1999/xhtml'>" . $data['div_display'] . "</div>"
      ],
      "status" => "final",
      "code" => [
        "coding" => [[
          "system" => "http://loinc.org",
          "code" => $data['code'],
          "display" => $display
        ]]
      ],
      "subject" => [
        "reference" => "Patient/" . $data['upid'],
        "identifier" => [
          "type" => ["coding" => [["display" => "UPI"]]],
          "value" => $data['upid']
        ]
      ],
      "encounter" => ["reference" => "Encounter/$encounter_id"],
      "effectiveDateTime" => date('c', strtotime($data['order_time'])), // ISO 8601
      "valueCodeableConcept" => [
        "coding" => [[
          "code" => "3cce7a20-26fe-102b-80cb-0017a47871b2",
          "display" => $descript
        ]]
      ],
      "basedOn" => [["reference" => "ServiceRequest/$encounter_id"]]
    ];
  }

  private function sendToRHIE($resourceType, $payload)
  {
    $url = "{$this->hie_url}/shr/$resourceType";
    $ch = curl_init($url);
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_POST => true,
      CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
      CURLOPT_SSL_VERIFYHOST => false,
      CURLOPT_SSL_VERIFYPEER => false,
      CURLOPT_USERPWD => "{$this->hie_username}:{$this->hie_password}",
      CURLOPT_POSTFIELDS => json_encode($payload)
    ]);
    $response = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [
      'success' => $code == 201,
      'response' => $response,
      'status' => $code
    ];
  }

  function sendObservationToRHIE($resourceType, $data)
  {

    $url = "{$this->hie_url}/shr/$resourceType";
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
      'Content-Type: application/json',
      'Accept: application/json'
    ]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_USERPWD, "{$this->hie_username}:{$this->hie_password}");
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [
      'success' => $httpCode == 201,
      'response' => $response,
      'info_code' => $httpCode
    ];
  }
}
