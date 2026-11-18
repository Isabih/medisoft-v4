<?php

require_once  __DIR__ . '/./service/ServiceRequestHandler.php';

$data = [
    'id' => '1310d842-bdde-4c38-9fe6-d80b5e7215c0',
    'status' => 'active',
    'code' => [
        "coding" => [
            [
                "code" => "3ccc7158-26fe-102b-80cb-0017a47871b2",
                "display" => "HEMOGLOBIN"
            ],
            [
                "system" => "http://loinc.org",
                "code" => "718-7",
                "display" => "HEMOGLOBIN"
            ]
        ]
    ],
    'subject' => [
        "reference" => "Patient/a9b7e264-f4fa-4b8d-9578-eb0a29418b3e",
        "type" => "Patient",
        "identifier" => [
            "type" => [
                "coding" => [
                    [
                        "code" => "UPID",
                        "display" => "UPID"
                    ]
                ]
            ],
            "value" => "230406-0004-7186"
        ],
        "display" => "T lab (Primary Care ID Type: 3460001P-J)"
    ],
    'encounter' => [
        "reference" => "Encounter/8919a42b-e370-4a9b-afba-40ee66e25701",
        "type" => "Encounter"
    ],
    'occurrencePeriod' => [
        "start" => "2023-07-06T15:55:18+02:00"
    ],
    'requester' => [
        "reference" => "Practitioner/prov7390-5c60-11e1-b40d-bc305be7bdd2",
        "type" => "Practitioner",
        "identifier" => [
            "value" => "102"
        ],
        "display" => "Super User (Identifier: 102)"
    ]
];

// Create and upload the ServiceRequest
$serviceRequest = ServiceRequestHandler::createServiceRequest($data);
$response = ServiceRequestHandler::uploadServiceRequest($serviceRequest);

// Output response
echo "HTTP Code: " . $response['httpCode'] . PHP_EOL;
echo "Response: " . $response['response'] . PHP_EOL;
