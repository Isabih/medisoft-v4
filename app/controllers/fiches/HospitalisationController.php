<?php
// app/controllers/fiches/HospitalisationController.php

require_once __DIR__ . '/../../../models/report/HospitalisationModel.php';

class HospitalisationController
{

  public function loadHospitalisation($client_id, $date)
  {
    if (!$client_id || !$date) {
      return ["error" => "Missing client_id or date"];
    }

    $model = new HospitalisationModel();
    $orders = $model->getHospOrders($client_id, $date);
    $dates = $model->getDates($client_id, $date);

    $total = 0;
    $ins = 0;
    $not = 0;

    foreach ($orders as $o) {
      $cost = $o["unityp"] * $o["quantity"];
      $total += $cost;

      if ($o["insured"] == 1) $ins += $cost;
      else $not += $cost;
    }

    return [
      "dates" => $dates,
      "hospitalisation" => $orders,
      "total" => $total,
      "insured" => $ins,
      "not_insured" => $not
    ];
  }
}
