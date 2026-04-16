<?php
// app/api/plaintes/plaintes_fetch_api.php

header("Content-Type: application/json");

require_once "../config/Database.php";
require_once "../models/PlainteModel.php";
require_once "../controllers/PlaintesController.php";

$db = (new Database())->connect();
$model = new PlainteModel($db);
$controller = new PlainteController($model);

// autocomplete
if (isset($_GET['q'])) {
    echo json_encode($controller->fetch($_GET['q']));
    exit;
}

// initial load
if (isset($_GET['client_id'])) {
    echo json_encode($controller->getInitial($_GET['client_id']));
    exit;
}

echo json_encode(['error' => 'Invalid request']);
