<?php
/**
 * Test script to check summary.php output
 */
declare(strict_types=1);
ini_set('display_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../includes/db_link.php';

$pdo = hiv_pdo();

echo "=== Testing Summary Query ===\n\n";

// Test the exact query from summary.php
$count = (int) $pdo->query("SELECT COUNT(*) FROM hiv_patients WHERE is_active = 1")->fetchColumn();
echo "Summary query result: {$count}\n";

// Call summary.php directly
echo "\n=== Calling summary.php ===\n";
$url = 'http://localhost/hie/medisoft/hivcare/db/summary.php';
$context = stream_context_create([
    'http' => [
        'method' => 'GET',
        'timeout' => 30
    ]
]);
$result = file_get_contents($url, false, $context);
echo $result;
