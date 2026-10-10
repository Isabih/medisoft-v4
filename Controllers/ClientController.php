<?php
// C:\xampp\htdocs\hie\medisoft\Controllers\ClientController.php
include(__DIR__ . '/../app/models/ClientModel.php');

class ClientController {
    public static function getPatient($clientId) {
        return ClientModel::getPatient($clientId);
    }

    public static function getOrders($patientId) {
        return ClientModel::getOrders($patientId);
    }
}
?>