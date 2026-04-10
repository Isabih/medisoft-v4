<?php
require_once __DIR__ . '/../../models/reports/clientservicesxModel.php';

class ClientServicesxController
{
    private $model;

    public function __construct($db)
    {
        $this->model = new ClientServicesxModel($db);
    }

    public function getReport($service, $p1, $p2, $limit = 1000, $offset = 0)
    {
        $data = $this->model->getFullReport($service, $p1, $p2, $limit, $offset);

        return [
            "status" => true,
            "data" => $data
        ];
    }
}