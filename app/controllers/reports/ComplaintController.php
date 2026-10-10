<?php
// app/controllers/reports/ComplaintController.php
require_once __DIR__ . '/../../models/reports/ComplaintModel.php';

class ComplaintController
{
  private $model;

  public function __construct($db)
  {
    $this->model = new ComplaintModel($db);
  }

  public function getComplaints($clientId, $startDate, $endDate)
  {
    return $this->model->getComplaintsBetweenDates($clientId, $startDate, $endDate);
  }
}
