<?php
// app/batch/zakhealth/upload_anc_patients.php

require_once __DIR__ . '/../../controllers/zakhealth/AncUploadController.php';

echo "====================================\n";
echo " Starting ANC Upload Batch\n";
echo " Time: " . date('Y-m-d H:i:s') . "\n";
echo "====================================\n\n";

try {
    $controller = new AncUploadController();
    $controller->upload();
} catch (Throwable $e) {
    echo "[FATAL] Batch failed: " . $e->getMessage() . "\n";
}

echo "\n====================================\n";
echo " ANC Upload Batch Completed\n";
echo "====================================\n";



