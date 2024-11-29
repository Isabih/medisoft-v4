<?php
include '../link.php';

try {
    $clientId = 7614;
    // $clientId = isset($_GET['client_id']) ? $_GET['client_id'] : null;
    if (!$clientId) {
        throw new Exception("Client ID is required");
    }

    // Call each procedure and fetch data
    $data = [];

    // Get Acts (Exams or Lab Tests)
    $stmt = $dbh->prepare("CALL GetActs()");
    $stmt->execute();
    $data['acts'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get Lab Results
    $stmt = $dbh->prepare("CALL GetLabResults(:client_id)");
    $stmt->bindParam(':client_id', $clientId, PDO::PARAM_INT);
    $stmt->execute();
    $data['lab_results'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get Diagnostics
    $stmt = $dbh->prepare("CALL GetDiagnostics(:client_id)");
    $stmt->bindParam(':client_id', $clientId, PDO::PARAM_INT);
    $stmt->execute();
    $data['diagnostics'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get Orders
    $stmt = $dbh->prepare("CALL GetOrders(:client_id)");
    $stmt->bindParam(':client_id', $clientId, PDO::PARAM_INT);
    $stmt->execute();
    $data['orders'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get Evaluations
    $stmt = $dbh->prepare("CALL GetEvaluations(:client_id)");
    $stmt->bindParam(':client_id', $clientId, PDO::PARAM_INT);
    $stmt->execute();
    $data['evaluations'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Build Encounter JSON
    $encounterJson = [
        "resourceType" => "Encounter",
        "id" => uniqid(),
        "meta" => [
            "tag" => [
                [
                    "system" => "http://fhir.openmrs.org/ext/encounter-tag",
                    "code" => "encounter",
                    "display" => "Encounter"
                ]
            ]
        ],
        "text" => [
            "status" => "generated",
            "div" => "<div>Encounter details generated dynamically</div>"
        ],
        "status" => "unknown",
        "type" => [
            [
                "coding" => [
                    [
                        "system" => "http://fhir.openmrs.org/code-system/encounter-type",
                        "code" => "test-encounter-type",
                        "display" => "General Encounter"
                    ]
                ]
            ]
        ],
        "subject" => [
            "reference" => "Patient/" . $clientId,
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
                "value" => $clientId
            ],
            "display" => "Patient Encounter"
        ],
        "contained" => [
            "acts" => $data['acts'],
            "lab_results" => $data['lab_results'],
            "diagnostics" => $data['diagnostics'],
            "orders" => $data['orders'],
            "evaluations" => $data['evaluations']
        ],
        "period" => [
            "start" => date('Y-m-d\TH:i:sO')
        ]
    ];

    // Convert to JSON
    $encounterJson = json_encode($encounterJson, JSON_PRETTY_PRINT);

    // Upload Encounter JSON to API
    $url = "http://197.243.24.138:5001/clientregistry/Encounter";
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Accept: application/json'
    ]);
    curl_setopt($ch, CURLOPT_USERPWD, "medisoft:medisoft@hie2024");
    curl_setopt($ch, CURLOPT_POSTFIELDS, $encounterJson);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode == 201) {
        echo "<p>Encounter successfully registered!</p>";
    } else {
        echo "<p>Failed to register encounter. HTTP Status Code: $httpCode</p>";
        echo "<pre>$response</pre>";
    }
} catch (Exception $e) {
    // Return error as JSON
    header('Content-Type: application/json');
    echo json_encode(["error" => $e->getMessage()], JSON_PRETTY_PRINT);
}