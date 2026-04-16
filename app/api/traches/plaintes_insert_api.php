<?php
// app/api/plaintes/plaintes_insert_api.php

header("Content-Type: application/json");

require_once "../config/Database.php";
require_once "../models/PlainteModel.php";
require_once "../controllers/PlaintesController.php";

$db = (new Database())->connect();
$model = new PlainteModel($db);
$controller = new PlainteController($model);

$mode    = $_POST['mode']    ?? null;
$comment = trim($_POST['comment'] ?? '');
$patient = $_POST['client_id'] ?? null;
$service = $_POST['service'] ?? null;
$user    = $_POST['user_id'] ?? null;

if (!$mode || !$comment || !$patient || !$service || !$user) {
    echo json_encode(['status' => 'error', 'message' => 'Missing params']);
    exit;
}

$result = $controller->modify($mode, $comment, $patient, $service, $user);

echo json_encode($result);
