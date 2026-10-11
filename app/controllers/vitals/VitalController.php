<?php

class VitalController
{
  private $model;

  public function __construct()
  {
    $this->model = new VitalModel();
  }

  public function handleRequest()
  {
    header("Content-Type: application/json");

    $date = $_GET['date'] ?? null;
    $patient_id = $_GET['patient_id'] ?? null;
    $service = $_GET['service'] ?? null;

    if (!$date) {
      http_response_code(400);
      echo json_encode(["status" => "error", "message" => "Date is required"]);
      return;
    }

    // ✅ DETAIL MODE
    if ($patient_id) {
      $data = $this->model->getPatientVitalsDetails($date, $patient_id, $service);

      echo json_encode([
        "status" => "success",
        "data" => $data ? [$data] : []
      ]);
    }
    // ✅ LIST MODE
    else {
      $data = $this->model->getPatientsVitalsSummary($date, $service);

      echo json_encode([
        "status" => "success",
        "count_patients" => count($data),
        "data" => $data
      ]);
    }
  }
}
