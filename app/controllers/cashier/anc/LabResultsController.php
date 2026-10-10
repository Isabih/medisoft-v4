<?php
// app/controllers/anc/LabResultsController.php

require_once __DIR__ . '/../../models/anc/LabResultsModel.php';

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
            return ['error' => 'client_id and date are required'];
        }

        if (is_numeric($date) && (int)$date >= 1 && (int)$date <= 31 && strlen($date) <= 2) {
            $day = str_pad((int)$date, 2, '0', STR_PAD_LEFT);
            $date = date('Y-m-') . $day; 
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return ['error' => 'date must be in YYYY-MM-DD format'];
        }

        $data = $this->model->getLabResults($client_id, $date);

        if (is_array($data) && isset($data['error'])) {
            return ['error' => 'DB error: ' . $data['error']];
        }

        return $data;
    }
}
