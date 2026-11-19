<?php
require_once __DIR__ . '/../../models/maternity/ConsumableModel.php';

class ConsumableController
{
    private $model;

    public function __construct($db)
    {
        $this->model = new ConsumableModel($db);
    }

    public function getConsumables($patient_id)
    {
        try {
            return $this->model->getConsumables($patient_id);
        } catch (Exception $e) {
            error_log("ConsumableController Error: " . $e->getMessage());
            return ["error" => "Unable to fetch consumables"];
        }
    }
}