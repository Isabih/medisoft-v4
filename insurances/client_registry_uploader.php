<?php
include '../link.php';

try {

  // $input_upid = isset($_GET['upid']) ? $_GET['upid'] : null;
  $input_upid ="241122-0022-5462";
  if (!$input_upid) {
    throw new Exception("UPID is required");
  }

  // Call stored procedure
  $stmt = $dbh->prepare("CALL GetClientUpidDataByUpid(:upid)");
  $stmt->bindParam(':upid', $input_upid, PDO::PARAM_STR);
  $stmt->execute();

  $data = $stmt->fetch(PDO::FETCH_ASSOC);

  if (!$data) {
    throw new Exception("No data found for the provided UPID");
  }

  // Convert data into the desired JSON format
  $jsonData = [
    "resourceType" => "Patient",
    "age" => (int)$data['age'],
    "name" => [
      [
        "given" => $data['full_names'], // Full name is used as "given"
        "family" => $data['full_names'] // Full name also serves as family (adjust if necessary)
      ]
    ],
    "gender" => strtolower($data['gender']),
    "id" => $data['UPID'],
    "telecom" => [
      "system" => "phone",
      "use" => "mobile",
      "value" => $data['phone']
    ],
    "address" => [
      [
        "country" => $data['country'],
        "state" => $data['state'],
        "district" => $data['district'],
        "line" => $data['line'],
        "city" => "", // Adjust or set based on additional information if necessary
        "text" => null,
        "postalCode" => null,
        "type" => "physical"
      ]
    ],
    "identifier" => [
      [
        "system" => "NID",
        "value" => $data['nid']
      ],
      [
        "system" => "UPI",
        "value" => $data['UPID']
      ]
    ],
    "birthDate" => $data['birthdate']
  ];

  // Return JSON response
  header('Content-Type: application/json');
  echo json_encode($jsonData, JSON_PRETTY_PRINT);
} catch (Exception $e) {
  // Return error as JSON
  header('Content-Type: application/json');
  echo json_encode(["error" => $e->getMessage()], JSON_PRETTY_PRINT);
}
