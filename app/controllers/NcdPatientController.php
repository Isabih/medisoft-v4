<?php
require_once __DIR__ . '/../models/NcdPatientModal.php';

class NcdPatientController
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function index($date)
    {
        $model = new NcdPatientModal($this->db);
        $patients = $model->getNcdsPatients($date);

        header('Content-Type: application/json');

        if ($patients && count($patients) > 0) {
            echo json_encode([
                'status' => 'success',
                'data' => $patients
            ]);
        } else {
            echo json_encode([
                'status' => 'success',
                'data' => []
            ]);
        }
    }
}
