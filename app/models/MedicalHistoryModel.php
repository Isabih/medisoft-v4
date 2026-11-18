<?php
class MedicalHistoryModel
{
    private $conn;

    public function __construct($dbConnection)
    {
        $this->conn = $dbConnection;
    }

    /**
     * Get all medical history records for a patient
     */
    public function getByPatientId($patient_id)
    {
        if (!$patient_id) {
            return [
                "status" => "error",
                "message" => "Patient ID is required",
                "count" => 0,
                "data" => []
            ];
        }

        try {
            $stmt = $this->conn->prepare("
                SELECT *
                FROM medical_history
                WHERE patient_id = :patient_id
                ORDER BY id DESC
            ");
            $stmt->execute([':patient_id' => $patient_id]);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return [
                "status" => "success",
                "count" => count($results),
                "data" => $results
            ];

        } catch (Exception $e) {
            return [
                "status" => "error",
                "message" => $e->getMessage(),
                "count" => 0,
                "data" => []
            ];
        }
    }
}
