<?php
require_once __DIR__ . '/../../controllers/zakhealth/AncUploadController.php';

echo "Starting ANC upload batch...\n";

$controller = new AncUploadController();
$controller->upload();

echo "ANC upload batch completed.\n";


