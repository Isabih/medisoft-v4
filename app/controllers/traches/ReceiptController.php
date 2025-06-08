<?php
require_once '../models/ReceiptModel.php';

class ReceiptController
{
  private $model;

  public function __construct()
  {
    $this->model = new ReceiptModel();
  }

  public function getReceipt($client_id)
  {
    $details = $this->model->getReceiptDetails($client_id);
    $canPay = $this->model->hasFinishedStatus($client_id);
    return ['receipts' => $details, 'canPay' => $canPay];
  }
}
