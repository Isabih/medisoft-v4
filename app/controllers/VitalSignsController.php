<?php
require_once __DIR__ . '/../models/ClientData.php';

class VitalSignsController
{
	private $db;

	public function __construct($db)
	{
		$this->db = $db;
	}

	public function getVitalSignsByMois($clientId, $mois, $fallbackDate = null)
{
    try {
        $model = new ClientData($this->db);

        // fallback if mois is missing
        if (!$mois && $fallbackDate) {
            // Attempt to derive mois from date
            $dateObj = new DateTime($fallbackDate);
            $now = new DateTime();
            $mois = $now->diff($dateObj)->m + ($now->diff($dateObj)->y * 12);
        }

        // Fetch pressure BMI and height data
        $pressureBmiHeightStmt = $model->getVitalSignsPressureBmiHeight($clientId, $fallbackDate);
        $pressureBmiHeightRaw = $pressureBmiHeightStmt->fetchAll(PDO::FETCH_ASSOC);
        error_log("➡️ Pressure BMI Height count: " . count($pressureBmiHeightRaw));

        // Map to associative array keyed by lowercase name for easy access in view
        $pressureBmiHeight = [];
        foreach ($pressureBmiHeightRaw as $row) {
            if (isset($row['name'], $row['value'])) {
                $key = $row['name'];  // e.g., 'BMI' -> 'bmi'
                $pressureBmiHeight[$key] = $row['value'];
            }
        }

        // 1. General vitals (excluding BP)
        $vitalsStmt = $model->getVitalSignsWithNames($clientId, $fallbackDate);
        $vitals = $vitalsStmt->fetchAll(PDO::FETCH_ASSOC);

        // 2. BP and pressure vitals by mois
        $pressureStmt = $model->getVitalSignsPressureOnlyByMois($clientId, $mois);
        $pressureVitals = $pressureStmt->fetchAll(PDO::FETCH_ASSOC);

        // 3. Lab results with mois
        $labs = $model->getLabResultsForClientWithWindow($clientId, $fallbackDate);

        // 4. Monthly severity 17 vitals (optional)
        $v17Stmt = $model->getMonthlyVitalClassification($clientId);
        $v17Data = $v17Stmt->fetchAll(PDO::FETCH_ASSOC);

        $severityMap = [1 => 'Mild', 2 => 'Moderate', 3 => 'Severe'];
        $monthlyVitalsByMois = array_fill(0, 37, '');

        foreach ($v17Data as $row) {
            if (!isset($row['value'], $row['mois'])) continue;

            $moisIndex = (int)$row['mois'];
            $monthlyVitalsByMois[$moisIndex] = $severityMap[$row['value']] ?? $row['value'];
        }

        // Merge vitals and pressureVitals arrays (both are arrays of assoc arrays)
        // Convert both to associative by vitael keys or IDs (if needed)
        // For now, just merging by simple array_merge (you may want to deduplicate if needed)
        $mergedVitals = array_merge($vitals, $pressureVitals);

        return [
            'success' => true,
            'client_id' => $clientId,
            'mois' => $mois,
            'pressure_bmi_height' => $pressureBmiHeight,   // <- pass clean mapped array here
            'vitals' => $mergedVitals,
            'lab_results' => $labs,
            'monthly_severity_17' => $monthlyVitalsByMois
        ];
    } catch (Exception $e) {
        error_log("❌ Exception in getVitalSignsByMois: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'An error occurred while fetching data by mois.'
        ];
    }
}


	public function getTTTByMois($clientId, $mois = null, $fallbackDate = null)
	{
		try {
			$model = new ClientData($this->db);

			// Derive mois from date if not explicitly provided
			if ($mois === null && $fallbackDate) {
				$dateObj = new DateTime($fallbackDate);
				$enrollment = new DateTime('2020-01-01'); // Replace if dynamic
				$mois = $dateObj->diff($enrollment)->m + ($dateObj->diff($enrollment)->y * 12);
			}

			// Initialize structure with 37 empty strings for each disease
			$finalMonthlyTTT = [
				'asthma' => array_fill(0, 37, ''),
				'diabete' => array_fill(0, 37, ''),
				'heart_failure' => array_fill(0, 37, ''),
				'hypertension' => array_fill(0, 37, '')
			];

			// Fetch data from model
			$data = $model->getTTTWithProductsByMois($clientId);

			foreach ($data as $row) {
				if (!isset($row['mois'], $row['value'])) {
					continue;
				}

				$moisIndex = (int)$row['mois'];
				$value = trim($row['value']);

				switch ((int)$value) {
					case 1:
						$finalMonthlyTTT['asthma'][$moisIndex] = $value;
						break;
					case 2:
						$finalMonthlyTTT['diabete'][$moisIndex] = $value;
						break;
					case 3:
						$finalMonthlyTTT['heart_failure'][$moisIndex] = $value;
						break;
					case 4:
						$finalMonthlyTTT['hypertension'][$moisIndex] = $value;
						break;
					default:
						// If value is text like "1A", "1B", handle appropriately
						if (str_starts_with($value, '1')) {
							$finalMonthlyTTT['asthma'][$moisIndex] = $value;
						} elseif (str_starts_with($value, '2')) {
							$finalMonthlyTTT['diabete'][$moisIndex] = $value;
						} elseif (str_starts_with($value, '3')) {
							$finalMonthlyTTT['heart_failure'][$moisIndex] = $value;
						} elseif (str_starts_with($value, '4')) {
							$finalMonthlyTTT['hypertension'][$moisIndex] = $value;
						}
				}
			}

			return [
				'success' => true,
				'client_id' => $clientId,
				'mois' => $mois,
				'monthly_ttt' => $finalMonthlyTTT
			];
		} catch (Exception $e) {
			error_log("❌ getTTTByMois Error: " . $e->getMessage());
			return [
				'success' => false,
				'message' => 'Failed to fetch TTT by mois'
			];
		}
	}


}
