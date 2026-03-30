<?php
require_once __DIR__ . '/../../models/reports/clientservicesxModel.php';

class ClientServicesxController {

    private $model;

    public function __construct($db) {
        $this->model = new ClientServicesxModel($db);
    }

    public function getData($service, $p1, $p2) {

        return [
            "status" => true,
            "data" => $this->model->getReport($service, $p1, $p2),
            "stats" => [
                "M" => $this->model->countSex($service,$p1,$p2,1),
                "F" => $this->model->countSex($service,$p1,$p2,2),
                "Z" => $this->model->countZone($service,$p1,$p2,'Z'),
                "HZ" => $this->model->countZone($service,$p1,$p2,'HZ'),
                "HD" => $this->model->countZone($service,$p1,$p2,'HD'),
            ]
        ];
    }
}