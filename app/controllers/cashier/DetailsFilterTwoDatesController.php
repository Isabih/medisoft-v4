<?php
// app/controllers/cashier/DetailsFilterTwoDatesController.php

class DetailsFilterTwoDatesController {

    private $model;

    public function __construct($model) {
        $this->model = $model;
    }

    public function filterTotals($startDate, $endDate) {
        return $this->model->getItemCounts($startDate, $endDate);
    }
}
