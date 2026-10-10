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

        // Get district, sector, cell names
        $district = $this->model->getDistrict($patient['district']);
        $sector   = $this->model->getSector($patient['sector']);
        $cell     = $this->model->getCell($patient['cellule']);

        // Get enriched orders: diagnostics, exams, treatments
        $orders = $this->model->getFullOrders($client_id);

        // Ensure all exams are included even if result is missing
        foreach($orders as &$order){
            foreach($order['exams'] as &$exam){
                // If the exam has no result, append placeholder
                if(strpos($exam, '(Positif)') === false &&
                   strpos($exam, '(Negatif)') === false &&
                   strpos($exam, '(Not Done)') === false &&
                   strpos($exam, '(') === false){
                    $exam .= " (Result: )"; // Add missing result
                }
            }
        }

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