<?php

require_once  __DIR__ . '/./service/ObservationHandler.php';

$data = [
    'id' => '0031f62d-0b71-46d1-9961-224996689000',
    'text' => [
        "status" => "generated",
        "div" => "<div>Observation for METHOD OF FAMILY PLANNING</div>"
    ],
    'status' => 'final',
    'category' => [
        "coding" => [
            [
                "system" => "http://terminology.hl7.org/CodeSystem/observation-category",
                "code" => "Question",
                "display" => "Question"
            ]
        ]
    ],
    'code' => [
        "coding" => [
            [
                "code" => "3ccfbd0e-26fe-102b-80cb-0017a47871b2",
                "display" => "METHOD OF FAMILY PLANNING"
            ]
        ]
    ],
    'subject' => [
        "reference" => "Patient/008a1413-ed1f-43c6-8233-9ce2ba2a9600",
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
            "value" => "230406-0004-7186"
        ],
        "display" => "UMUTESI Aline (TRACnet ID: 1576-696619)"
    ],
    'encounter' => [
        "reference" => "Encounter/002b8c67-f203-46eb-bc45-71fa5f019d00",
        "type" => "Encounter"
    ],
    'effectiveDateTime' => "2023-08-16T00:00:00+02:00",
    'issued' => "2023-08-18T11:15:10+02:00",
    'valueCodeableConcept' => [
        "coding" => [
            [
                "code" => "3cce7a20-26fe-102b-80cb-0017a47871b2",
                "display" => "CONDOMS"
            ]
        ]
    ]
];

// Create and upload the Observation
$observation = ObservationHandler::createObservation($data);
$response = ObservationHandler::uploadObservation($observation);

// Output the response
echo "HTTP Code: " . $response['httpCode'] . PHP_EOL;
echo "Response: " . $response['response'] . PHP_EOL;
