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

            // Normalize date input
            $formattedDate = date('Y-m-d', strtotime($date));
            $month = date('m', strtotime($formattedDate));
            $year = date('Y', strtotime($formattedDate));

            // Fetch vital signs
            $vitalsStmt = $model->getVitalSignsWithNames($clientId, $formattedDate);
            $vitals = $vitalsStmt->fetchAll(PDO::FETCH_ASSOC);

            $pressureStmt = $model->getVitalSignsPressureOnly($clientId, $month, $year);
            $pressureVitals = $pressureStmt->fetchAll(PDO::FETCH_ASSOC);

            // Fetch lab results with 3/6 month window validation
            $labs = $model->getLabResultsForClientWithWindow($clientId, $formattedDate);

            // Merge vital signs
            $allVitals = array_merge($vitals, $pressureVitals);

            // Build response
            $response = [
                'success' => true,
                'client_id' => $clientId,
                'date' => $formattedDate,
                'vitals' => $allVitals,
                'lab_results' => $labs
            ];

            // Log for debugging
            error_log("Vitals: " . print_r($allVitals, true));
            error_log("Lab Results: " . print_r($labs, true));

            // Output response
            header('Content-Type: application/json');
            echo json_encode($response);
        } catch (Exception $e) {
            error_log("Error fetching data: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'An error occurred while fetching data.'
            ]);
        }
    }
}