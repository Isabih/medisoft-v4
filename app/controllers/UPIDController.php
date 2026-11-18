<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
require_once __DIR__ . '/../../config/hie.php'; // Adjust as needed

class UPIDController
{
  private $model;

  private $hie_url;

  private $username;

  private $password;

  public function __construct($model)
  {
    global
      $hie_url,
      $hie_username,
      $hie_password;

    $this->model = $model;

    $this->hie_url = $hie_url;

    $this->username = $hie_username;

    $this->password = $hie_password;
  }

  public function generateUPID($documentType, $documentNumber, $patientId)
  {
    $fosaid = $this->model->getFosaid();
    $url = $documentType === "UPI"
      ? $this->hie_url . "/clientregistry/Patient?identifier=" . urlencode($documentNumber)
      : $this->hie_url . "/api/v1/citizens/getCitizen";

    $data = json_encode([
      "documentType" => $documentType,
      "documentNumber" => $documentNumber,
      "fosaid" => $fosaid
    ]);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
    curl_setopt($ch, CURLOPT_USERPWD, "$this->username:$this->password");

    if ($documentType !== "UPI") {
      curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
      curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Content-Length: ' . strlen($data)
      ]);
    }

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode != 200) {
      return ['success' => false, 'message' => "API error code: $httpCode"];
    }

    $result = json_decode($response, true);
    if ($documentType === "UPI") {
      if (!empty($result['entry'][0]['resource'])) {
        $upid = $result['entry'][0]['resource']['id'] ?? null;
        $this->model->saveUPID($upid, "NID", $documentNumber, $patientId);
        $this->model->markPatientAsGenerated($patientId);
        return ['success' => true, 'upid' => $upid];
      }
    } else {
      if ($result['status'] === 'ok') {
        $upid = $result['data']['upi'];
        if (!$this->model->upidExists($upid)) {
          $clientId = $this->model->getClientIdByPatientId($patientId);
          $this->model->saveUPID($upid, $documentType, $documentNumber, $patientId, $clientId);
          $this->model->markPatientAsGenerated($patientId);
          return ['success' => true, 'upid' => $upid];
        } else {
          return ['success' => false, 'message' => 'Duplicate UPID found, skipping.'];
        }
      }
    }

    return ['success' => false, 'message' => "UPID not found or invalid document."];
  }
}
