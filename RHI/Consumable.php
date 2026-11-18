<?php

require_once  __DIR__ . '/./service/MedicationRequestHandler.php';
require_once  __DIR__ . '/../link.php'; // Include the database connection

class ConsumableUploader
{
    private $dbConnection;

    public function __construct($dbConnection)
    {
        $this->dbConnection = $dbConnection;
    }

    public function uploadConsumables($clientId)
    {
        // Step 1: Execute the stored procedure
        $query = "CALL GetItemDetailsConsumablesWithEncounters(?)";
        $stmt = $this->dbConnection->prepare($query);
        $stmt->bind_param("i", $clientId);
        $stmt->execute();

        // Step 2: Process the results
        $result = $stmt->get_result();
        $successCount = 0;
        $failures = [];

        while ($row = $result->fetch_assoc()) {
            try {
                // Map the row to a MedicationRequest
                $medicationRequest = $this->mapRowToMedicationRequest($row);

                // Step 3: Upload the MedicationRequest
                $response = MedicationRequestHandler::uploadMedicationRequest($medicationRequest);

                // Check the response status
                if ($response['httpCode'] === 201) {
                    $successCount++;
                } else {
                    $failures[] = [
                        'row' => $row,
                        'response' => $response['response']
                    ];
                }
            } catch (Exception $e) {
                $failures[] = [
                    'row' => $row,
                    'error' => $e->getMessage()
                ];
            }
        }

        $stmt->close();

        // Step 4: Return a summary of the upload process
        return [
            'successCount' => $successCount,
            'failures' => $failures
        ];
    }

    private function mapRowToMedicationRequest($row)
    {
        // Map the database row to a MedicationRequest object
        $data = [
            'id' => uniqid(),
            'status' => 'active',
            'medicationReference' => [
                "reference" => "Medication/" . $row['item_code'],
                "type" => "Medication",
                "display" => $row['item_description']
            ],
            'subject' => [
                "reference" => "Patient/" . $row['upid'],
                "type" => "Patient",
                "identifier" => [
                    "type" => [
                        "coding" => [
                            [
                                "code" => "UPID",
                                "display" => "Unique Patient Identifier"
                            ]
                        ]
                    ],
                    "value" => $row['upid']
                ],
                "display" => "Patient linked with UPID: " . $row['upid']
            ],
            'encounter' => [
                "reference" => "Encounter/" . $row['encounter_encount_id'],
                "type" => "Encounter"
            ],
            'authoredOn' => date('c', strtotime($row['item_date'])),
            'requester' => [
                "reference" => "Practitioner/" . uniqid(),
                "type" => "Practitioner",
                "display" => "Auto-generated Practitioner"
            ],
            'dosageInstruction' => []
        ];

        return MedicationRequestHandler::createMedicationRequest($data);
    }
}
