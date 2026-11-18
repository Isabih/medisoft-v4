<?php

require_once  __DIR__ . '/./service/MedicationRequestHandler.php';

// Example dynamic data
$data = [
    'id' => '0046f486-7876-44db-b6a3-f2964775ba00',
    'status' => 'active',
    'medicationReference' => [
        "reference" => "Medication/00920fe1-13e2-4e87-9149-3b20985c5c00",
        "type" => "Medication",
        "display" => "ATV/r (300mg/100mg)"
    ],
    'subject' => [
        "reference" => "Patient/007ecaf9-b780-4e84-994c-4aeebc1b8100",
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
            "value" => "230406-0004-7186" // Valid UPID
        ],
        "display" => "BUSHEKYE ROBINAH (TRACnet ID: 1576-696628)"
    ],
    'encounter' => [
        "reference" => "Encounter/0082ccd5-f84c-4f8e-bd1f-aa4342493700",
        "type" => "Encounter"
    ],
    'authoredOn' => "2021-05-20T00:00:00+02:00",
    'requester' => [
        "reference" => "Practitioner/00b65782-0fa9-11eb-96bf-d4ae52c62400",
        "type" => "Practitioner",
        "display" => "Leon Fidele Hakizimana (Identifier: 37-2)"
    ],
    'dosageInstruction' => [
        [
            "asNeededBoolean" => false
        ]
    ]
];


// Create and upload MedicationRequest
$medicationRequest = MedicationRequestHandler::createMedicationRequest($data);
$response = MedicationRequestHandler::uploadMedicationRequest($medicationRequest);

// Output response
echo "HTTP Code: " . $response['httpCode'] . PHP_EOL;
echo "Response: " . $response['response'] . PHP_EOL;
