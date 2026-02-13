<?php
// app/controllers/forms/NurseFormController.php
require_once __DIR__ . '/../../models/forms/NurseFormModel.php';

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

    // Get patient info
    $patientInfo = $this->model->getPatientInfo($client_id);

    // Get address
    $address = $this->model->getAddress();

    // Get receiver name
    $receiverName = $this->model->getReceiverName($client_id, $date);

    return [
        "status" => "success",
        "order" => $orderInfo,
        "patient" => $patientInfo,
        "address" => $address,
        "receiverName" => $receiverName
    ];
  }
}
