<?php

$clientId = $_GET['client_id'] ?? null;
$date = $_GET['date'] ?? date('Y-m-d');

if (!$clientId || !$date) {
    return; // Or just exit quietly so nothing hangs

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
$labResults = [];

// ✅ Handle vitals
if (isset($dataDecoded['vitals']) && is_array($dataDecoded['vitals'])) {
    foreach ($dataDecoded['vitals'] as $row) {
        if (isset($row['vitael_id']) && in_array($row['vitael_id'], [4, 6, 7, 8, 9, 10])) {
            $vitals[$row['vitael']] = $row['comment'];
        } else {
            $vitals[$row['vitael']] = $row['value'];
        }
    }
}
// if (isset($dataDecoded['vitals']) && is_array($dataDecoded['vitals'])) {
//     foreach ($dataDecoded['vitals'] as $row) {
//         $name = $row['vitael'] ?? 'Unknown';
//         $id = $row['vitael_id'] ?? 0;

//         if (in_array($id, [4, 6, 7, 8, 9, 10])) {
//             $vitals[$name] = !empty($row['comment']) ? $row['comment'] : '[No comment]';
//         } else {
//             $vitals[$name] = !empty($row['value']) ? $row['value'] : '[No value]';
//         }
//     }
// }


if (isset($dataDecoded['lab_results']) && is_array($dataDecoded['lab_results'])) {
    foreach ($dataDecoded['lab_results'] as $lab) {
        if (isset($lab['pos_neg_result'])) {
            if ((int)$lab['pos_neg_result'] === 2 && isset($lab['comment'])) {
                $labResults[$lab['exam_id']] = $lab['comment'];
            } else {
                $status = match ((int)$lab['pos_neg_result']) {
                    1 => 'Positive',
                    3 => 'Negative',
                    4 => 'Not Done',
                    default => 'Unknown'
                };
                $labResults[$lab['exam_id']] = $status;
            }
        }
    }
}