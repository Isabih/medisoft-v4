<?php
require '../../encounters/hie_credential.php';

function fetchApiData($url) {
    global $hie_username, $hie_password;

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
    curl_setopt($ch, CURLOPT_USERPWD, "$hie_username:$hie_password");
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);
    $response = curl_exec($ch);
    curl_close($ch);

    return json_decode($response, true);
}

echo $upid = $_GET['upid'] ?? '';

if (!$upid) {
    echo json_encode(["error" => "UPID is required"]);
    exit;
}

$clientUrl = "$hie_url/clientregistry/Patient?identifier=" . urlencode($upid);
$patientData = fetchApiData($clientUrl)['entry'][0]['resource'] ?? null;

$encountersUrl = "$hie_url/shr/Encounter?searchSet=ANY&value=" . urlencode($upid) . "&page=1&size=100";
$encountersData = fetchApiData($encountersUrl);

echo json_encode([
    "patient" => $patientData,
    "encounters" => $encountersData
]);
?>
