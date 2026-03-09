<?php
// rhie/controllers/UploadEncounterController.php
class UploadEncounterController
{
  private $model;
  private $hie_url;
  private $hie_username;
  private $hie_password;

  public function __construct($model, $creds)
  {
    $this->model = $model;
    $this->hie_url = rtrim($creds['url'], '/');
    $this->hie_username = $creds['username'];
    $this->hie_password = $creds['password'];
  }

  /* ================= ENTRY POINT ================= */

  public function uploadEncounter($client_id, $date, $encount_id)
  {
    echo "▶ VISIT upload: client=$client_id date=$date encounter=$encount_id\n";

    /* 1️⃣ VISIT */
    $visitRows = $this->model->getVisitEncounterData($client_id, $date);
    if (!$encount_id) {
      echo "❌ No VISIT found\n";
      return;
    }

    $visit = $visitRows[0];
    $fosa = $this->model->getFosaDetails();

    // $visitPayload = $this->buildVisitEncounter($visit, $fosa);
    // $visitResp = $this->send('Encounter', $visitPayload);

    // if (!$visitResp['success']) {
    //   echo "❌ VISIT upload failed\n";
    //   echo $visitResp['response'] . "\n";
    //   return;
    // }

    // $visitFhirId = $this->extractId($visitResp['response']);
    // $this->model->markVisitUploaded($visit['visit_id'], $visitFhirId);

    // echo "✅ VISIT uploaded: $visitFhirId\n";

    /* 2️⃣ OBSERVATIONS */
    $this->uploadObservations($client_id, $date, $encount_id);

    /* 3️⃣ MEDICATION */
    // $this->uploadMedications($client_id, $date, $encount_id);

    echo "✔ VISIT completed\n";
  }

  /* ================= BUILDERS ================= */

  private function buildObservation(array $observation, string $visitId): array
  {
    $date = new DateTime($observation['order_time']);
    $date->setTimezone(new DateTimeZone('UTC'));

    echo "  - Observation date: " . $date->format('Y-m-d\TH:i:sP') . "\n";

    $payload = [
      "resourceType" => "Observation",
      "id" => $observation['med_encount_id'],
      "status" => "final",

      "code" => [
        "coding" => [[
          "system"  => "http://loinc.org",
          "code"    => "33747-0",
          "display" => $observation['full_description'] ?? ''
        ]]
      ],

      "category" => [[
        "coding" => [[
          "system"  => "http://terminology.hl7.org/CodeSystem/observation-category",
          "code"    => "survey",
          "display" => "survey"
        ]]
      ]],

      "subject" => [
        "reference" => "Patient/" . $observation['upid']
      ],

      "encounter" => [
        "reference" => "Encounter/" . $visitId
      ],

      "performer" => [[
        "reference" => "Practitioner/f830114a-bc0b-410e-b8c7-79e61c0df653",
        "display" => $observation['practitioner_name'] ?? 'System'
      ]],

      "effectiveDateTime" => $date->format('Y-m-d\TH:i:sP')
    ];

    if (
      strtolower($observation['display'] ?? '') === 'chief complaint' ||
      strtolower($observation['display'] ?? '') === 'chief complaints'
    ) {

      $payload['valueString'] =
        $observation['value_string'] ??
        $observation['full_description'] ??
        'No complaint details';
    } else {

      $payload['valueQuantity'] = [
        "value"  => $observation['result'] ?? null,
        "unit"   => $observation['full_description'] ?? '',
        "system" => "http://unitsofmeasure.org"
      ];
    }

    return $payload;
  }

  private function buildMedicationRequest($m, $visitId)
  {
    return [
      "resourceType" => "MedicationRequest",
      "status" => "active",
      "intent" => "order",
      "medicationCodeableConcept" => ["text" => $m['item']],
      "subject" => ["reference" => "Patient/" . $m['upid']],
      "encounter" => ["reference" => "Encounter/" . $visitId],
      "dosageInstruction" => [[
        "text" => $m['posologies'] . " for " . $m['duration'] . " days"
      ]]
    ];
  }

  private function buildMedicationAdministration($m, $visitId, $reqId)
  {
    return [
      "resourceType" => "MedicationAdministration",
      "status" => "completed",
      "medicationCodeableConcept" => ["text" => $m['item']],
      "subject" => ["reference" => "Patient/" . $m['upid']],
      "context" => ["reference" => "Encounter/" . $visitId],
      "request" => ["reference" => "MedicationRequest/" . $reqId],
      "effectiveDateTime" => date('c', strtotime($m['date']))
    ];
  }

  /* ================= UPLOADERS ================= */

  private function uploadObservations($client_id, $date, $visitId)
  {
    $obs = array_merge(
      $this->model->getComplaintEncounterData($client_id, $date),
      $this->model->getVitalEncounterData($client_id, $date),
      $this->model->getLaboEncounterData($client_id, $date),
      $this->model->getDiagEncounterData($client_id, $date)
    );
    echo "▶ Observations: " . count($obs) . "\n";
    foreach ($obs as $o) {
      $resp = $this->send('Observation', $this->buildObservation($o, $visitId));
      if ($resp['success']) {
        $this->model->markObservationUploaded($o['med_encount_id']);
        echo "  - Observations display: " . $o['display'] . "  Description: " . $o['full_description'] . "\n";
        echo "  ✓ Observation\n";
      } else {
        echo "  ❌ Observation upload failed\n";
        echo "  Response: " . $resp['response'] . "\n";
      }
    }
  }

  private function uploadMedications($client_id, $date, $visitId)
  {
    foreach ($this->model->getMedicationData($client_id, $date) as $m) {

      $req = $this->send('MedicationRequest', $this->buildMedicationRequest($m, $visitId));
      if (!$req['success']) continue;

      $reqId = $this->extractId($req['response']);

      $adm = $this->send(
        'MedicationAdministration',
        $this->buildMedicationAdministration($m, $visitId, $reqId)
      );

      if ($adm['success']) {
        $this->model->markMedicationUploaded($m['order_id']);
        echo "  ✓ Medication {$m['item']}\n";
      }
    }
  }

  /* ================= HTTP ================= */

  private function send($resource, $payload)
  {
    $ch = curl_init("{$this->hie_url}/shr/$resource");
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_POST => true,
      CURLOPT_HTTPHEADER => ['Content-Type: application/fhir+json','Accept: application/fhir+json'],
      CURLOPT_USERPWD => "{$this->hie_username}:{$this->hie_password}",
      CURLOPT_SSL_VERIFYPEER => false,
      CURLOPT_SSL_VERIFYHOST => false,
      CURLOPT_POSTFIELDS => json_encode($payload)
    ]);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return ['success' => in_array($code, [200, 201]), 'response' => $res];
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

  private function extractId($response)
  {
    return json_decode($response, true)['id'] ?? null;
  }
}
