<?php
// app/controllers/patients/PatientSearchController.php

require_once __DIR__ . '/../../models/patients/PatientSearchModel.php';

class PatientSearchController
{
  private PatientSearchModel $model;

  public function __construct(PDO $db)
  {
    $this->model = new PatientSearchModel($db);
  }

  public function search(): void
  {
    $insurance = trim($_GET['insurance'] ?? '');
    $keyword   = trim($_GET['keyword'] ?? '');

    if ($insurance === '' || $keyword === '') {
      echo json_encode([
        'status' => 'error',
        'message' => 'Insurance and keyword are required'
      ]);
      return;
    }

    $data = $this->model->liveSearch($insurance, $keyword);

    echo json_encode([
      'status' => 'success',
      'count'  => count($data),
      'data'   => $data
    ]);
  }
}
