<?php

//alert 
$clientId = $_GET['client_id'] ?? null;
$date = $_GET['date'] ?? date('Y-m-d');

if (!$clientId || !$date) {
    return;
}

error_log("client_id: $clientId, date: $date");

$apiUrl = BASE_URL . "app/api/vitals.php?client_id=$clientId&date=$date";
$month = date('m', strtotime($date));
$year = date('Y', strtotime($date));
$pressureApiUrl = BASE_URL . "app/api/pressure.php?client_id=$clientId&year=$year";
$tttApiUrl = BASE_URL . "app/api/ttt.php?client_id=$clientId&month=$month&year=$year";


$tttData = [];

// Step 1: Fetch from API
$tttJson = file_get_contents($tttApiUrl);

if (!empty($tttJson)) {
    $decoded = json_decode($tttJson, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log("❌ JSON Decode Error: " . json_last_error_msg());
    } else {
        error_log("✅ JSON successfully decoded");

        if (isset($decoded['ttt']) && is_array($decoded['ttt'])) {
            $tttData = $decoded['ttt'];
        } elseif (is_array($decoded)) {
            $tttData = $decoded;
        }

        foreach ($tttData as $index => $entry) {
            $logMsg = "Entry #$index: ";
            $logMsg .= isset($entry['value']) ? "value = {$entry['value']}" : "⚠️ value is missing";
            error_log($logMsg);
        }
    }
}

$monthlyTTT = [];

foreach ($tttData as $entry) {
    if (!empty($entry['date']) && isset($entry['ncds'], $entry['ttt'], $entry['value'])) {
        $monthNum = (int)date('n', strtotime($entry['date']));
        $prodId = (int)$entry['ttt'];
        $value = (int)$entry['value'];
        $ncds = is_array($entry['ncds']) ? implode(', ', $entry['ncds']) : htmlspecialchars($entry['ncds']);

        if (!isset($monthlyTTT[$monthNum])) {
            $monthlyTTT[$monthNum] = [
                'value_1' => [
                    'group_66_198' => [],
                    'add_plus_3' => false
                ],
                'value_2' => [],
                'value_3' => [],
                'value_4' => []
            ];
        }

        if ($value === 1) {
    if ($prodId === 66 || $prodId === 198) {
        $monthlyTTT[$monthNum]['value_1']['group_66_198'][$prodId][] = $ncds;
    } else {
        $monthlyTTT[$monthNum]['value_1']['add_plus_3'] = true;
    }
}
// For values 2, 3, 4: exclude prodId 66 and 198
elseif (in_array($value, [2, 3, 4])) {
    if ($prodId !== 66 && $prodId !== 198) {
        $monthlyTTT[$monthNum]['value_' . $value][] = $ncds;
    }
}

    }
}



$finalMonthlyTTT = [];

foreach ($monthlyTTT as $month => $data) {
    $entriesByValue = [];

    // Value 1
    // Value 1
$v1Entries = [];

if (!empty($data['value_1']['group_66_198'])) {
    foreach ($data['value_1']['group_66_198'] as $prodEntries) {
        foreach ((array)$prodEntries as $entry) {
            $v1Entries[] = $entry;
        }
    }
}

if (!empty($data['value_1']['add_plus_3'])) {
    $v1Entries[] = '+3';
}

$entriesByValue['value_1'] = $v1Entries;


    // Values 2–4
    for ($v = 2; $v <= 4; $v++) {
        $key = "value_$v";
        $entriesByValue[$key] = !empty($data[$key]) ? $data[$key] : [];
    }

    $finalMonthlyTTT[$month] = $entriesByValue;
}


$finalValue2Display = [];

foreach ($monthlyTTT as $month => $data) {
    if (!empty($data['value_2'])) {
        $finalValue2Display[$month] = implode(', ', $data['value_2']);
    } else {
        $finalValue2Display[$month] = '';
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
$monthlyVitals17 = $dataDecoded['monthly_severity_17'] ?? array_fill(1, 12, '');

// Process vitals
$vitals = [];
$labResults = [];


if (isset($dataDecoded['vitals']) && is_array($dataDecoded['vitals'])) {
    foreach ($dataDecoded['vitals'] as $row) {
        if (!isset($row['vitael_id'], $row['vitael'])) {
            continue;
        }

        $vitaelId = $row['vitael_id'];
        $vitaelKey = $row['vitael'];

        // if ($vitaelId == 10) {
        // 	// Map conditions for vitael_id == 10
        // 	$conditionMap = [
        // 		1 => 'Asthma',
        // 		2 => 'Diabetes',
        // 		3 => 'Heart Failure',
        // 		4 => 'Hypertension'
        // 	];
        // 	$value = $row['value'] ?? null;
        // 	$vitals[$vitaelKey] = isset($conditionMap[$value]) ? $conditionMap[$value] : $value;
        // } 
        if ($vitaelId == 17) {
            // Existing severity mapping for vitael_id == 17
            $severityMap = [
                1 => 'Mild',
                2 => 'Moderate',
                3 => 'Severe'
            ];
            $value = $row['value'] ?? null;
            $vitals[$vitaelKey] = isset($severityMap[$value]) ? $severityMap[$value] : $value;
        } elseif (in_array($vitaelId, [4, 6, 7, 8, 9, 10])) {
            $vitals[$vitaelKey] = $row['comment'] ?? null;
        } else {
            $vitals[$vitaelKey] = $row['value'] ?? null;
        }
    }
}
// Process pressure
$monthlyPressure = [];

if (!empty($pressureJson)) {
    $pressureData = json_decode($pressureJson, true);

    if (is_array($pressureData) && isset($pressureData['vitals']) && is_array($pressureData['vitals'])) {
        foreach ($pressureData['vitals'] as $row) {
            // Basic validation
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
            $vitaelId = $row['vitael_id'] ?? null;

            if (!isset($monthlyPressure[$month])) {
                $monthlyPressure[$month] = [];
            }

            // Special logic for vitael_id = 19
            if ($vitaelId == 19) {
                if ($value == 3) {
                    $monthlyPressure[$month]['Special Tight 3'] = $value;
                } elseif ($value == 4) {
                    $monthlyPressure[$month]['Special Tight 4'] = $value;
                } else {
                    $monthlyPressure[$month]['Special Other'] = $value;
                }
            } else {
                // Standard vital
                $monthlyPressure[$month][$label] = $value;
            }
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
// trial
$flatLabResults = []; // For simple display only

if (isset($dataDecoded['lab_results']) && is_array($dataDecoded['lab_results'])) {
    foreach ($dataDecoded['lab_results'] as $lab) {
        $examId = (int)$lab['exam_id'];

        // Skip if not within window
        if (isset($lab['within_window']) && !$lab['within_window']) {
            continue;
        }

        // Pick the first valid result
        if (!isset($flatLabResults[$examId]) && isset($lab['pos_neg_result'])) {
            if ((int)$lab['pos_neg_result'] === 2 && isset($lab['comment'])) {
                $flatLabResults[$examId] = $lab['comment'];
            } else {
                $status = match ((int)$lab['pos_neg_result']) {
                    1 => 'Positive',
                    3 => 'Negative',
                    4 => 'Not Done',
                    default => 'Unknown'
                };
                $flatLabResults[$examId] = $status;
            }
        }
    }
}

// Debug print to verify structure - remove in production
// echo '<pre>' . print_r($labResults, true) . '</pre>';