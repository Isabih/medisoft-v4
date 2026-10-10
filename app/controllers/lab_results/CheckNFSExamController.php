<?php
// app/controllers/lab_results/CheckNFSExamController.php

class CheckNFSExamController
{
  private $model;

  public function __construct($db)
  {
    require_once __DIR__ . '/../../models/lab_results/CheckNFSExamModel.php';
    $this->model = new CheckNFSExamModel($db);
  }

  public function handleRequest()
  {
    $input = json_decode(file_get_contents("php://input"), true);

    if (!isset($input['client_id']) || !isset($input['date'])) {
      return [
        "status" => "error",
        "message" => "client_id and date are required"
      ];
    }

    $client_id = $input['client_id'];
    $date = $input['date'];

    $results = $this->model->checkExam($client_id, $date);

    if (count($results) > 0) {
      return [
        "status" => "success",
        "found" => true,
        "count" => count($results),
        "data" => $results
      ];
    } else {
      return [
        "status" => "success",
        "found" => false,
        "message" => "No exams found in range 185-203 on this date."
      ];
    }
  }
}
