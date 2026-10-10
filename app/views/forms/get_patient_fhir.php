<?php
header('Content-Type: application/json');

echo json_encode([
  "resourceType" => "Bundle",
  "type" => "searchset",
  "total" => 1,
  "entry" => [
    [
      "resource" => [
        "resourceType" => "Patient",
        "id" => "250210-0022-1579",
        "identifier" => [
          ["system" => "NID", "value" => "1197180054386097"],
          ["system" => "UPI", "value" => "250210-0022-1579"]
        ],
        "name" => [
          [
            "family" => "SIBOMANA",
            "given" => ["Cyprien"]
          ]
        ],
        "telecom" => [
          [
            "system" => "phone",
            "value" => "0781111111",
            "use" => "mobile"
          ]
        ],
        "gender" => "male",
        "address" => [
          [
            "district" => "Ngororero",
            "state" => "Western Province",
            "country" => "Rwanda"
          ]
        ]
      ]
    ]
  ]
]);
