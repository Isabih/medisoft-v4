<?php
// app/controllers/zakhealth/VitalSignController.php

require_once __DIR__ . '/../../models/zakhealth/VitalSignModel.php';

class VitalSignController
{
  private $model;

  public function __construct()
  {
    $this->model = new VitalSignModel();
  }

  /** GET API */
  public function index()
  {
    echo json_encode([
      "status" => "success",
      "data"   => $this->model->getAll()
    ]);
  }

    public function vital_from_online()
  {
    echo json_encode([
      "status" => "success",
      "data"   => $this->model->getAll()
    ]);
  }

  /** POST API (ZakHealth) */
  public function store()
  {
    $input = json_decode(file_get_contents("php://input"), true);

    if (empty($input['patient_id'])) {
      http_response_code(400);
      echo json_encode(["status" => "error", "message" => "patient_id is required"]);
      return;
    }

    $this->model->insert($input);

    echo json_encode([
      "status"  => "success",
      "message" => "Vital sign saved"
    ]);
  }
}
