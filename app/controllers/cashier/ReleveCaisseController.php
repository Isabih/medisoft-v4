<?php
// app/controllers/cashier/ReleveCaisseController.php

class ReleveCaisseController {

    private $model;

    public function __construct($model) {
        $this->model = $model;
    }

    public function filterTotals($startDate, $endDate) {
        return $this->model->getItemReleve($startDate, $endDate);
    }
}
