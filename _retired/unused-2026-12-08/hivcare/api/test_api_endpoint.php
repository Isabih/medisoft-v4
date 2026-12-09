<?php
/**
 * Test the actual API endpoint
 */
ini_set('display_errors', '1');
error_reporting(E_ALL);

$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET['route'] = 'clients';

echo "Testing API endpoint: /api/index.php?route=clients\n";
echo "=================================================\n\n";

ob_start();
require_once __DIR__ . '/index.php';
$output = ob_get_clean();

echo "API Response:\n";
echo $output . "\n";

$data = json_decode($output, true);
if ($data) {
    echo "Parsed JSON:\n";
    echo "Total clients: " . count($data['clients'] ?? []) . "\n";
} else {
    echo "Failed to parse JSON\n";
}
