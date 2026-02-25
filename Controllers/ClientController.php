<?php
require_once __DIR__ . '/../app/models/ClientModel.php';

class ClientController {

    private $model;

    public function __construct() {
        $this->model = new ClientModel();
    }

    // 🔍 Search Client + Get Orders
    public function searchClient($code) {

        $patients = $this->model->getPatient($code);
        $data = [];

        while ($row = $patients->fetch_assoc()) {

            $ordersResult = $this->model->getOrders($row['patient_id']);
            $orders = [];

            while ($order = $ordersResult->fetch_assoc()) {
                $orders[] = $order;
            }

            $row['orders'] = $orders;
            $data[] = $row;
        }

        return $data;
    }

    // 🗑 Delete Order
    public function removeOrder($order_id) {
        return $this->model->deleteOrder($order_id);
    }
}