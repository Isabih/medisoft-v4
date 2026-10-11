<?php
// app/api/cashier/FilterTwoDatesController.php

class FilterTwoDatesController {

    private $model;

    public function __construct($model) {
        $this->model = $model;
    }

    public function filterTotals($startDate, $endDate) {
        return $this->model->getPaidTotalsByDateRange($startDate, $endDate);
    }
}
