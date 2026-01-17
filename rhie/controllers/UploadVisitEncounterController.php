<?php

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

  public function upload($clientId, $date)
  {
    $visits = $this->model->getVisitEncounterData($clientId, $date);

    $results = [];

    
    foreach ($visits as $visit) {
      // $this->model->markVisitUploaded(); update encounter_main when uploading
      $payload = $this->buildFHIRPayload($visit);
      $results[] = $this->sendToHIE($payload);
      if (!$visit['visit_encount_id']) continue;
      $this->model->markVisitUploaded($visit['visit_id'], $visit['visit_encount_id']);
      
    }

    return $results;
  }

  private function buildFHIRPayload($visit)
  {
    return [
      "resourceType" => "Encounter",
      "id" => $visit['visit_encount_id'],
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
              "display" => $visit['visit_display']
            ]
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
        ]
      ],
      "period" => [
        "start" => date('c', strtotime($visit['order_time']))
      ]
    ];
  }

  private function sendToHIE($payload)
  {
    $ch = curl_init($this->hie_url . "/fhir/Encounter");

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
      "http_code" => $httpCode,
      "response" => json_decode($response, true)
    ];
  }
}
