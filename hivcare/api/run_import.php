<?php
require_once __DIR__ . '/HivDatabase.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/controllers/SqlImportController.php';

echo "Running import...\n";
$controller = new SqlImportController();
$controller->import();
echo "Done.\n";
