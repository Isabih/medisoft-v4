<?php
$response = file_get_contents("http://localhost/hie/medisoft/medisoft-API/APIs/all_patients.php?code=2181");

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
