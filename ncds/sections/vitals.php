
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
$tttApiUrl = BASE_URL . "app/api/ttt.php?client_id=$clientId&mois=$mois";

$tttData = [];

// Step 1: Fetch from API
$tttJson = file_get_contents($tttApiUrl);

if (!empty($tttJson)) {
<<<<<<< HEAD
	$decoded = json_decode($tttJson, true);

	if (json_last_error() !== JSON_ERROR_NONE) {
		error_log("❌ JSON Decode Error: " . json_last_error_msg());
	} else {
		error_log("✅ JSON successfully decoded");

		$tttData = $decoded['ttt'] ?? $decoded;

		foreach ($tttData as $index => $entry) {
			$logMsg = "Entry #$index: ";
			$logMsg .= isset($entry['value']) ? "value = {$entry['value']}" : "⚠️ value is missing";
			error_log($logMsg);
		}
	}
=======
    $decoded = json_decode($tttJson, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log("❌ JSON Decode Error: " . json_last_error_msg());
    } else {
        error_log("✅ JSON successfully decoded");

		$tttData = $decoded['ttt'] ?? $decoded;

        foreach ($tttData as $index => $entry) {
            $logMsg = "Entry #$index: ";
            $logMsg .= isset($entry['value']) ? "value = {$entry['value']}" : "⚠️ value is missing";
            error_log($logMsg);
        }
    }
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
}

$monthlyTTT = [];

foreach ($tttData as $entry) {
	if (isset($entry['mois'], $entry['ncds'], $entry['ttt'], $entry['value'])) {
		$mois = (int)$entry['mois'];
		$prodId = (int)$entry['ttt'];
		$value = (int)$entry['value'];
		$ncds = is_array($entry['ncds']) ? implode(', ', $entry['ncds']) : htmlspecialchars($entry['ncds']);

		if (!isset($monthlyTTT[$mois])) {
			$monthlyTTT[$mois] = [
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
			if (in_array($prodId, [66, 198])) {
				$monthlyTTT[$mois]['value_1']['group_66_198'][$prodId][] = $ncds;
			} else {
				$monthlyTTT[$mois]['value_1']['add_plus_3'] = true;
			}
		} elseif (in_array($value, [2, 3, 4]) && !in_array($prodId, [66, 198])) {
			$monthlyTTT[$mois]["value_$value"][] = $ncds;
		}
	}
}

$finalMonthlyTTT = [];

foreach ($monthlyTTT as $mois => $data) {
	$entriesByValue = [];

	// Value 1
	$v1Entries = [];
	foreach ($data['value_1']['group_66_198'] as $entries) {
		foreach ($entries as $e) $v1Entries[] = $e;
	}
	if (!empty($data['value_1']['add_plus_3'])) {
		$v1Entries[] = '+3';
	}
	$entriesByValue['value_1'] = $v1Entries;

	// Value 2–4
	for ($v = 2; $v <= 4; $v++) {
		$key = "value_$v";
		$entriesByValue[$key] = $data[$key] ?? [];
	}

	$finalMonthlyTTT[$mois] = $entriesByValue;
}



$finalValue2Display = [];

foreach ($monthlyTTT as $month => $data) {
<<<<<<< HEAD
	if (!empty($data['value_2'])) {
		$finalValue2Display[$month] = implode(', ', $data['value_2']);
	} else {
		$finalValue2Display[$month] = '';
	}
=======
    if (!empty($data['value_2'])) {
        $finalValue2Display[$month] = implode(', ', $data['value_2']);
    } else {
        $finalValue2Display[$month] = '';
    }
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
}


// Fetch pressure
$pressureJson = file_get_contents($pressureApiUrl);
if ($pressureJson === false) {
<<<<<<< HEAD
	error_log("Failed to fetch pressure data");
=======
    error_log("Failed to fetch pressure data");
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
}

// Fetch vitals
$json = file_get_contents($apiUrl);
if ($json === false) {
<<<<<<< HEAD
	die("Failed to fetch data from API");
=======
    die("Failed to fetch data from API");
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
}

$dataDecoded = json_decode($json, true);
if (!is_array($dataDecoded)) {
<<<<<<< HEAD
	die("Decoded data is not an array.");
=======
    die("Decoded data is not an array.");
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
}
$monthlyVitalsByMois = $dataDecoded['monthly_severity_17'] ?? array_fill(0, 37, '');
$pressureVitals = [];

$expectedKeys = ['BMI', 'Height', 'Systolic', 'Diastolic'];

if (isset($dataDecoded['pressure_bmi_height']) && is_array($dataDecoded['pressure_bmi_height'])) {
	foreach ($dataDecoded['pressure_bmi_height'] as $key => $value) {
		if (in_array($key, $expectedKeys)) {
			$pressureVitals[$key] = $value ?? null;
		}
	}
}


// Process vitals
$vitals = [];
$labResults = [];


if (isset($dataDecoded['vitals']) && is_array($dataDecoded['vitals'])) {
<<<<<<< HEAD
	foreach ($dataDecoded['vitals'] as $row) {
		if (!isset($row['vitael_id'], $row['vitael'])) {
			continue;
		}
=======
    foreach ($dataDecoded['vitals'] as $row) {
        if (!isset($row['vitael_id'], $row['vitael'])) {
            continue;
        }
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b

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
<<<<<<< HEAD
=======





// $monthlyVitals17 = array_fill(1, 12, '');

// if (isset($dataDecoded['vitals']) && is_array($dataDecoded['vitals'])) {
//     foreach ($dataDecoded['vitals'] as $row) {
//         if (!isset($row['vitael_id'], $row['vitael'], $row['value'], $row['date'])) {
//             continue;
//         }

//         if ((int)$row['vitael_id'] === 17) {
//             $month = (int)date('n', strtotime($row['date']));
//             $severityMap = [
//                 1 => 'Mild',
//                 2 => 'Moderate',
//                 3 => 'Severe'
//             ];
//             $severity = $severityMap[$row['value']] ?? $row['value'];
//             $monthlyVitals17[$month] = $severity;
//         }
//     }
// }

>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
// Process pressure
// Get monthly pressure directly from API result
$monthlyPressure = $dataDecoded['monthly_pressure'] ?? array_fill(0, 37, []);
if (!is_array($monthlyPressure)) {
    $monthlyPressure = array_fill(0, 37, []);
}






// Process lab results
$labResults = [];

if (isset($dataDecoded['lab_results']) && is_array($dataDecoded['lab_results'])) {
	foreach ($dataDecoded['lab_results'] as $lab) {
		$examId = (int)$lab['vitael_id'];

		// Skip if not within window
		// if (isset($lab['within_window']) && !$lab['within_window']) {
		// 	continue;
		// }

<<<<<<< HEAD
		// Skip if mois not set
		if (!isset($lab['mois'])) {
			continue;
		}

		$mois = (int)$lab['mois'];
=======
        // Skip if mois not set
        if (!isset($lab['mois'])) {
            continue;
        }

        $mois = (int)$lab['mois'];
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b

		if ($mois < 0 || $mois > 36 || $mois % 3 === 0) {
			error_log("⛔ Skipped mois: $mois (divisible by 3 or out of range)");
			continue;
		} else {
			error_log("✅ Accepted mois: $mois");
		}

<<<<<<< HEAD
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
=======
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
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
}
// trial
$flatLabResults = [];
$monthlyLabResults = array_fill(0, 37, []);  // Ensure all months are initialized

if (isset($dataDecoded['lab_results']) && is_array($dataDecoded['lab_results'])) {
    error_log("Lab results count: " . count($dataDecoded['lab_results']));

    foreach ($dataDecoded['lab_results'] as $index => $monthLabs) {
        if (!is_array($monthLabs)) continue;

        foreach ($monthLabs as $key => $result) {
            $mois = $index;

            if ($mois < 0 || $mois > 36) {
                error_log("⚠️ Invalid mois index $mois");
                continue;
            }

            // Because the data already comes in decoded format from the API, keys may be stringified
            $examKey = (string)$key;
            $value = $result;

            // ✅ Store into monthlyLabResults
            if (!isset($monthlyLabResults[$mois])) {
                $monthlyLabResults[$mois] = [];
            }
            $monthlyLabResults[$mois][$examKey] = $value;

            // ✅ Also update flatLabResults only once per key (for most recent/month priority)
            if (!isset($flatLabResults[$examKey])) {
                $flatLabResults[$examKey] = $value;
            }
        }
    }
} else {
    error_log("Lab results missing or not array.");
}





