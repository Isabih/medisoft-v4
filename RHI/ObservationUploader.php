<?php

require_once  __DIR__ . '/./service/ObservationHandler.php';
require_once  __DIR__ . '/../link.php';

class ObservationUploader
{
    private $dbConnection;

    public function __construct($dbConnection)
    {
        $this->dbConnection = $dbConnection;
    }

    public function uploadObservations($clientId)
    {
        $query = "CALL GetItemDetailsObservationWithEncounters(?)";
        $stmt = $this->dbConnection->prepare($query);
        $stmt->bind_param("i", $clientId);
        $stmt->execute();

        $result = $stmt->get_result();
        $successCount = 0;
        $failures = [];

        while ($row = $result->fetch_assoc()) {
            try {
                $observation = $this->mapRowToObservation($row);
                $response = ObservationHandler::uploadObservation($observation);

                if ($response['httpCode'] === 201) {
                    $successCount++;
                } else {
                    $failures[] = ['row' => $row, 'response' => $response['response']];
                }
            } catch (Exception $e) {
                $failures[] = ['row' => $row, 'error' => $e->getMessage()];
            }
        }

        $stmt->close();
        return ['successCount' => $successCount, 'failures' => $failures];
    }

    private function mapRowToObservation($row)
    {
        return ObservationHandler::createObservation([
            'id' => uniqid(),
            'status' => 'final',
            'category' => [
                ["coding" => [["code" => 'Question', "display" => 'Observation']]]
            ],
            'code' => [
                "coding" => [["code" => $row['item_code'], "display" => $row['item_description']]]
            ],
            'subject' => [
                "reference" => "Patient/" . $row['upid'],
                "type" => "Patient",
                "display" => "Patient with UPID: " . $row['upid']
            ],
            'encounter' => [
                "reference" => "Encounter/" . $row['encounter_encount_id'],
                "type" => "Encounter"
            ],
            'effectiveDateTime' => date('c', strtotime($row['item_date'])),
            'valueCodeableConcept' => [
                "coding" => [["code" => uniqid(), "display" => 'Generated Value']]
            ]
        ]);
    }
}
