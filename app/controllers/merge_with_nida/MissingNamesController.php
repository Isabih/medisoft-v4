<?php
class MissingNamesController
{
  private $model;

  public function __construct()
  {
    $this->model = new MissingNamesModel();
  }

  public function index()
  {
    $patients = $this->model->getPatientsWithoutNames();
    require_once '../app/views/missing_names/index.php';
  }
}
