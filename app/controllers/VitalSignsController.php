<?php
require_once __DIR__ . '/../models/ClientData.php';
require_once __DIR__ . '/../models/Vitael.php';

class VitalSignsController
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function getVitalSigns()
    {
        $model = new ClientData($this->db);
        $result = $model->getVitalSignsWithNames();

        $data = [];
        while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
            $data[] = $row;
        }

        // Return as JSON
        header('Content-Type: application/json');
        echo json_encode($data);
    }
}