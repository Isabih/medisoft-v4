<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
// Establish database connection
include_once '../../link.php';
// $link = new mysqli("127.0.0.1", "root", "raymond1", "gihogwenew");
// if ($link->connect_error) {
//     die("Connection failed: " . $link->connect_error);
// }
// mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Select eligible clients
$query = "SELECT client_id, district, section, sector, cellule, village, nida, famille, insurance, insurance_code, department_aff, beneficiary, chef, age, sex, tel, num_affiliation, serie, adherent, disability, prisoner FROM clients WHERE LENGTH(nida) = 16 AND nida REGEXP '^[0-9]{16}$' AND transfered = 0 AND nida IN ( SELECT nida FROM clients WHERE LENGTH(nida) = 16 AND nida REGEXP '^[0-9]{16}$' GROUP BY nida HAVING COUNT(nida) = 1 )";

$result = $link->query($query);
$count = 0;
$insertedData = [];

while ($client = $result->fetch_assoc()) {
    $nida = trim($client['nida']);
    if (empty($nida) || $nida === "0") {
        echo "⚠️ Skipping client: Invalid NIDA ({$nida})<br>";
        continue;
    }

    // Check if NIDA already exists in patients
    $checkQuery = "SELECT 1 FROM patients WHERE nida = ?";
    $stmtCheck = $link->prepare($checkQuery);
    $stmtCheck->bind_param("s", $nida);
    $stmtCheck->execute();
    $stmtCheck->store_result();
    if ($stmtCheck->num_rows > 0) {
        echo "⚠️ Skipping client with NIDA {$nida}: Already exists in patients.<br>";
        continue;
    }

    // Fetch insu_id from insurances table
    $insurance_name = $client['insurance'];
    $insuranceQuery = "SELECT id FROM insurances WHERE insurance = ?";
    $stmtInsurance = $link->prepare($insuranceQuery);
    $stmtInsurance->bind_param("s", $insurance_name);
    $stmtInsurance->execute();
    $insuranceResult = $stmtInsurance->get_result();
    $insuranceRow = $insuranceResult->fetch_assoc();
    $insu_id = $insuranceRow ? (int)$insuranceRow['id'] : NULL;
    if ($insu_id === NULL) {
        echo "⚠️ Skipping client with NIDA {$nida}: Insurance '{$insurance_name}' not found.<br>";
        continue;
    }

    // Fetch insurance_id from insurance_patients
    $insurancePatientQuery = "SELECT id FROM insurance_patients WHERE insu_id = ?";
    $stmtInsurancePatient = $link->prepare($insurancePatientQuery);
    $stmtInsurancePatient->bind_param("i", $insu_id);
    $stmtInsurancePatient->execute();
    $insurancePatientResult = $stmtInsurancePatient->get_result();
    $insurancePatientRow = $insurancePatientResult->fetch_assoc();
    $insurance_id = $insurancePatientRow ? (int)$insurancePatientRow['id'] : NULL;
    if ($insurance_id === NULL) {
        echo "⚠️ Skipping client with NIDA {$nida}: No matching entry in insurance_patients for insu_id {$insu_id}.<br>";
        continue;
    }

    // Convert necessary fields
    $client_id = (int)$client['client_id'];
    $district = (int)$client['district'];
    $section = (int)$client['section'];
    $sector = (int)$client['sector'];
    $cellule = (int)$client['cellule'];
    $village = (int)$client['village'];
    $famille = (string)$client['famille'];
    $insurance_code = (string)$client['insurance_code'];
    $department_aff = (string)$client['department_aff'];
    $beneficiary = (string)$client['beneficiary'];
    $chef = (string)$client['chef'];
    $age = (string)$client['age'];
    $sexCode = (string)$client['sex'];
    $sex = ($sexCode === 'M') ? 1 : 2;
    $tel = (string)$client['tel'];
    $num_affiliation = (string)$client['num_affiliation'];
    $serie = (string)$client['serie'];
    $adherent = (string)$client['adherent'];
    $disability = (int)$client['disability'];
    $prisoner = (int)$client['prisoner'];
    $client_id = (int)$client['client_id'];

    // Insert into patients table
    $insertQuery = "INSERT INTO patients 
        (district, section, sector, cellule, village, nida, famille, insurance_code, insurance_id, department_aff, beneficiary, chef, age, sex, tel, num_affiliation, serie, adherent, disability, prisoner, client_id) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $link->prepare($insertQuery);
    if ($stmt === false) {
        die("❌ Error in prepare: " . $link->error);
    }

    $stmt->bind_param(
        "iiiiiisssisssssssiiii",
        $district,
        $section,
        $sector,
        $cellule,
        $village,
        $nida,
        $famille,
        $insurance_code,
        $insurance_id,
        $department_aff,
        $beneficiary,
        $chef,
        $age,
        $sex,
        $tel,
        $num_affiliation,
        $serie,
        $adherent,
        $disability,
        $prisoner,
        $client_id,
    );

    if ($stmt->execute()) {
        $count++;
        $insertedData[] = [
            "district" => $district,
            "section" => $section,
            "sector" => $sector,
            "nida" => $nida,
            "beneficiary" => $beneficiary,
            "age" => $age,
            "sex" => $sex,
            "insurance_id" => $insurance_id
        ];

        // ✅ Update transfered field in clients table
        $updateQuery = "UPDATE clients SET transfered = 1 WHERE nida = ?";
        $stmtUpdate = $link->prepare($updateQuery);
        if ($stmtUpdate) {
            $stmtUpdate->bind_param("s", $nida);
            $stmtUpdate->execute();
            $stmtUpdate->close();
        } else {
            echo "❌ Error updating transfered field: " . $link->error . "<br>";
        }
    } else {
        echo "❌ Error inserting client with NIDA {$nida}: " . $stmt->error . "<br>";
    }
}

// Final output
if ($count > 0) {
    echo "<h3>✅ Migration Completed! $count Clients Added.</h3>";
} else {
    echo "<h3>⚠️ No clients were inserted. Check if data already exists in patients.</h3>";
}
?>
