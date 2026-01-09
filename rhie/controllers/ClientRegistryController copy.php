<?php
require_once __DIR__ . '/../../link_base_url.php';

class ClientRegistryController
{
  private $model;
  private $hie_url;
  private $hie_username;
  private $hie_password;

  public function __construct($model, $config)
  {
    $this->model = $model;
    $this->hie_url = $config['url'];
    $this->hie_username = $config['username'];
    $this->hie_password = $config['password'];
  }

  public function processClient($clientID)
  {
    $upids = $this->model->getUpidsByClient($clientID);
    if (empty($upids)) {
      echo json_encode(["message" => "No UPIDs found for client ID: $clientID"]);
      return;
    }

    $log = "";

    foreach ($upids as $upid) {
      $data = $this->getClientDataFromAPI($upid);

      if (!$data) {
        $log .= "No data for UPID: $upid\n";
        continue;
      }

      $provinceNames = [
        1 => 'Eastern Province',
        2 => 'Kigali Province',
        3 => 'Northern Province',
        4 => 'Southern Province',
        5 => 'Western Province'
      ];

      $province = $provinceNames[$data['state_id']] ?? '';
      $gender = ($data['gender'] == '1' || $data['gender'] == 'm') ? 'male' : 'female';
      $names = explode(' ', trim($data['full_names']));
      $given = $names[0];
      $family = count($names) > 1 ? implode(' ', array_slice($names, 1)) : '';

      // Map marital status
      $maritalStatusMap = [
        '0' => ['code' => 'S', 'display' => 'SINGLE'],
        '1' => ['code' => 'M', 'display' => 'MARRIED'],
        '2' => ['code' => 'W', 'display' => 'WIDOWED'],
        '3' => ['code' => 'D', 'display' => 'DIVORCED']
      ];
      $msData = $maritalStatusMap[$data['marital_status']] ?? ['code' => 'S', 'display' => 'SINGLE'];

      $clientData = [
        "resourceType" => "Patient",
        "id" => $data['UPID'],
        "identifier" => [
          [
            "system" => "NID",
            "value" => $data['nida']
          ],
          [
            "system" => "UPI",
            "value" => $data['UPID']
          ],
          [
            "system" => "NIN",
            "value" => ""
          ],
          [
            "system" => "NID_APPLICATION_NUMBER",
            "value" => ""
          ],
          [
            "system" => "PASSPORT",
            "value" => ""
          ]
        ],
        "active" => true,
        "name" => [
          [
            "family" => $family,
            "given" => ["$given"]
          ]
        ],
        "gender" => $gender,
        "birthDate" => $data['birthdate'],
        "extension" => [
          [
            "url" => "http://hl7.org/fhir/StructureDefinition/patient-nationality",
            "valueCodeableConcept" => [
              "coding" => [
                [
                  "system" => "NATIONALITY",
                  "code" => "Rwanda"
                ],
                [
                  "system" => "EDUCATIONAL_LEVEL",
                  "code" => "HIGH SCHOOL"
                ],
                [
                  "system" => "PROFESSION",
                  "code" => "Farmer"
                ],
                [
                  "system" => "RELIGION",
                  "code" => "N/A"
                ]
              ]
            ]
          ]
        ],
        "telecom" => [
          [
            "system" => "phone",
            "value" => $data['phone'],
            "use" => "mobile"
          ]
        ],
        "address" => [
          [
            "country" => "Rwanda",
            "state" => $province,
            "district" => $data['district'],
            "line" => $data['line'] . "|postal",
            "city" => $province,
            "text" => "",
            "postalCode" => "",
            "type" => "physical"
          ],
          [
            "country" => "Rwanda",
            "state" => $province,
            "district" => $data['district'],
            "line" => $data['line'] . "|RESIDENTIAL",
            "city" => $province,
            "text" => "",
            "postalCode" => "",
            "type" => "physical"
          ]
        ],
        "maritalStatus" => [
          "coding" => [
            [
              "system" => "http://terminology.hl7.org/CodeSystem/v3-MaritalStatus",
              "code" => $msData['code'],
              "display" => $msData['display']
            ]
          ]
        ],
        "deceasedBoolean" => false
      ];

      $result = $this->sendToHIE($clientData);

      if ($result['success']) {
        $this->model->updateUpidStatus($upid, 2);
        $log .= "UPID $upid successfully registered.\n";
      } else {
        $this->model->updateUpidStatus($upid, 3);
        $log .= "Failed to register UPID $upid: {$result['error']}\n";
      }
    }

    echo json_encode(["message" => "Client registry process completed.", "log" => $log]);
  }

  private function getClientDataFromAPI($upid)
  {
    $url = BASE_URL . "rhie/api/view_upid_data.php?upid=" . urlencode($upid);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_HTTPHEADER => ['Accept: application/json']
    ]);

    $response = curl_exec($ch);
    curl_close($ch);

    $decoded = json_decode($response, true);
    if (!$decoded || !$decoded['success'] || empty($decoded['data'])) {
      return null;
    }

    return $decoded['data'];
  }

  private function sendToHIE($data)
  {
    $ch = curl_init("http://197.243.24.138:5001/clientregistry/Patient");
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_POST => true,
      CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
      CURLOPT_USERPWD => "medisoft:medisoft@hie2024",
      CURLOPT_POSTFIELDS => json_encode($data)
    ]);

    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($status == 201) {
      return ['success' => true];
    }

    $decoded = json_decode($response, true);
    $error = $decoded['message'] ?? 'Unknown error';
    return ['success' => false, 'error' => $error];
  }
}
