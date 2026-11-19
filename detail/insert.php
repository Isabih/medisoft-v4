<?php
// Include your database class
require_once  __DIR__ . '/../link2.php';

// Create a new Database connection
$database = new Database();
$pdo = $database->connect();

// Your first JSON array (families)
$families = [
  [
    "id" => "1197180005950080",
    "eligibility" => "ELIGIBLE",
    "amount_to_pay" => "24,000 RWF",
    "number_of_members" => "8",
    "paid" => "24,000 RWF",
    "paid_percent" => "100%",
    "fam_reg_date" => "2022-03-12"
  ]
];

// Prepare the SQL Insert
$sql = "INSERT INTO eligible_families (id, eligibility, amount_to_pay, number_of_members, paid, paid_percent, fam_reg_date)
        VALUES (:id, :eligibility, :amount_to_pay, :number_of_members, :paid, :paid_percent, :fam_reg_date)";

$stmt = $pdo->prepare($sql);

// Insert each family
foreach ($families as $family) {
  $stmt->execute([
    ':id' => $family['id'],
    ':eligibility' => $family['eligibility'],
    ':amount_to_pay' => $family['amount_to_pay'],
    ':number_of_members' => $family['number_of_members'],
    ':paid' => $family['paid'],
    ':paid_percent' => $family['paid_percent'],
    ':fam_reg_date' => $family['fam_reg_date']
  ]);
}

echo "Family data inserted successfully!";
