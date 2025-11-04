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

    // Use the first encounter in the array
    $row = isset($data['data'][0]) ? $data['data'][0] : null;

    // if (!$row) {
    //   throw new Exception("No encounter data found");
    // }

    $main_encounter_id = $row[0]['main_encount_id'];
    $patient_reference = "Patient/" . $row[0]['upid'];
    $encounter_reference = "Encounter/" . $main_encounter_id;

    // Main Encounter resource
    $bundle['entry'][] = [
      "resource" => [
        "resourceType" => "Encounter",
        "id" => $main_encounter_id,
        "status" => "finished",
        "subject" => [
          "reference" => $patient_reference
        ],
        "period" => [
          "start" => $row[0]['main_date']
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

    // Observations
    foreach ($data as $obs) {
      $bundle['entry'][] = [
        "resourceType" => "Observation",
        "id" => $obs['med_encount_id'],
        "text" => [
          "status" => "generated",
          "div" => "<div xmlns='http://www.w3.org/1999/xhtml'>Medications Orders</div>"
        ],
        "status" => "final",
        "code" => [
          "coding" => [
            [
              "system" => "http://loinc.org",
              "code" => "3cce7a20-26fe-102b-80cb-0017a47871b2",
              "display" => "Medication"
            ]
          ]
        ],
        "subject" => [
          "reference" => "Patient/" . $obs['upid'],
          "identifier" => [
            "type" => [
              "coding" => [["display" => "UPI"]],
              "text" => "UPID"
            ],
            "value" => $obs['upid']
          ]
        ],
        "encounter" => [
          "reference" => "Encounter/"  . $obs['main_encount_id']
        ],
        "effectiveDateTime" => $obs['order_time'],
        "valueCodeableConcept" => [
          "coding" => [
            [
              "code" => "3cce7a20-26fe-102b-80cb-0017a47871b2",
              "display" => $obs['full_desc'] . " || " . $obs['posologie'] . " || " . $obs['duration'] . " days || " . $obs['quantity']
            ]
          ]
        ],
        "basedOn" => [["reference" => "ServiceRequest/" . $obs['med_encount_id']]]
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
