<?php
require_once __DIR__ . '/../models/ClientData.php';

class VitalSignsController
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function getVitalSigns($clientId, $date)
    {
        try {
            $model = new ClientData($this->db);

            $formattedDate = date('Y-m-d', strtotime($date));
            $month = date('m', strtotime($formattedDate));
            $year = date('Y', strtotime($formattedDate));

            $vitalsStmt = $model->getVitalSignsWithNames($clientId, $formattedDate);
            $vitals = $vitalsStmt->fetchAll(PDO::FETCH_ASSOC);

            $pressureStmt = $model->getVitalSignsPressureOnly($clientId, $month, $year);
            $pressureVitals = $pressureStmt->fetchAll(PDO::FETCH_ASSOC);

            $labs = $model->getLabResultsForClientWithWindow($clientId, $formattedDate);

            $allVitals = array_merge($vitals, $pressureVitals);

            // Monthly vitael_id = 17 severity
            $monthlyVitals17 = array_fill(1, 12, '');
            $severityMap = [1 => 'Mild', 2 => 'Moderate', 3 => 'Severe'];

            $v17Stmt = $model->getMonthlyVitalClassification($clientId, $year);
            $v17Data = $v17Stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($v17Data as $row) {
                if (!isset($row['value'], $row['date'])) continue;
                $m = (int)date('n', strtotime($row['date']));
                if (empty($monthlyVitals17[$m])) {
                    $monthlyVitals17[$m] = $severityMap[$row['value']] ?? $row['value'];
                }
            }

            return [
                'success' => true,
                'client_id' => $clientId,
                'date' => $formattedDate,
                'vitals' => $allVitals,
                'lab_results' => $labs,
                'monthly_severity_17' => $monthlyVitals17
            ];
        } catch (Exception $e) {
            error_log("Error fetching data: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred while fetching data.'
            ];
        }
    }
}
