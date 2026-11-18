<?php
require_once __DIR__ . '/../models/TriageStatusModel.php';

class TriageStatusController
{
    private $model;

    public function __construct($db)
    {
        $this->model = new TriageStatusModel($db);
    }

    public function getTriageStatusByDateRange($fromDate, $toDate)
    {
        $data = $this->model->getTriageStatusByDateRange($fromDate, $toDate);

        header('Content-Type: application/json');
        echo json_encode($data);
    }
}
