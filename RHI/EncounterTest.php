<?php

require_once  __DIR__ . '/./pojo/Encounter.php';
require_once  __DIR__ . '/./service/EncounterHandler.php';

// Instantiate and populate POJO
$encounter = new Encounter();
$encounter->setResourceType("Encounter");
$encounter->setId("8503eedf-39ee-42a7-b07b-895065f18116");
$encounter->setMeta([
    "tag" => [
        [
            "system" => "http://fhir.openmrs.org/ext/encounter-tag",
            "code" => "encounter",
            "display" => "Encounter"
        ]
    ]
]);
$encounter->setText([
    "status" => "generated",
    "div" => "<div>Sample HTML</div>"
]);
$encounter->setStatus("unknown");
$encounter->setClass([
    "system" => "http://terminology.hl7.org/CodeSystem/v3-ActCode",
    "code" => "AMB"
]);
$encounter->setType([
    [
        "coding" => [
            [
                "system" => "http://fhir.openmrs.org/code-system/encounter-type",
                "code" => "38a350d1-ef63-4bc0-80d7-391f56b22682",
                "display" => "LAB TEST"
            ]
        ]
    ]
]);
$encounter->setSubject([
    "reference" => "Patient/27a6eda0-6b91-44c3-9de4-69aeeeca309b",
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
        "value" => "230406-0004-7186" // Valid UPID
    ],
    "display" => "John Doe"
]);


$encounter->setParticipant([
    [
        "individual" => [
            "reference" => "Practitioner/023ac1b3-380f-11ed-b0b2-f4ee080088ec",
            "type" => "Practitioner",
            "display" => "Dan Finn"
        ]
    ]
]);
$encounter->setPeriod([
    "start" => "2023-10-10T11:05:04+02:00"
]);
$encounter->setLocation([
    [
        "location" => [
            "reference" => "Location/1163f2b9-08b0-4333-8e60-6a6fadc91f4f",
            "type" => "Location",
            "display" => "Cor-Unum"
        ]
    ]
]);

// Process and upload encounter
$response = EncounterHandler::processAndUploadEncounter($encounter);

// Output server response
echo "HTTP Code: " . $response['httpCode'] . PHP_EOL;
echo "Response: " . $response['response'] . PHP_EOL;
