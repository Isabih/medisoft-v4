<?php
require_once  __DIR__ . '/../../link2.php';
require_once  __DIR__ . '/../models/ClientData.php';

$database = new Database();
$db = $database->connect(); // $db is now the PDO object

if (!$db) {
    die("Database connection failed.");
}

$model = new ClientData($db);

$clientId = isset($_GET['client_id']) ? intval($_GET['client_id']) : 0;

$vitals = [];

if ($clientId > 0) {
    $stmt = $model->getVitalSignsWithNames();

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if ($row['client_id'] == $clientId) {

            $key = trim($row['vitael']);
            $vitals[$key] = $row['value'];
            $vitalsm[$key] = $row['comment'];
        }
    }
}
