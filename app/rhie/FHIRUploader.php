<?php

class FHIRUploader
{
  private $hie_url, $username, $password;

  public function __construct($hie_url, $username, $password)
  {
    $this->hie_url = $hie_url;
    $this->username = $username;
    $this->password = $password;
  }

  public function createFHIRBundle($data, $hc, $fosaid)
  {
    $bundle = [
      "resourceType" => "Bundle",
      "type" => "transaction",
      "entry" => []
    ];
  
    $first = isset($data['data'][0]) ? $data['data'][0] : null;
  
    // if (!$first) {
    //   throw new Exception("No encounter data found");
    // }
  
    $main_encounter_id = $first['main_encount_id'];
    $patient_reference = "Patient/" . $first['upid'];
  
    // Main Encounter
    $bundle['entry'][] = [
      "resource" => [
        "resourceType" => "Encounter",
        "id" => $main_encounter_id,
        "status" => "finished",
        "subject" => [
          "reference" => $patient_reference
        ],
        "period" => [
          "start" => $first['main_date']
        ]
      ],
      "request" => [
        "method" => "PUT",
        "url" => "Encounter/" . $main_encounter_id
      ],
      "location" => [
        [
          "location" => [
            "reference" => "Location/00ec961c-e95c-469e-b9f6-386bd59f8700",
            "type" => "Location",
            "identifier" => ["value" => "FOSAID: $fosaid TYPE: Health Center"],
            "display" => $hc
          ]
        ]
      ]
    ];
  
    // Add MedicationRequest entries
    foreach ($data['data'] as $row) {
      $bundle['entry'][] = [
        "resource" => [
          "resourceType" => "MedicationRequest",
          "id" => $row['med_encount_id'],
          "status" => "completed",
          "intent" => "order",
          "subject" => [
            "reference" => $patient_reference
          ],
          "encounter" => [
            "reference" => "Encounter/" . $main_encounter_id
          ],
          "authoredOn" => $row['order_time'],
          "medicationCodeableConcept" => [
            "text" => $row['full_desc'],
            "coding" => [
              [
                "system" => "http://www.whocc.no/atc",
                "code" => $row['code'],
                "display" => $row['full_desc']
              ]
            ]
          ],
          "dosageInstruction" => [
            "text" => $row['posologie'] ?? "Not specified"
          ],
          "dispenseRequest" => [
            "quantity" => [
              "value" => $row['quantity']
            ],
            "expectedSupplyDuration" => [
              "value" => $row['duration'] ?? 0,
              "unit" => "days"
            ]
          ]
        ],
        "request" => [
          "method" => "PUT",
          "url" => "MedicationRequest/" . $row['med_encount_id']
        ]
      ];
    }
  
    return $bundle;
  }
  

  public function sendBundle($bundle)
  {
    // Optional real upload
    $ch = curl_init($this->hie_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERPWD, $this->username . ":" . $this->password);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($bundle));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/fhir+json']);

    $response = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) return ['success' => false, 'error' => $error];
    return json_decode($response, true);
  }
}
