<?php
require_once __DIR__ . '/../models/anc/LabResultsModel.php';

class LabResultsController
{
    private $model;

    public function __construct()
    {
        $this->model = new LabResultsModel();
    }

    public function getResults($client_id, $date)
    {
        if (empty($client_id) || empty($date)) {
            return ["error" => "client_id and date are required"];
        }

        $data = $this->model->getLabResults($client_id, $date);
        return $data;
    }
}
