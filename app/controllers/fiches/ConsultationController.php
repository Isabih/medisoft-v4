<?php
// app/controllers/fiches/ConsultationController.php

require_once __DIR__ . '/../../models/fiches/ConsultationModel.php';

class ConsultationController
{

  public function loadConsultation($client_id, $date)
  {
    if (!$client_id || !$date) {
      return ["error" => "Missing client_id or date"];
    }

    $model = new ConsultationModel();
    $data = $model->getConsultations($client_id, $date);

    $total = 0;
    foreach ($data as $row) {
      $total += $row['unityp'];
    }

    return [
      "consultations" => $data,
      "total_cost" => $total
    ];
  }
}
