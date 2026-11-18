<?php
// app/batch/zakhealth/upload_anc_patients.php
error_reporting(E_ALL);
ini_set('display_errors', 1);
date_default_timezone_set('Africa/Kigali');

$lock = fopen('/tmp/zakhealth_anc.lock', 'c');
if (!flock($lock, LOCK_EX | LOCK_NB)) {
    exit;
}


require_once __DIR__ . '/../../controllers/zakhealth/AncUploadController.php';

echo "====================================\n";
echo " Starting ANC Upload Batch\n";
echo " Time: " . date('Y-m-d H:i:s') . "\n";
echo "====================================\n";

try {
    $controller = new AncUploadController();
    $controller->upload();
} catch (Throwable $e) {
    echo "[FATAL] Batch failed: " . $e->getMessage() . "\n";
}

echo "\n====================================\n";
echo " ANC Upload Batch Completed\n";
echo "====================================\n";



