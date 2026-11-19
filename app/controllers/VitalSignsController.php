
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

            // Derive mois if not provided
            if (!$mois && $fallbackDate) {
                $dateObj = new DateTime($fallbackDate);
                $now = new DateTime();
                $mois = $now->diff($dateObj)->m + ($now->diff($dateObj)->y * 12);
            }

            // 1. Flat vitals: Pressure, BMI, Height
            $pressureBmiHeightStmt = $model->getVitalSignsPressureBmiHeight($clientId, $fallbackDate);
            $pressureBmiHeightRaw = $pressureBmiHeightStmt->fetchAll(PDO::FETCH_ASSOC);
            $pressureBmiHeight = [];
            foreach ($pressureBmiHeightRaw as $row) {
                if (isset($row['name'], $row['value'])) {
                    $pressureBmiHeight[$row['name']] = $row['value'];
                }
            }

            // 2. General vitals
            $vitalsStmt = $model->getVitalSignsWithNames($clientId, $fallbackDate);
            $vitals = $vitalsStmt->fetchAll(PDO::FETCH_ASSOC);

            // 3. Pressure readings per mois
            $pressureStmt = $model->getVitalSignsPressureOnlyAllMois($clientId);
            $pressureVitals = $pressureStmt->fetchAll(PDO::FETCH_ASSOC);
            $monthlyPressure = array_fill(0, 37, []);

            foreach ($pressureVitals as $row) {
                if (!isset($row['mois'], $row['vitael_id'], $row['value'])) continue;
                $moisIndex = (int)$row['mois'];
                $vitaelId = (int)$row['vitael_id'];
                $value = $row['value'];

                switch ($vitaelId) {
                    case 19:
                        $monthlyPressure[$moisIndex]['diagnosis_value'] = (int)$value;
                        break;
                    case 11:
                        $monthlyPressure[$moisIndex]['systolic'] = (int)$value;
                        break;
                    case 12:
                        $monthlyPressure[$moisIndex]['diastolic'] = (int)$value;
                        break;
                }
            }

            // 4. Lab results: flat + per mois (grouped by diagnosis_type if available)
            $labsRaw = $model->getLabResultsForClientWithWindow($clientId, $fallbackDate);
            $flatLabResults = [];
            $monthlyLabResults = array_fill(0, 37, []);

            foreach ($labsRaw as $lab) {
                if (!isset($lab['pos_neg_result'])) continue;
                if (!isset($lab['exam_id']) && !isset($lab['exam_name'])) continue;

                $examId = isset($lab['exam_id']) ? (string)$lab['exam_id'] : null;
                $examName = isset($lab['exam_name']) ? strtolower(trim($lab['exam_name'])) : null;
                $moisIndex = isset($lab['mois']) ? (int)$lab['mois'] : 0;

                if ($moisIndex < 0 || $moisIndex > 36) continue;

                // Determine result
                if ((int)$lab['pos_neg_result'] === 2 && isset($lab['comment'])) {
                    $result = is_array($lab['comment']) ? implode(', ', $lab['comment']) : $lab['comment'];
                } else {
                    $result = match ((int)$lab['pos_neg_result']) {
                        1 => 'Positive',
                        3 => 'Negative',
                        4 => 'Not Done',
                        default => 'Unknown'
                    };
                }

                // Flat lab results (first seen wins)
                if ($examId && !isset($flatLabResults[$examId])) {
                    $flatLabResults[$examId] = $result;
                }
                if ($examName && !isset($flatLabResults[$examName])) {
                    $flatLabResults[$examName] = $result;
                }

                // Monthly grouped by diagnosis_type
                $diagnosisType = $lab['diagnosis_type'] ?? null;

                if ($diagnosisType) {
                    if (!isset($monthlyLabResults[$moisIndex][$diagnosisType])) {
                        $monthlyLabResults[$moisIndex][$diagnosisType] = [];
                    }

                    if ($examId) {
                        $monthlyLabResults[$moisIndex][$diagnosisType][$examId] = $result;
                    }
                    if ($examName) {
                        $monthlyLabResults[$moisIndex][$diagnosisType][$examName] = $result;
                    }
                } else {
                    if ($examId && !isset($monthlyLabResults[$moisIndex][$examId])) {
                        $monthlyLabResults[$moisIndex][$examId] = $result;
                    }
                    if ($examName && !isset($monthlyLabResults[$moisIndex][$examName])) {
                        $monthlyLabResults[$moisIndex][$examName] = $result;
                    }
                }

                // Optional debug
                if ($moisIndex === 12) {
                    error_log("🧪 mois=12 storing lab result: diagnosis=$diagnosisType, id=$examId, name=$examName, result=$result");
                }
            }

            // 5. Monthly severity classification (vital ID 17)
            $v17Stmt = $model->getMonthlyVitalClassification($clientId);
            $v17Data = $v17Stmt->fetchAll(PDO::FETCH_ASSOC);
            $severityMap = [1 => 'Mild', 2 => 'Moderate', 3 => 'Severe'];
            $monthlyVitalsByMois = array_fill(0, 37, '');

            foreach ($v17Data as $row) {
                if (!isset($row['value'], $row['mois'])) continue;
                $moisIndex = (int)$row['mois'];
                $monthlyVitalsByMois[$moisIndex] = $severityMap[$row['value']] ?? $row['value'];
            }

            // Merge raw vitals
            $mergedVitals = array_merge($vitals, $pressureVitals);

            return [
                'success' => true,
                'client_id' => $clientId,
                'mois' => $mois,
                'pressure_bmi_height' => $pressureBmiHeight,
                'vitals' => $mergedVitals,
                'lab_results' => $monthlyLabResults,
                'flat_lab_results' => $flatLabResults,
                'monthly_severity_17' => $monthlyVitalsByMois,
                'monthly_pressure' => $monthlyPressure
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
