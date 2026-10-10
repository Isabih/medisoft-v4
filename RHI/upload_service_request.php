<?php
require_once  __DIR__ . '/./service/ServiceRequestHandler.php';

$data = [
    "id" => "1310d842-bdde-4c38-9fe6-d80b5e7215c0",
    "text" => [
        "status" => "generated",
        "div" => "<div xmlns=\"http://www.w3.org/1999/xhtml\">...</div>"
    ],
    "status" => "active",
    "intent" => "order",
    "code" => [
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
    "subject" => [
        "reference" => "Patient/a9b7e264-f4fa-4b8d-9578-eb0a29418b3e",
        "type" => "Patient",
        "identifier" => [
            "value" => "230706-0346-2265"
        ]
    ],
    "encounter" => [
        "reference" => "Encounter/8919a42b-e370-4a9b-afba-40ee66e25701"
    ],
    "occurrencePeriod" => [
        "start" => "2023-07-06T15:55:18+02:00"
    ],
    "requester" => [
        "reference" => "Practitioner/prov7390-5c60-11e1-b40d-bc305be7bdd2",
        "type" => "Practitioner",
        "identifier" => [
            "value" => "102"
        ],
        "display" => "Super User (Identifier: 102)"
    ]
];

$serviceRequest = ServiceRequestHandler::createServiceRequest($data);
$response = ServiceRequestHandler::uploadServiceRequest($serviceRequest);

echo "<pre>";
print_r($response);
echo "</pre>";
