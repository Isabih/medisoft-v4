<?php
// rhie/controllers/UploadVisitEncounterController.php

require_once __DIR__ . '/../config/upid_filter.php';

class UploadVisitEncounterController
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

  public function upload($clientId, $date, $type, $facilityId)
  {
    if ($type === 'VISIT_ENCOUNTER') {
      $visits = $this->model->getVisitEncounterData($clientId, $date, $facilityId);
    } elseif ($type === 'VISIT_ENCOUNTER_REF') {
      $visits = $this->model->getVisitEncounterRefData($clientId, $date, $facilityId);
    } elseif ($type === 'CONSULTATION_ENCOUNTER') {
      $visits = $this->model->getConsultationEncounterData($clientId, $date);
    } else {
      throw new Exception("Unsupported encounter type: " . $type);
    }

    $results = [];


    foreach ($visits as $visit) {
      $visit['upid'] = rhieSanitizeUpid($visit['upid'] ?? null);

      if (rhieUpidIsExcluded($visit['upid'])) {
        continue;
      }
      if ($type === 'VISIT_ENCOUNTER_REF') {
        $payload = $this->buildRefFHIRPayload($visit);
      }else{
        $payload = $this->buildFHIRPayload($visit);
      }
      $results[] = $this->sendToHIE($payload);
      $this->model->markVisitUploaded($visit['resource_encount_id']);
      if (!$visit['resource_encount_id']) continue;
    }

    return $results;
  }

  private function buildFHIRPayload($visit)
  {
    return [
      "resourceType" => "Encounter",
      "id" => $visit['resource_encount_id'],
      "meta" => [
        "tag" => [
          [
            "system" => "http://fhir.openmrs.org/ext/encounter-tag",
            "code" => "encounter",
            "display" => "Encounter"
          ]
        ]
      ],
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
              "display" => $visit['type_display']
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
        "reference" => "Patient/" . $visit['upid'],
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
          "value" => $visit['upid']
        ],
        "display" => $visit['patient_name'] ?? ''
      ],
      "participant" => [
        [
          "individual" => [
            "reference" => "Practitioner/" . $visit['practitioner_id'],
            "type" => "Practitioner",
            "identifier" => [
              "value" => $visit['practitioner_id']
            ],
            "display" => $visit['practitioner_name'] ?? ''
          ]
        ]
      ],
      "period" => [
        "start" => date('c', strtotime($visit['order_time']))
      ],
      "location" => [
        [
          "location" => [
            "reference" => "Location/" . $visit['location_id'],
            "type" => "Location",
            "identifier" => [
              "value" => $visit['facility_name']
            ],
            "display" => $visit['facility_name']. " HC"
          ]
        ]
      ]
    ];
  }
//  create buildRefFHIRPayload similar to buildFHIRPayload but with different type and other necessary changes for referral encounter, also create buildConsultationFHIRPayload for consultation encounter
  private function buildRefFHIRPayload($visit)
  {    
    return [
      "resourceType" => "Encounter",
      "id" => $visit['resource_encount_id'],
      "meta" => [
        "tag" => [
          [
            "system" => "http://fhir.openmrs.org/ext/encounter-tag",
            "code" => "encounter",
            "display" => "Encounter"
          ]
        ]
      ],
      "status" => "planned",
      "class" => [
        "system" => "http://terminology.hl7.org/CodeSystem/v3-ActCode",
        "code" => "AMB",
        "display" => "Ambulatory"
      ],
      "type" => [
        [
          "coding" => [
            [
              "display" => $visit['type_display']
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
        "reference" => "Patient/" . $visit['upid'],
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
          "value" => $visit['upid']
        ],
        "display" => $visit['patient_name'] ?? ''
      ],
      "participant" => [
        [
          "individual" => [
            "reference" => "Practitioner/" . $visit['practitioner_id'],
            "type" => "Practitioner",
            "identifier" => [
              "value" => $visit['practitioner_id']
            ],
            "display" => $visit['practitioner_name'] ?? ''
          ]
        ]
      ],
      "period" => [
        // add 2 days for end
        "start" => date('c', strtotime($visit['order_time'])),
        "end" => date('c')
      ],
      "location" => [
        [
          "location" => [
            "reference" => "Location/" . $visit['location_id'],
            "type" => "Location",
            "identifier" => [
              "value" => $visit['facility_name']
            ],
            "display" => $visit['facility_name']. " HC"
          ]
        ]
      ],
      "hospitalization" => [
        "origin" => [
          "reference" => "Location/" . $visit['origin_location_id'],
          "type" => "Location",
          "identifier" => [
            "value" => $visit['origin_facility_name']
          ],
          "display" => $visit['origin_facility_name']. " HC"
        ],
        "destination" => [
          "reference" => "Location/" . $visit['destination_location_id'],
          "type" => "Location",
          "identifier" => [
            "value" => $visit['destination_facility_name']
          ],
          "display" => $visit['destination_facility_name']. " HC"
        ]
      ],
      "partOf" => [
        "reference" => "Encounter/" . $visit['reference_encount_id'],

      ]
    ];
  }

  private function sendToHIE($payload)
  {
    $ch = curl_init($this->hie_url . "/shr/Encounter");

    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_POST => true,
      CURLOPT_HTTPHEADER => [
        "Content-Type: application/fhir+json"
      ],
      CURLOPT_POSTFIELDS => json_encode($payload),
      CURLOPT_USERPWD => $this->hie_username . ":" . $this->hie_password
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    return [
      "encounter_id" => $payload['id'],
      "upid" => $payload['subject']['identifier']['value'],
      "http_code" => $httpCode,
      "response" => json_decode($response, true)
    ];
  }
}
