<?php
require_once __DIR__ . '/../models/ConsentModel.php';

class ConsentController
{
  private $model;

  public function __construct()
  {
    $this->model = new ConsentModel();
  }

  public function create($patientId, $scope, $authHeader)
  {
    if (!$patientId) {
      return ["status" => "error", "message" => "Patient ID required"];
    }

    $payload = $this->model->buildConsent($patientId, $scope);
    $result = $this->model->sendConsent($payload, $authHeader);

    if ($result['code'] === 201) {
      return [
        "status" => "success",
        "consent_id" => $result['response']['id'] ?? null
      ];
    }

    return [
      "status" => "error",
      "http_code" => $result['code'],
      "response" => $result['response']
    ];
  }
}
