<?php
// app/controllers/fiches/LaboratoryController.php

require_once __DIR__ . '/../../../models/report/LaboratoryModel.php';

class LaboratoryController
{

  public function loadLab($client_id, $date)
  {
    if (!$client_id || !$date) {
      return ["error" => "Missing client_id or date"];
    }

    $model = new LaboratoryModel();
    $orders = $model->getLabOrders($client_id, $date);

    $lab_insured = 0;
    $lab_not = 0;
    $items = [];

    foreach ($orders as $o) {
      $results = $model->getLabResults($client_id, $date, $o["item"]);

      $has_result = !empty($results);
      $cost = $has_result ? $o["unityp"] : 0;

      if ($o["insured"] == 1) {
        $lab_insured += $cost;
      } else {
        $lab_not += $cost;
      }

      $items[] = [
        "item" => $o["item"],
        "act" => $o["act"],
        "quantity" => $o["quantity"],
        "unit_cost" => $o["unityp"],
        "insured" => $o["insured"],
        "results" => $results,
        "total_cost" => $o["quantity"] * $cost
      ];
    }

    return [
      "laboratory" => $items,
      "total_insured" => $lab_insured,
      "total_not_insured" => $lab_not,
      "total" => $lab_insured + $lab_not
    ];
  }
}
