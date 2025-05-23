<?php
require_once '../config/database.php';
require_once '../models/ClientData.php';

$database = new Database();
$db = $database->connect(); // $db is now the PDO object

if (!$db) {
    die("Database connection failed.");
}

$model = new ClientData($db);

$clientId = isset($_GET['client_id']) ? intval($_GET['client_id']) : 0;

$vitals = [];
$comment = [];

if ($clientId > 0) {
    $stmt = $model->getVitalSignsWithNames();

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if ($row['client_id'] == $clientId) {

            $key = trim($row['vitael']);
            $vitals[$key] = $row['value'];
            $comment[$key] = $row['comment'];
        }
    }
    print_r($comment);
}