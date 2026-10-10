<?php
// app/controllers/anc/VitalSignsController.php

require_once __DIR__ . '/../../models/anc/VitalSignsModel.php';

class VitalSignsController
{
    private $model;

    public function __construct()
    {
        $this->model = new VitalSignsModel();
    }

    public function getVitals($patient_id, $date)
    {
        if (empty($patient_id) || empty($date)) {
            return ['error' => 'patient_id and date are required'];
        }

        // Support input like "13" (only day)
        if (is_numeric($date) && strlen($date) <= 2) {
            $day = str_pad($date, 2, '0', STR_PAD_LEFT);
            $date = date('Y-m-') . $day; // auto convert
        }

        // Validate date format
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return ['error' => 'date must be in YYYY-MM-DD format'];
        }

        $data = $this->model->getVitalSigns($patient_id, $date);

        if (isset($data['error'])) {
            return ['error' => 'DB error: ' . $data['error']];
        }

        return $data;
    }
}
