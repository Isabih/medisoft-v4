<?php
require_once __DIR__ . '/../../models/maternity/MaternityExamModel.php';

class MaternityExamController
{
    private $model;

    public function __construct($db)
    {
        $this->model = new MaternityExamModel($db);
    }

    public function getExams($patient_id, $date = "")
    {
        try {
            return $this->model->getExams($patient_id, $date);
        } catch (Exception $e) {
            // Log the exception if needed
            error_log("MaternityExamController Error: " . $e->getMessage());
            // Return a clean JSON-compatible error array
            return [
                "error" => "Unable to fetch exams. " . $e->getMessage()
            ];
        }
    }
}