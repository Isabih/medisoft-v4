<?php
require_once(__DIR__ . '/../models/InsertMissingPatientsModel.php');

class InsertMissingPatientsController
{
  private $model;

  public function __construct()
  {
    $this->model = new InsertMissingPatientsModel();
  }

  public function insertMissingClients()
  {
    return $this->model->insertMissingClientsIntoPatients();
  }
}
