<?php
require_once '../models/GetEncounterModel.php';

class EncounterController
{
  private $model;

  public function __construct()
  {
    $this->model = new EncounterModel();
  }

  public function fetchEncounterDetails()
  {
    $data = $this->model->getEncounterData();
    return $data;
  }
}
