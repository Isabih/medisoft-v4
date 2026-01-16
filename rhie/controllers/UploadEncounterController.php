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

  public function uploadVisit($client_id, $date)
  {
    echo "▶ VISIT upload: client=$client_id date=$date\n";

    /* 1️⃣ VISIT */
    $visitRows = $this->model->getVisitEncounterData($client_id, $date);
    if (!$visitRows) {
      echo "❌ No VISIT found\n";
      return;
    }

    $visit = $visitRows[0];
    $fosa = $this->model->getFosaDetails();

    $visitPayload = $this->buildVisitEncounter($visit, $fosa);
    $visitResp = $this->send('Encounter', $visitPayload);

    if (!$visitResp['success']) {
      echo "❌ VISIT upload failed\n";
      echo $visitResp['response'] . "\n";
      return;
    }

    $visitFhirId = $this->extractId($visitResp['response']);
    $this->model->markVisitUploaded($visit['visit_id'], $visitFhirId);

    echo "✅ VISIT uploaded: $visitFhirId\n";

    /* 2️⃣ OBSERVATIONS */
    $this->uploadObservations($client_id, $date, $visitFhirId);

    /* 3️⃣ MEDICATION */
    $this->uploadMedications($client_id, $date, $visitFhirId);

    echo "✔ VISIT completed\n";
  }

  /* ================= BUILDERS ================= */

  private function buildVisitEncounter($d, $fosa)
  {
    return [
      "resourceType" => "Encounter",
      "status" => "finished",
      "class" => ["code" => "AMB"],
      "type" => [["coding" => [["display" => "VISIT_ENCOUNTER"]]]],
      "period" => ["start" => date('c', strtotime($d['date']))],
      "subject" => ["reference" => "Patient/" . $d['upid']],
      "location" => [[
        "location" => [
          "identifier" => ["value" => "FOSAID:" . $fosa['fosaid']],
          "display" => $fosa['hc']
        ]
      ]]
    ];
  }

  private function buildObservation($o, $visitId)
  {
    return [
      "resourceType" => "Observation",
      "status" => "final",
      "code" => ["text" => $o['display']],
      "subject" => ["reference" => "Patient/" . $o['upid']],
      "encounter" => ["reference" => "Encounter/" . $visitId],
      "effectiveDateTime" => date('c', strtotime($o['order_time'])),
      isset($o['value'])
        ? ["valueQuantity" => ["value" => $o['value']]]
        : ["valueString" => $o['full_description']]
    ];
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
      $this->model->getVitalEncounterData($client_id, $date),
      $this->model->getLaboEncounterData($client_id, $date),
      $this->model->getPlaintEncounterData($client_id, $date),
      $this->model->getDiagEncounterData($client_id, $date)
    );

    foreach ($obs as $o) {
      $resp = $this->send('Observation', $this->buildObservation($o, $visitId));
      if ($resp['success']) {
        $this->model->markObservationUploaded($o['med_encount_id']);
        echo "  ✓ Observation\n";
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
      CURLOPT_HTTPHEADER => [
        'Content-Type: application/fhir+json',
        'Accept: application/fhir+json'
      ],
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

  private function extractId($response)
  {
    return json_decode($response, true)['id'] ?? null;
  }
}
