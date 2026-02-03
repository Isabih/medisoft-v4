<?php
require_once __DIR__ . '/../../models/vitals/NcdsClientModel.php';

class ClientController
{
    private $model;

    public function __construct($pdo)
    {
        $this->model = new ClientModel($pdo);
    }

    public function fetchTodayClients()
    {
        $data = $this->model->getTodayService10Clients();

        header('Content-Type: application/json');
        echo json_encode($data);
    }
}