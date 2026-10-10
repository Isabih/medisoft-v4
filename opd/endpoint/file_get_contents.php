<?php
require_once __DIR__ . '/../../config/app_paths.php';
// External medisoft-API project: MEDISOFT_API_URL, or by default a "medisoft-API" folder next to this project.
$medisoftApi = getenv('MEDISOFT_API_URL') ?: app_local_url('../medisoft-API/');
$response = file_get_contents(rtrim($medisoftApi, '/') . '/APIs/all_patients.php?code=2181');

// Check if response is valid before decoding
if ($response === FALSE) {
    die("Error fetching API data.");
}

// Decode JSON response
$data = json_decode($response, true);

// Check if decoding was successful
if (!is_array($data)) {
    die("Invalid JSON format received.");
}

// Debugging: Print the decoded array
echo "<pre>";
print_r($data);
echo "</pre>";
exit;
