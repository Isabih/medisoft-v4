<?php
require_once __DIR__ . '/../../models/fiches/FicheDisplay2Model.php';

class FicheDisplay2Controller {

    private $model;

    public function __construct($db){
        $this->model = new FicheDisplay2Model($db);
    }

    public function getFiche($client_id){
        // Get basic info
        $address = $this->model->getAddress();
        $patient = $this->model->getPatient($client_id);

        if(!$patient){
            return [
                "status" => false,
                "message" => "Patient not found"
            ];
        }

        $district = $this->model->getDistrict($patient['district']);
        $sector   = $this->model->getSector($patient['sector']);
        $cell     = $this->model->getCell($patient['cellule']);

        // Get enriched orders (diagnostics, exams, treatments)
        $orders = $this->model->getFullOrders($client_id);

        return [
            "status"   => true,
            "address"  => $address,
            "patient"  => $patient,
            "district" => $district,
            "sector"   => $sector,
            "cell"     => $cell,
            "orders"   => $orders
        ];
    }
}