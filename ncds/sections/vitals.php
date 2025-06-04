<?php
//alert 
$clientId = $_GET['client_id'] ?? null;
$date = $_GET['date'] ?? date('Y-m-d');

if (!$clientId || !$date) {
    return;
}

error_log("client_id: $clientId, date: $date");

$apiUrl = "http://localhost/hie/medisoft/app/api/vitals.php?client_id=$clientId&date=$date";
$month = date('m', strtotime($date));
$year = date('Y', strtotime($date));
$pressureApiUrl = "http://localhost/hie/medisoft/app/api/pressure.php?client_id=$clientId&year=$year";
$tttApiUrl = "http://localhost/hie/medisoft/app/api/ttt.php?client_id=$clientId&month=$month&year=$year";


$tttJson = file_get_contents($tttApiUrl);
$tttData = [];

if (!empty($tttJson)) {
    $decoded = json_decode($tttJson, true);
    if (is_array($decoded) && isset($decoded['ttt'])) {
        $tttData = $decoded['ttt'];
    }
}

$monthlyTTT = array_fill(1, 12, []);

foreach ($tttData as $entry) {
    if (!empty($entry['date']) && !empty($entry['ncds'])) {
        $monthNum = (int)date('n', strtotime($entry['date']));
        $monthlyTTT[$monthNum][] = htmlspecialchars($entry['ncds']);
    }
}



// Fetch pressure
$pressureJson = file_get_contents($pressureApiUrl);
if ($pressureJson === false) {
    error_log("Failed to fetch pressure data");
}

// Fetch vitals
$json = file_get_contents($apiUrl);
if ($json === false) {
    die("Failed to fetch data from API");
}

$dataDecoded = json_decode($json, true);
if (!is_array($dataDecoded)) {
    die("Decoded data is not an array.");
}

// Process vitals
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
// Process pressure
$monthlyPressure = [];

if (!empty($pressureJson)) {
    $pressureData = json_decode($pressureJson, true);
    
    if (is_array($pressureData) && isset($pressureData['vitals']) && is_array($pressureData['vitals'])) {
        foreach ($pressureData['vitals'] as $row) {
            if (empty($row['date']) || empty($row['vitael']) || !isset($row['value'])) {
                error_log("Skipping incomplete pressure data row: " . json_encode($row));
                continue;
            }
            $timestamp = strtotime($row['date']);
            if (!$timestamp) {
                error_log("Invalid date format in pressure data: " . $row['date']);
                continue;
            }

            $month = (int)date('n', $timestamp);
            $label = $row['vitael'];
            $value = $row['value'];
            
            if (!isset($monthlyPressure[$month])) {
                $monthlyPressure[$month] = [];
            }
            
            $monthlyPressure[$month][$label] = $value;
        }
    } else {
        error_log("Pressure data missing 'vitals' array or not structured properly.");
    }
} else {
    error_log("Pressure JSON could not be fetched or is empty.");
}

// Process lab results
$labResults = [];

if (isset($dataDecoded['lab_results']) && is_array($dataDecoded['lab_results'])) {
    foreach ($dataDecoded['lab_results'] as $lab) {
        $examId = (int)$lab['exam_id'];

        // Skip if not within window
        if (isset($lab['within_window']) && !$lab['within_window']) {
            continue;
        }

        // Skip if mois not set
        if (!isset($lab['mois'])) {
            continue;
        }

        $mois = (int)$lab['mois'];

        // Filter mois for exam 17 (mois multiples of 3 except 0)
        if ($examId === 17) {
            if ($mois === 0 || $mois % 3 !== 0) {
                continue;
            }
        } else {
            // For other exams, mois multiples of 6 except 0
            if ($mois === 0 || $mois % 6 !== 0) {
                continue;
            }
        }

        if (isset($lab['pos_neg_result'])) {
            if ((int)$lab['pos_neg_result'] === 2 && isset($lab['comment'])) {
                $labResults[$examId][$mois] = $lab['comment'];
            } else {
                $status = match ((int)$lab['pos_neg_result']) {
                    1 => 'Positive',
                    3 => 'Negative',
                    4 => 'Not Done',
                    default => 'Unknown'
                };
                $labResults[$examId][$mois] = $status;
            }
        }
    }
}

// Debug print to verify structure - remove in production
// echo '<pre>' . print_r($labResults, true) . '</pre>';