<?php
header('Content-Type: application/json');

echo json_encode([
    "status" => "ok",
    "data" => [
        "documentType" => "NID",
        "documentNumber" => "1197180054386097",
        "issueNumber" => "1",
        "dateOfIssue" => "18/09/2008",
        "dateOfExpiry" => "18/09/2107",
        "placeOfIssue" => "Musenyi / Bugesera",
        "applicationNumber" => "02057556",
        "nid" => "1197180054386097",
        "upi" => "250210-0022-1579",
        "surName" => "SIBOMANA",
        "postNames" => "Cyprien",
        "fatherName" => "Zirabaruta",
        "motherName" => "Kampirwa",
        "sex" => "MALE",
        "dateOfBirth" => "01/01/1971",
        "placeOfBirth" => "Bugesera",
        "domicileCountry" => "Rwanda",
        "domicileDistrict" => "Bugesera",
        "domicileSector" => "Musenyi",
        "domicileCell" => "Gicaca",
        "domicileVillage" => "Cyarubazi",
        "maritalStatus" => "MARRIED",
        "spouse" => "Nyirangiruwonsanga",
        "photo" => "/users/NID_1197180054386097.jpg",
        "nationality" => "RW",
        "fosaid" => "0023"
    ]
]);
