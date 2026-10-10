<?php

require_once  __DIR__ . '/./service/EncounterHandler.php';
require_once  __DIR__ . '/../link.php';

class EncounterUploader
{
    private $dbConnection;

    public function __construct($dbConnection)
    {
        $this->dbConnection = $dbConnection;
    }

    public function uploadEncounters()
    {
        $query = "CALL GetEncounterDetailsID()";
        $stmt = $this->dbConnection->prepare($query);
        $stmt->execute();

        $result = $stmt->get_result();
        $successCount = 0;
        $failures = [];

        while ($row = $result->fetch_assoc()) {
            try {
                $encounter = $this->mapRowToEncounter($row);
                $response = EncounterHandler::uploadEncounter($encounter);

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

    private function mapRowToEncounter($row)
    {
        return EncounterHandler::createEncounter([
            'id' => uniqid(),
            'status' => 'finished',
            'class' => [
                "system" => "http://terminology.hl7.org/CodeSystem/v3-ActCode",
                "code" => "AMB"
            ],
            'subject' => [
                "reference" => "Patient/" . $row['encounter_upid'],
                "type" => "Patient",
                "display" => "Patient with UPID: " . $row['encounter_upid']
            ],
            'period' => [
                "start" => date('c', strtotime($row['encounter_date']))
            ]
        ]);
    }
}
