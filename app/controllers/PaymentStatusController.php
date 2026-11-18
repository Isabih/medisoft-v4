<?php

require_once __DIR__ . '/../models/PaymentStatusModel.php';

class PaymentStatusController
{
  private $model;

  public function __construct($db)
  {
    $this->model = new PaymentStatusModel($db);
  }

  public function getStatusList($date)
  {
    $data = $this->model->getPaymentStatusByDate($date);
    header('Content-Type: application/json');
    echo json_encode($data);
  }
}
