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

            // Extract month and year for pressure reading
            $month = date('m', strtotime($date));
            $year = date('Y', strtotime($date));

            // Fetch non-pressure vitals for specific date
            $vitalsStmt = $model->getVitalSignsWithNames($clientId, $date);
            $vitals = $vitalsStmt->fetchAll(PDO::FETCH_ASSOC);

            // Fetch pressure (vitael_id 11, 12) for the month
            $pressureStmt = $model->getVitalSignsPressureOnly($clientId, $month, $year);
            $pressureVitals = $pressureStmt->fetchAll(PDO::FETCH_ASSOC);

            // Fetch lab results for the date
            $labStmt = $model->getLabResultsForClient($clientId, $date);
            $labs = $labStmt->fetchAll(PDO::FETCH_ASSOC);

            // Combine vitals: daily + pressure
            $allVitals = array_merge($vitals, $pressureVitals);

            $response = [
                'success' => true,
                'client_id' => $clientId,
                'date' => $date,
                'vitals' => $allVitals,
                'lab_results' => $labs
            ];

            error_log("Vitals: " . print_r($allVitals, true));
            error_log("Lab Results: " . print_r($labs, true));

            header('Content-Type: application/json');
            echo json_encode($response);
        } catch (PDOException $e) {
            error_log("Error fetching data: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Database error'
            ]);
        }
    }
}
