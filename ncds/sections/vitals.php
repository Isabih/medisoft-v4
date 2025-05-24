<?php
// $clientId = $data['client_id'];  // Make sure $data is defined before this
// $date = $data['date'];           // Assuming you're also passing date in $data


// $apiUrl = "http://localhost/hie/medisoft/app/api/vitals.php?client_id=$clientId&Date=$date";


// $json = file_get_contents($apiUrl);

// if ($json === false) {
//     die("Failed to fetch data from API");
// }

// $dataDecoded = json_decode($json, true); // decode as associative array

// $vitals = [];

// if (is_array($dataDecoded)) {
//     foreach ($dataDecoded as $row) {
//         if (isset($row['client_id']) && $row['client_id'] == $clientId) {
//             if (isset($row['vitael_id']) && $row['vitael_id'] == 4) {
//                 // For Pressure, store the comment
//                 $vitals[$row['vitael']] = $row['comment'];
//             } else {
//                 // For others, store the value
//                 $vitals[$row['vitael']] = $row['value'];
//             }
//         }
//     }
// }
$clientId = $_GET['client_id'] ?? null;
$date = $_GET['date'] ?? date('Y-m-d'); // fallback to today

if (!isset($data['client_id']) || !isset($date)) {
    die("Missing client_id or date.");
}



error_log("client_id: $clientId, date: $date");

$apiUrl = "http://localhost/hie/medisoft/app/api/vitals.php?client_id=$clientId&date=$date";
error_log("API URL: $apiUrl");

$json = file_get_contents($apiUrl);

if ($json === false) {
    die("Failed to fetch data from API");
}

error_log("API response: $json");

$dataDecoded = json_decode($json, true);

if (!is_array($dataDecoded)) {
    die("Decoded data is not an array.");
}

$vitals = [];

foreach ($dataDecoded as $row) {
    if (isset($row['vitael_id']) && in_array($row['vitael_id'], [4, 6, 7, 8, 9, 10])) {
        $vitals[$row['vitael']] = $row['comment'];
    } else {
        $vitals[$row['vitael']] = $row['value'];
    }
}