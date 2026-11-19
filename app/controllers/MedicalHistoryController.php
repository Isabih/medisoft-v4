<?php
require_once __DIR__ . '/../models/MedicalHistoryModel.php';

class MedicalHistoryController
{
    private $model;

    public function __construct($dbConnection)
    {
        $this->model = new MedicalHistoryModel($dbConnection);
    }

    /**
     * Get medical history for a patient
     */
    public function getMedicalHistory($patient_id)
    {
        return $this->model->getByPatientId($patient_id);
    }
}
