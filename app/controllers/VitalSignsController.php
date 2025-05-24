<?php
require_once __DIR__ . '/../models/ClientData.php';

class VitalSignsController
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function getVitalSigns($clientId, $date)
    {
        $model = new ClientData($this->db);
        $result = $model->getVitalSignsWithNames($clientId, $date);

        $data = [];
        while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
            $data[] = $row;
        }
        error_log("Rows fetched: " . count($data));
        error_log(print_r($data, true));

        header('Content-Type: application/json');
        echo json_encode($data);
    }
}