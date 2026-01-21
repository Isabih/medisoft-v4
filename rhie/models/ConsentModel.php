<?php
class ConsentModel
{
  private $fhirBaseUrl;

  public function __construct()
  {
    $this->fhirBaseUrl = "http://197.243.24.138:5001/shr";
  }

  public function buildConsent($patientId, $scope = 'treatment')
  {
    return [
      "resourceType" => "Consent",
      "status" => "active",
      "scope" => [
        "coding" => [[
          "system" => "http://terminology.hl7.org/CodeSystem/consentscope",
          "code" => "patient-privacy",
          "display"=>"Privacy Consent"
        ]],
        "text" => "Privacy Consent"
      ],
      "category" => [[
        "coding" => [[
          "system" => "http://terminology.hl7.org/CodeSystem/v3-ActCode",
          "code" => "INFA",
          "display"=>"information access"
        ]],
        "text" => "Information Access"

      ]],
      "patient" => [
        "reference" => "Patient/" . $patientId
      ],
      "dateTime" => gmdate("Y-m-d\TH:i:s\Z"),
      "organization" => [
        [
          "reference" => "Organization/Masaka-DH-1234"
        ]
      ],
      "policyRule" => [
        "coding" => [[
          "system" => "http://terminology.hl7.org/CodeSystem/consentpolicycodes",
          "code" => "opt-in",
          "display"=>"Opt-in consent"
        ]]
      ]
    ];
  }

  public function sendConsent(array $payload, $authHeader)
  {
    $url = $this->fhirBaseUrl . "/Consent";

    $headers = [
      "Content-Type: application/fhir+json",
      "Accept: application/fhir+json"
    ];

    // Forward Authorization header
    if (!empty($authHeader)) {
      $headers[] = $authHeader;
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_POST => true,
      CURLOPT_HTTPHEADER => $headers,
      CURLOPT_POSTFIELDS => json_encode($payload)
    ]);

    $response = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [
      "code" => $code,
      "response" => json_decode($response, true)
    ];
  }
}
