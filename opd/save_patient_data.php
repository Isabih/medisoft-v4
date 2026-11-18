<?php
require '../encounters/hie_credential.php';

if (!isset($_GET['upid']) || empty($_GET['upid'])) {
    echo json_encode(["error" => "UPID is required"]);
    exit;
}

$upid = $_GET['upid'];
$filePath = "cached_data/{$upid}.json"; // File to store data

function fetchApiData($url)
{
    global $hie_username, $hie_password;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
    curl_setopt($ch, CURLOPT_USERPWD, "$hie_username:$hie_password");
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return ($httpCode === 200) ? json_decode($response, true) : [];
}

// Fetch Patient Details
$clientUrl = "$hie_url/clientregistry/Patient?identifier=" . urlencode($upid);
$patientData = fetchApiData($clientUrl)['entry'][0]['resource'] ?? null;

// Fetch Encounters
$encountersUrl = "$hie_url/shr/Encounter?searchSet=ANY&value=" . urlencode($upid) . "&page=1&size=10000";
$encountersData = fetchApiData($encountersUrl);

// Check if data was fetched
if (!$patientData || empty($encountersData['entry'])) {
    echo json_encode(["error" => "No data found for this UPID"]);
    exit;
}

// Save Data to File
$dataToSave = [
    "patient" => $patientData,
    "encounters" => $encountersData['entry']
];

file_put_contents($filePath, json_encode($dataToSave, JSON_PRETTY_PRINT));

echo json_encode(["success" => "Data saved", "file" => $filePath]);
?>
