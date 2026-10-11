<?php
require_once __DIR__ . '/../../models/maternity/MedModel.php';

class MedController
{
    private $model;

    public function __construct($db)
    {
        $this->model = new MedModel($db);
    }

    public function getMedications($patient_id, $date = "")
    {
        return $this->model->getMedications($patient_id, $date);
    }
}