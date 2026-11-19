<?php
header('Content-Type: text/plain; charset=utf-8');

$url = $_GET['url'] ?? '';
$username = $_GET['username'] ?? '';
$password = $_GET['password'] ?? '';

if (!$url || !$username || !$password) {
    echo "Error: Missing required parameters\n";
    echo "Usage: test_hiv_enrollment.php?url=OPENMRS_URL&username=USER&password=PASS\n";
    exit;
}

// Clean URL
$url = rtrim($url, '/');
if (!preg_match('/^https?:\/\//', $url)) {
    $url = 'http://' . $url;
}

echo "=== HIV Care Program Enrollment Test ===\n";
echo "Testing connection to: $url\n";
echo "Username: $username\n\n";

// Create context for HTTP Basic Auth
$auth = base64_encode($username . ':' . $password);
$context = stream_context_create([
    'http' => [
        'header' => "Authorization: Basic $auth\r\n" .
                   "Content-Type: application/json\r\n",
        'timeout' => 30
    ]
]);

// Test session
echo "Test 1: Testing session endpoint...\n";
$sessionUrl = $url . "/ws/rest/v1/session";
$result = @file_get_contents($sessionUrl, false, $context);

if ($result === false) {
    echo "FAILED: Could not connect to session endpoint\n";
    echo "Error: " . error_get_last()['message'] . "\n\n";
    exit;
}

echo "SUCCESS: Connected to session endpoint\n";
$data = json_decode($result, true);
if ($data && isset($data['authenticated']) && $data['authenticated']) {
    echo "Authenticated as: " . ($data['user']['display'] ?? 'Unknown') . "\n\n";
} else {
    echo "Authentication failed\n\n";
    exit;
}

// Test HIV program directly
echo "Test 2: Testing HIV Care program endpoint...\n";
$hivProgramUuid = '5ea0ebfb-cec3-4cce-9479-58cf2ac5b7fa';
$programUrl = $url . "/ws/rest/v1/program/" . $hivProgramUuid . "?v=full";

$result = @file_get_contents($programUrl, false, $context);
if ($result === false) {
    echo "FAILED: Could not connect to $programUrl\n";
    echo "Error: " . error_get_last()['message'] . "\n\n";
    exit;
}

echo "SUCCESS: Connected to HIV program endpoint\n";
echo "Response length: " . strlen($result) . " bytes\n";

$data = json_decode($result, true);
if (!$data) {
    echo "ERROR: Could not decode JSON\n";
    echo "First 200 chars: " . substr($result, 0, 200) . "\n\n";
    exit;
}

echo "Program name: " . ($data['display'] ?? $data['name'] ?? 'N/A') . "\n";
echo "Program UUID: " . ($data['uuid'] ?? 'N/A') . "\n\n";

echo "Program structure:\n";
echo json_encode($data, JSON_PRETTY_PRINT) . "\n\n";

// Check for enrollments property
if (isset($data['enrollments'])) {
    echo "Has enrollments field: YES\n";
    echo "Enrollments count: " . (is_array($data['enrollments']) ? count($data['enrollments']) : 'N/A') . "\n";
} else {
    echo "Has enrollments field: NO\n";
    echo "Checking for other enrollment-related fields...\n";
    foreach (array_keys($data) as $key) {
        if (stripos($key, 'enroll') !== false) {
            echo "Found enrollment-related field: $key\n";
        }
    }
}

// Check for links that might point to enrollments
if (isset($data['links'])) {
    echo "\nAvailable links:\n";
    foreach ($data['links'] as $link) {
        echo "- " . ($link['rel'] ?? 'unknown') . ": " . ($link['uri'] ?? 'N/A') . "\n";
    }
}

echo "\n=== Test Complete ===\n";
