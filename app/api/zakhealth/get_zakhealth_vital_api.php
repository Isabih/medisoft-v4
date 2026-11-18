<?php
// app/api/zakhealth/get_zakhealth_vital_api.php

header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../controllers/zakhealth/VitalSignOnlineSyncController.php';

try {
    $localDb = (new Database())->connect();

    // For READ API we only need local DB
    $controller = new VitalSignOnlineSyncController($localDb, $localDb);

    echo json_encode(
        $controller->fetchByClientAndDate()
    );

} catch (Throwable $e) {
    echo json_encode([
        'status'  => false,
        'message' => $e->getMessage()
    ]);
}
