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

            $vitalsStmt = $model->getVitalSignsWithNames($clientId, $date);
            $labStmt = $model->getLabResultsForClient($clientId, $date);

            $vitals = $vitalsStmt->fetchAll(PDO::FETCH_ASSOC);
            $labs = $labStmt->fetchAll(PDO::FETCH_ASSOC);

            $response = [
                'success' => true,
                'client_id' => $clientId,
                'date' => $date,
                'vitals' => $vitals,
                'lab_results' => $labs
            ];

            error_log("Vitals: " . print_r($vitals, true));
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