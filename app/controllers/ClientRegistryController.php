<?php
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
      echo "No UPIDs found for client ID: $clientID\n";
      return;
    }

    foreach ($upids as $upid) {
      $data = $this->model->getClientDataByUpid($upid);
      if (!$data) {
        echo "No data for UPID: $upid\n";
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
      $gender = ($data['gender'] == 'm') ? 'male' : 'female';
      $names = explode(' ', trim($data['full_names']));
      $given = $names[0];
      $family = count($names) > 1 ? implode(' ', array_slice($names, 1)) : '';

      $clientData = [
        "resourceType" => "Patient",
        "age" => (int)$data['age'],
        "name" => [["given" => $given, "family" => $family]],
        "gender" => $gender,
        "id" => $data['UPID'],
        "telecom" => ["system" => "phone", "use" => "mobile", "value" => $data['phone']],
        "address" => [
          ["country" => "Rwanda", "state" => $province, "district" => $data['district'], "line" => $data['line'] . "|postal", "type" => "physical"],
          ["country" => "Rwanda", "state" => $province, "district" => $data['district'], "line" => $data['line'] . "|RESIDENTIAL", "type" => "physical"]
        ],
        "identifier" => [
          ["system" => "NID", "value" => $data['nid']],
          ["system" => "UPI", "value" => $data['UPID']]
        ],
        "birthDate" => $data['birthdate']
      ];

      $result = $this->sendToHIE($clientData);

      if ($result['success']) {
        $this->model->updateUpidStatus($upid, 2);
        echo "UPID $upid successfully registered.\n";
      } else {
        $this->model->updateUpidStatus($upid, 3);
        echo "Failed to register UPID $upid: {$result['error']}\n";
      }
    }
  }

  private function sendToHIE($data)
  {
    $ch = curl_init("{$this->hie_url}/clientregistry/Patient");
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_POST => true,
      CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
      CURLOPT_USERPWD => "{$this->hie_username}:{$this->hie_password}",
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
