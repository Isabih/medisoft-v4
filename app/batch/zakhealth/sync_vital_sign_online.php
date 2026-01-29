<?php
// app/batch/zakhealth/sync_vital_sign_online.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../controllers/zakhealth/VitalSignOnlineSyncController.php';


echo "[" . date('Y-m-d H:i:s') . "] Vital sign sync started\n";

$localDb  = (new Database())->connect();
$onlineDb = (new OnlineDatabase())->connect();

$controller = new VitalSignOnlineSyncController($onlineDb, $localDb);
$result = $controller->sync();

print_r($result);

echo "Sync finished\n";
