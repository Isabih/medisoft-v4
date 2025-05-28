<?php

$clientId = $_GET['client_id'] ?? null;
$date = $_GET['date'] ?? date('Y-m-d');

if (!$clientId || !$date) {
    return;
}

error_log("client_id: $clientId, date: $date");

$apiUrl = "http://localhost/hie/medisoft/app/api/vitals.php?client_id=$clientId&date=$date";
$month = date('m', strtotime($date));
$year = date('Y', strtotime($date));
$pressureApiUrl = "http://localhost/hie/medisoft/app/api/pressure.php?client_id=$clientId&month=$month&year=$year";

$pressureJson = file_get_contents($pressureApiUrl);
if ($pressureJson === false) {
    error_log("Failed to fetch pressure data from API");
}

$json = file_get_contents($apiUrl);
if ($json === false) {
    die("Failed to fetch data from API");
}

$dataDecoded = json_decode($json, true);
if (!is_array($dataDecoded)) {
    die("Decoded data is not an array.");
}

$vitals = [];
$labResults = [];

if (isset($dataDecoded['vitals']) && is_array($dataDecoded['vitals'])) {
    foreach ($dataDecoded['vitals'] as $row) {
        if (isset($row['vitael_id']) && in_array($row['vitael_id'], [4, 6, 7, 8, 9, 10])) {
            $vitals[$row['vitael']] = $row['comment'];
        } else {
            $vitals[$row['vitael']] = $row['value'];
        }
    }
}


$monthlyPressure = [];

if ($pressureJson !== false) {
    $pressureData = json_decode($pressureJson, true);
    if (is_array($pressureData) && isset($pressureData['vitals'])) {
        foreach ($pressureData['vitals'] as $row) {
            $month = (int)date('n', strtotime($row['date']));
            $label = $row['vitael'];

            if (!isset($monthlyPressure[$month])) {
                $monthlyPressure[$month] = [];
            }

            if (!isset($monthlyPressure[$month][$label])) {
                $monthlyPressure[$month][$label] = $row['value'];
            }
        }
    }
}




// ✅ Handle lab results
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
