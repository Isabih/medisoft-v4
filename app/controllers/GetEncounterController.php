<?php
require_once '../models/GetEncounterModel.php';

class EncounterController
{
  private $model;

  public function __construct()
  {
    $this->model = new EncounterModel();
  }

  public function fetchEncounterDetails($date, $client_id)
  {
    $data = $this->model->getEncounterData($date, $client_id);
    return $data;
  }
}
