<?php
// app/controllers/reports/PaymentSummaryController.php

require_once __DIR__ . '/../../models/reports/PaymentSummaryModel.php';

class PaymentSummaryController
{
  private PaymentSummaryModel $model;

  public function __construct(PDO $db)
  {
    $this->model = new PaymentSummaryModel($db);
  }

  public function handle($params)
  {
    if (empty($params['start']) || empty($params['end'])) {
      http_response_code(400);
      return ['status' => 'error', 'message' => 'Start and end dates required'];
    }

    return [
      'status' => 'success',
      'data' => $this->model->getSummary(
        $params['start'],
        $params['end'],
        $params['type'] ?? null
      )
    ];
  }
}
