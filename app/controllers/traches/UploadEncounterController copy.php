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

  public function upload($client_id, $date)
  {
    $data = $this->model->getEncounterData($client_id, $date);
    if (empty($data)) {
      echo "❌ No data found.\n";
      return;
    }

    $fosa = $this->model->getFosaDetails();
    $grouped = [];

    foreach ($data as $row) {
      $grouped[$row['main_encount_id']]['main'] = $row;
      $grouped[$row['main_encount_id']]['meds'][] = $row;
    }

    foreach ($grouped as $main_id => $group) {
      $main = $group['main'];
      $meds = $group['meds'];

      // Upload Encounter
      $encounterPayload = $this->prepareEncounterPayload($main, $fosa);
      $response = $this->sendToRHIE('Encounter', $encounterPayload);

      if ($response['success']) {
        $this->model->updateRhieStatus($main['client_id'], $main_id, 'encountermed');
        echo "✅ Encounter uploaded: $main_id\n";
      }

      // Upload each medication
      foreach ($meds as $med) {
        $obsPayload = $this->prepareObservationPayload($med, $main_id);
        $resp = $this->sendToRHIE('Observation', $obsPayload);
        if ($resp['success']) {
          $this->model->updateRhieStatus($main['client_id'], $med['med_encount_id'], 'medicine');
          echo "✅ Medication uploaded: {$med['full_desc']}\n";
        }
      }
    }
  }

  private function prepareEncounterPayload($data, $fosa)
  {
    return [
      "resourceType" => "Encounter",
      "id" => $data['main_encount_id'],
      "text" => [
        "status" => "generated",
        "div" => "<div xmlns='http://www.w3.org/1999/xhtml'>Medical Encounter</div>"
      ],
      "status" => "finished",
      "type" => [[
        "coding" => [[
          "system" => "http://fhir.openmrs.org/code-system/encounter-type",
          "code" => "a4b7b206-da96-4c54-83bf-6fb31551a993",
          "display" => "Prescription Encounter"
        ]]
      ]],
      "period" => ["start" => $data['main_date'] . "T00:00:00"],
      "subject" => [
        "reference" => $data['upid'],
        "identifier" => [
          "type" => ["coding" => [["display" => "UPI"]]],
          "value" => $data['upid']
        ],
        "display" => $data['upid']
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
    return [
      "resourceType" => "Observation",
      "id" => $data['med_encount_id'],
      "text" => [
        "status" => "generated",
        "div" => "<div xmlns='http://www.w3.org/1999/xhtml'>Medication</div>"
      ],
      "status" => "final",
      "code" => [
        "coding" => [[
          "system" => "http://loinc.org",
          "code" => $data['code'],
          "display" => "Medication"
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
      "effectiveDateTime" => $data['order_time'],
      "valueCodeableConcept" => [
        "coding" => [[
          "code" => "med-entry",
          "display" => "{$data['full_desc']} || Qty: {$data['quantity']}"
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
}
