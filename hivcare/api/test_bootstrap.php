<?php
/**
 * Test script to check bootstrap endpoint
 */
declare(strict_types=1);
ini_set('display_errors', '1');
error_reporting(E_ALL);

echo "=== Testing bootstrap endpoint ===\n\n";

// Start session like Medisoft does
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Simulate Medisoft session
$_SESSION['user_id'] = 1;
$_SESSION['valid_user'] = 'admin';
$_SESSION['name'] = 'Admin User';
$_SESSION['post'] = 'admin';

echo "Session set:\n";
echo "user_id: " . ($_SESSION['user_id'] ?? 'null') . "\n";
echo "valid_user: " . ($_SESSION['valid_user'] ?? 'null') . "\n";
echo "name: " . ($_SESSION['name'] ?? 'null') . "\n";
echo "post: " . ($_SESSION['post'] ?? 'null') . "\n\n";

// Call the bootstrap API
$url = 'http://localhost/hie/medisoft/hivcare/api/index.php/bootstrap';
$context = stream_context_create([
    'http' => [
        'method' => 'GET',
        'timeout' => 30,
        'header' => 'Cookie: ' . session_name() . '=' . session_id() . "\r\n"
    ]
]);
$result = file_get_contents($url, false, $context);
echo "API response:\n";
echo $result;
