<?php
// Include your database class
require_once  __DIR__ . '/../link2.php';

// Create a new Database connection
$database = new Database();
$pdo = $database->connect();

// Your second JSON array (members)
$members = [
    [
        "names" => "Nephtal Kwizera",
        "sex" => "Gabo",
        "insu_code" => "1197180005950080",
        "Y_O_B" => "1971",
        "eligibility" => "YEMEREWE KWIVUZA"
    ],
    [
        "names" => "Fanny Niyonizera",
        "sex" => "Gore",
        "insu_code" => "0",
        "Y_O_B" => "2000",
        "eligibility" => "YEMEREWE KWIVUZA"
    ],
    [
        "names" => "Félicite Mujawamungu",
        "sex" => "Gore",
        "insu_code" => "1195970003662155",
        "Y_O_B" => "1959",
        "eligibility" => "YEMEREWE KWIVUZA"
    ],
    [
        "names" => "Nepo Lucas Kane",
        "sex" => "Gabo",
        "insu_code" => "0",
        "Y_O_B" => "2022",
        "eligibility" => "YEMEREWE KWIVUZA"
    ],
    [
        "names" => "Ange Byukusenge",
        "sex" => "Gore",
        "insu_code" => "1199370075231093",
        "Y_O_B" => "1993",
        "eligibility" => "YEMEREWE KWIVUZA"
    ],
    [
        "names" => "Jeanpaul Murangira",
        "sex" => "Gabo",
        "insu_code" => "0",
        "Y_O_B" => "1997",
        "eligibility" => "YEMEREWE KWIVUZA"
    ],
    [
        "names" => "Briant Ishimwe",
        "sex" => "Gabo",
        "insu_code" => "0",
        "Y_O_B" => "2013",
        "eligibility" => "YEMEREWE KWIVUZA"
    ],
    [
        "names" => "Fabrice Izabayo",
        "sex" => "Gabo",
        "insu_code" => "0",
        "Y_O_B" => "2002",
        "eligibility" => "YEMEREWE KWIVUZA"
    ]
];

// Prepare the SQL Insert
$sql = "INSERT INTO eligible_members (names, sex, insu_code, Y_O_B, eligibility)
        VALUES (:names, :sex, :insu_code, :Y_O_B, :eligibility)";

$stmt = $pdo->prepare($sql);

// Insert each member
foreach ($members as $member) {
    $stmt->execute([
        ':names' => $member['names'],
        ':sex' => $member['sex'],
        ':insu_code' => $member['insu_code'],
        ':Y_O_B' => $member['Y_O_B'],
        ':eligibility' => $member['eligibility']
    ]);
}

echo "Members data inserted successfully!";
