<?php
require_once __DIR__ . '/../models/NurseFormModel.php';

class NurseFormController
{
  private $model;

  public function __construct()
  {
    $this->model = new NurseFormModel();
  }

  public function getNurseFormData($client_id, $date)
  {
    if (!$client_id || !$date) {
      return [
        "status" => "error",
        "message" => "Missing parameters"
      ];
    }

    $orderInfo = $this->model->getOrderInfo($client_id, $date);

    if (!$orderInfo) {
      return [
        "status" => "error",
        "message" => "Order not found"
      ];
    }

    // Update printed
    $this->model->markAsPrinted($client_id, $date);

    $patientInfo = $this->model->getPatientInfo($client_id);

    return [
      "status" => "success",
      "order" => $orderInfo,
      "patient" => $patientInfo
    ];
  }
}
