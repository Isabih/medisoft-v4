<?php

require_once  __DIR__ . '/./service/ServiceRequestHandler.php';
require_once  __DIR__ . '/../link.php';

class HospitalizationUploader
{
    private $dbConnection;
    public $clientId = 6;
    public function __construct($dbConnection)
    {
        $this->dbConnection = $dbConnection;
    }

    public function uploadHospitalizations($clientId)
    {
        $query = "CALL GetItemDetailshospitalisationsByClient(?)";
        $stmt = $this->dbConnection->prepare($query);
        $stmt->bind_param("i", $clientId);
        $stmt->execute();

        $result = $stmt->get_result();
        $successCount = 0;
        $failures = [];

        while ($row = $result->fetch_assoc()) {
            try {
                $serviceRequest = $this->mapRowToServiceRequest($row);
                $response = ServiceRequestHandler::uploadServiceRequest($serviceRequest);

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

    private function mapRowToServiceRequest($row)
    {
        return ServiceRequestHandler::createServiceRequest([
            'id' => uniqid(),
            'status' => 'active',
            'intent' => 'order',
            'code' => [
                "coding" => [
                    ["code" => $row['item_code'], "display" => $row['item_description']]
                ]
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
            'occurrencePeriod' => [
                "start" => date('c', strtotime($row['item_date']))
            ]
        ]);
    }
}
