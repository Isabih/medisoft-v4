<?php
// app/controllers/tarif/ProductController.php
require_once __DIR__ . '/../../models/tarif/ProductModel.php';

class ProductController {

    private $model;

    public function __construct() {
        $this->model = new ProductModel();
    }

    public function list() {
        $search = $_GET['search'] ?? '';
        return $this->model->getProducts($search);
    }

    public function store() {
        return $this->model->addProduct([
            'description' => $_POST['description'],
            'type' => 'med',
            'full_desc' => $_POST['description'],
            'code' => '0000',
            'unit_price' => $_POST['unit_price'] * 1.2,
            'date' => date('Y-m-d'),
            'insured' => $_POST['insured']
        ]);
    }

    public function update() {
        return $this->model->updatePrice($_POST['id'], $_POST['price']);
    }

    public function delete() {
        return $this->model->deleteProduct($_POST['id']);
    }
}