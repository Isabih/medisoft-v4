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
    if (!$encount_id) {
      echo "❌ No VISIT found\n";
      return;
    }

    /* 2️⃣ OBSERVATIONS */
    $this->uploadObservations($client_id, $date, $encount_id);

    /* 3️⃣ MEDICATION */
    // $this->uploadMedications($client_id, $date, $encount_id);

    echo "✔ VISIT completed\n";
  }

  /* ================= BUILDERS ================= */

  private function buildComplaintObservation(array $observation, string $visitId): array
  {
    $date = new DateTime($observation['order_time']);
    $date->setTimezone(new DateTimeZone('UTC'));

    echo "  - Building Observation date: " . $date->format('Y-m-d\TH:i:sP') . "\n";

    $payload = [
      "resourceType" => "Observation",
      "id" => $observation['observation_encount_id'],
      "status" => "final",

      "code" => [
        "coding" => [[
          "system"  => "http://loinc.org",
          "code"    => "33747-0",
          "display" => "Chief Complaints"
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
        "reference" => "Encounter/" . $observation['reference_encount_id']
      ],

      "performer" => [[
        "reference" => "Practitioner/f830114a-bc0b-410e-b8c7-79e61c0df653",
        "display" => $observation['practitioner_name'] ?? 'System'
      ]],

      "valueString" => $observation['full_description'] ?? 'No complaint details',
      "effectiveDateTime" => $date->format('Y-m-d\TH:i:sP')
    ];

    return $payload;
  }

  private function buildDiagnosticObservation(array $observation, string $visitId): array
  {
    $date = new DateTime($observation['order_time']);
    $date->setTimezone(new DateTimeZone('UTC'));

    echo "  - Building Diagnostic Observation date: " . $date->format('Y-m-d\TH:i:sP') . "\n";

    $payload = [
      "resourceType" => "Condition",
      "id" => $observation['observation_encount_id'],
      "clinicalStatus" => [
        "coding" => [[
          "system" => "http://terminology.hl7.org/CodeSystem/condition-clinical",
          "code" => "active"
        ]]
      ],
      "verificationStatus" => [
        "coding" => [[
          "system" => "http://terminology.hl7.org/CodeSystem/condition-ver-status",
          "code" => "confirmed"
        ]]
      ],
      "code" => [
        "coding" => [[
          "system" => "https://icd.who.int",
          "code" => '1F42',
          "display" => $observation['full_description'] ?? 'No description'
        ]]
      ],
      "subject" => [
        "reference" => "Patient/" . $observation['upid']
      ],
      "encounter" => [
        "reference" => "Encounter/" . $observation['reference_encount_id']
      ],
      "onsetDateTime" => $date->format('Y-m-d\TH:i:sP'),
      "asserter" => [
        "reference" => "Practitioner/f830114a-bc0b-410e-b8c7-79e61c0df653",
        "display" => $observation['practitioner_name'] ?? 'System'
      ]
    ];

    return $payload;
  }

  private function buildVitalObservation(array $observation, string $visitId): array
  {
    $date = new DateTime($observation['order_time']);
    $date->setTimezone(new DateTimeZone('UTC'));

    echo "  - Building Vital Observation date: " . $date->format('Y-m-d\TH:i:sP') . "\n";

    $payload = [
      "resourceType" => "Observation",
      "id" => $observation['observation_encount_id'],
      "status" => "final",

      "code" => [
        "coding" => [[
          "system"  => "http://loinc.org",
          "code"    => 'unknown',
          "display" => $observation['full_description'] ?? 'No description'
        ]]
      ],

      "category" => [[
        "coding" => [[
          "system"  => "http://terminology.hl7.org/CodeSystem/observation-category",
          "code"    => "vital-signs",
          "display" => "vital-signs"
        ]]
      ]],

      "subject" => [
        "reference" => "Patient/" . $observation['upid']
      ],

      "encounter" => [
        "reference" => "Encounter/" . $observation['reference_encount_id']
      ],

      "performer" => [[
        "reference" => "Practitioner/f830114a-bc0b-410e-b8c7-79e61c0df653",
        "display" => $observation['practitioner_name'] ?? 'System'
      ]],

      // Assuming result is numeric for vital signs
      "valueQuantity" => [
        "value"  => $observation['result'] ?? null,
        "unit"   => $observation['full_description'] ?? '',
        "system" => "http://unitsofmeasure.org"
      ],
      "effectiveDateTime" => $date->format('Y-m-d\TH:i:sP')
    ];

    return $payload;
  }

  private function buildLabRequestObservation(array $observation, string $visitId): array
  {
    $date = new DateTime($observation['order_time']);
    $date->setTimezone(new DateTimeZone('UTC'));

    echo "  - Building Lab Request Observation date: " . $date->format('Y-m-d\TH:i:sP') . "\n";

    $payload = [
      "resourceType" => "ServiceRequest",
      "id" => $observation['observation_encount_id'],
      "status" => "active",
      "intent" => "order",
      "category" => [
        "coding" => [
          "system" => "http://snomed.info/sct",
          "code" => "108252007",
          "display" => $observation['main_display'] ?? "Laboratory procedure"
        ]
      ],
      "code" => [
        "coding" => [[
          "system"  => "http://loinc.org",
          "code"    => 'unknown',
          "display" => $observation['full_description'] ?? 'No description'
        ]]
      ],
      "subject" => [
        "reference" => "Patient/" . $observation['upid']
      ],
      "encounter" => [
        "reference" => "Encounter/" . $observation['reference_encount_id']
      ],
      "occurrenceDateTime" => $date->format('Y-m-d\TH:i:sP'),
      "requester" => [
        "reference" => "Practitioner/f830114a-bc0b-410e-b8c7-79e61c0df653",
        "display" => $observation['practitioner_name'] ?? 'System'
      ],
      "performer" => [[
        "reference" => "Practitioner/f830114a-bc0b-410e-b8c7-79e61c0df653",
        "display" => $observation['practitioner_name'] ?? 'System'
      ]],
      "locationReference" => [
        "reference" => "Location/1",
        "display" => $observation['practitioner_name'] ?? 'System'
      ]
    ];

    return $payload;
  }

  private function buildLabObservation(array $observation, string $visitId): array
  {
    $date = new DateTime($observation['order_time']);
    $date->setTimezone(new DateTimeZone('UTC'));

    echo "  - Building Lab Observation date: " . $date->format('Y-m-d\TH:i:sP') . "\n";

    $payload = [
      "resourceType" => "Observation",
      "id" => $observation['observation_encount_id'],
      "status" => "final",

      "code" => [
        "coding" => [[
          "system"  => "http://loinc.org",
          "code"    => '33747-0',
          "display" => $observation['full_description'] ?? 'No description'
        ]]
      ],

      "category" => [[
        "coding" => [[
          "system"  => "http://terminology.hl7.org/CodeSystem/observation-category",
          "code"    => "laboratory",
          "display" => $observation['display'] ?? 'Laboratory'
        ]]
      ]],

      "subject" => [
        "reference" => "Patient/" . $observation['upid']
      ],

      "encounter" => [
        "reference" => "Encounter/" . $observation['reference_encount_id']
      ],

      "performer" => [[
        "reference" => "Practitioner/f830114a-bc0b-410e-b8c7-79e61c0df653",
        "display" => $observation['practitioner_name'] ?? 'System'
      ]],

      // Assuming result is numeric for lab results
      "valueQuantity" => [
        "value"  =>  null,
        "unit"   => $observation['result'] ?? '', // Unit can be added if available in the data
        "system" => "http://unitsofmeasure.org"
      ],
      "effectiveDateTime" => $date->format('Y-m-d\TH:i:sP')
    ];

    return $payload;
  }

  private function buildObservation(array $observation, string $visitId): array
  {
    $date = new DateTime($observation['order_time']);
    $date->setTimezone(new DateTimeZone('UTC'));

    echo "  - Observation date: " . $date->format('Y-m-d\TH:i:sP') . "\n";

    $payload = [
      "resourceType" => "Observation",
      "id" => $observation['main_encount_id'],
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
        "reference" => "Encounter/" . $observation['med_encount_id']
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

  private function buildReferralEncounter(array $referral, string $visitId)
  {
    $date = new DateTime($referral['order_time']);
    $date->setTimezone(new DateTimeZone('UTC'));
    echo "  - Referral Encounter date: " . $date->format('Y-m-d\TH:i:sP') . "\n";
    return [
      "resourceType" => "Encounter",
      "id" => $referral['encounter_id'],
      "status" => "finished",
      "class" => [
        "system" => "http://terminology.hl7.org/CodeSystem/v3-ActCode",
        "code" => "AMB",
        "display" => "Ambulatory"
      ],
      "type" => [
        [
          "coding" => [
            [
              "display" => "REFERRAL_ENCOUNTER"
            ]
          ]
        ]
      ],
      "serviceType" => [
        "coding" => [
          [
            "system" => "http://terminology.hl7.org/CodeSystem/service-type",
            "display" => "Outpatients"
          ]
        ]
      ],
      "subject" => [
        "reference" => "Patient/" . $referral['upid'],
        "type" => "Patient",
        "identifier" => [
          "type" => [
            "coding" => [
              [
                "code" => "UPID",
                "display" => "UPID"
              ]
            ]
          ],
          "value" => $referral['upid']
        ],
        "display" => $referral['patient_name']
      ],
      "participant" => [
        [
          "individual" => [
            "reference" => "Practitioner/f830114a-bc0b-410e-b8c7-79e61c0df653",
            "type" => "Practitioner",
            "identifier" => [
              "value" => "HLC-PRAC-2025-00005"
            ],
            "display" => $referral['practitioner_name']
          ]
        ]
      ],
      "period" => [
        "start" => $date->format('Y-m-d\TH:i:sP')
      ],
      "hospitalization" => [
        "origin" => [
          "reference" => "Location/1163f2b9-08b0-4333-8e60-6a6fadc91f4f",
          "identifier" => [
            "value" => "0001"
          ],
          "display" => $referral['facility_name'].' Health Center'
        ],
        "destination" => [
          "reference" => "Location/1163f2b9-08b0-4333-8e60-6a6fadc91f4f",
          "identifier" => [
            "value" => "0002"
          ],
          "display" => $referral['hospital_name'].' Hospital'
        ]
      ],
      "location" => [
        [
          "location" => [
            "reference" => "Location/1163f2b9-08b0-4333-8e60-6a6fadc91f4f",
            "type" => "Location",
            "identifier" => [
              "value" => $referral['hospital_name'].' Level Two Teaching Hospital'
            ],
            "display" => $referral['hospital_name'].' Level Two Teaching Hospital'
          ]
        ]
      ],
      "partOf" => [
        "reference" => "Encounter/" . $visitId
      ]
    ];
  }

  /* ================= UPLOADERS ================= */

  private function uploadObservations($client_id, $date, $visitId)
  {
    $obs = array_merge(
      $this->model->getComplaintEncounterData($client_id, $date),
      $this->model->getVitalEncounterData($client_id, $date),
      $this->model->getLaboEncounterData($client_id, $date),
      $this->model->getDiagEncounterData($client_id, $date),
      $this->model->getLabRequestEncounterData($client_id, $date),
      $this->model->getMedicationData($client_id, $date),
      $this->model->getReferralEncounterData($client_id, $date)
    );
    echo "▶ Observations: " . count($obs) . " Date:" . $date . " CID:" . $client_id . "\n";
    foreach ($obs as $o) {
      if ($o['display'] === 'Chief Complaint') {
        echo "  - Observations display: " . $o['display'] . "  Description chef: " . $o['full_description'] . "\n";
        $resp = $this->send('Observation', 'observ', $this->buildComplaintObservation($o, $visitId));
      } else if ($o['display'] === 'Diagnostic') {
        echo "  - Observations display: " . $o['display'] . "  Description diag: " . $o['full_description'] . "\n";
        $resp = $this->send('Condition', 'observ', $this->buildDiagnosticObservation($o, $visitId));
      } else if ($o['display'] === 'Vital Sign') {
        echo "  - Observations display: " . $o['display'] . "  Description vital: " . $o['full_description'] . "\n";
        $resp = $this->send('Observation', 'observ', $this->buildVitalObservation($o, $visitId));
      } else if ($o['display'] === 'Lab Request') {
        echo "  - Observations display: " . $o['display'] . "  Description labo: " . $o['full_description'] . "\n";
        $resp = $this->send('ServiceRequest', 'observ', $this->buildLabRequestObservation($o, $visitId));
      } else if ($o['display'] === 'Laboratory') {
        echo "  - Observations display: " . $o['display'] . "  Description labo: " . $o['full_description'] . "\n";
        $resp = $this->send('Observation', 'observ', $this->buildLabObservation($o, $visitId));
      }else if ($o['display'] === 'Referral') {
        echo "  - Observations display: " . $o['display'] . "  Description referral: " . $o['full_description'] . "\n";
        $resp = $this->send('Encounter', 'observ', $this->buildReferralEncounter($o, $visitId));
      } else {
        // echo "  - Observations display: " . $o['display'] . "  Description else: " . $o['full_description'] . "\n";
        // $resp = $this->send('Observation','vital-signs', $this->buildObservation($o, $visitId));
        $resp = ['success' => false, 'response' => 'Skipped non-chief non-diagnostic observation'];
      }
      if ($resp['success']) {
        $this->model->markObservationUploaded($o['observation_encount_id']);
        echo "  ✓ Observation" . " Resource ID: " . $o['observation_encount_id'] . "\n";
      } else {
        echo "  ❌ Observation upload failed\n";
        echo "  Response: " . $resp['response'] . "\n";
      }
    }
  }

  private function uploadMedications($client_id, $date, $visitId)
  {
    foreach ($this->model->getMedicationData($client_id, $date) as $m) {

      $req = $this->send('MedicationRequest', '', $this->buildMedicationRequest($m, $visitId));
      if (!$req['success']) continue;

      $reqId = $this->extractId($req['response']);

      $adm = $this->send(
        'MedicationAdministration',
        '',
        $this->buildMedicationAdministration($m, $visitId, $reqId)
      );

      if ($adm['success']) {
        $this->model->markMedicationUploaded($m['order_id']);
        echo "  ✓ Medication {$m['item']}\n";
      }
    }
  }

  /* ================= HTTP ================= */

  private function send($resource, $type, $payload)
  {
    if ($type === 'observ') {
      // echo ">>> Payload for $resource ($type):\n" . json_encode($payload, JSON_PRETTY_PRINT) . "\n";
      $ch = curl_init("{$this->hie_url}/shr/$resource");
    } else {
      // echo ">>> Payload for $resource ($type):\n" . json_encode($payload, JSON_PRETTY_PRINT) . "\n";
      $ch = curl_init("{$this->hie_url}/shr/$resource/" . $type ?? '');
    }
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_POST => true,
      CURLOPT_HTTPHEADER => ['Content-Type: application/fhir+json', 'Accept: application/fhir+json'],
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
