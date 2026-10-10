<?php


class FacturesController
{
    private $model;

    public function __construct($link)
    {
        $this->model = new FacturesModel($link);
    }

    public function getFactures()
    {
        return $this->model->getInsuranceData();
    }
}