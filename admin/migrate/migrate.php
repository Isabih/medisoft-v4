<?php
$mysqli = new mysqli("localhost", "root", "raymond1", "gihogwenew");

if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$query = "SELECT DISTINCT district, section, sector, cellule, village, nida, famille, insurance, insurance_code, department_aff, beneficiary, chef, age, sex, tel, num_affiliation, serie, adherent, disability, prisoner FROM clients LIMIT 2000";
$result = $mysqli->query($query);

$count = 0;
$insertedData = [];

while ($client = $result->fetch_assoc()) {
    $nida = trim($client['nida']);

    // Skip if nida is empty or 0
    if (empty($nida) || $nida === "0") {
        echo "⚠️ Skipping client: Invalid NIDA ({$nida})<br>";
        continue;
    }

    // Check if NIDA already exists in patients
    $checkQuery = "SELECT 1 FROM patients WHERE nida = ?";
    $stmtCheck = $mysqli->prepare($checkQuery);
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
    $stmtInsurance = $mysqli->prepare($insuranceQuery);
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
    $stmtInsurancePatient = $mysqli->prepare($insurancePatientQuery);
    $stmtInsurancePatient->bind_param("i", $insu_id);
    $stmtInsurancePatient->execute();
    $insurancePatientResult = $stmtInsurancePatient->get_result();
    $insurancePatientRow = $insurancePatientResult->fetch_assoc();
    $insurance_id = $insurancePatientRow ? (int)$insurancePatientRow['id'] : NULL;

    if ($insurance_id === NULL) {
        echo "⚠️ Skipping client with NIDA {$nida}: No matching entry in insurance_patients for insu_id {$insu_id}.<br>";
        continue;
    }

    // Convert fields to appropriate types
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

    $insertQuery = "INSERT INTO patients 
        (district, section, sector, cellule, village, nida, famille, insurance_code, insurance_id, department_aff, beneficiary, chef, age, sex, tel, num_affiliation, serie, adherent, disability, prisoner) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $mysqli->prepare($insertQuery);
    if ($stmt === false) {
        die("❌ Error in prepare: " . $mysqli->error);
    }

    $stmt->bind_param(
        "iiiiiisssisssssssiii",
        $district,
        $section,
        $sector,
        $cellule,
        $village,
        $nida,
        $famille,
        $insurance_code,
        $insurance_id,  // Now using insurance_patients.id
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
        $prisoner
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
    } else {
        echo "❌ Error inserting client with NIDA {$nida}: " . $stmt->error . "<br>";
    }
}

if ($count > 0) {
    echo "<h3>✅ Migration Completed! $count Clients Added.</h3>";
    echo "<h4>Inserted Data:</h4>";
    echo "<table border='1'>
            <tr>
                <th>District</th>
                <th>Section</th>
                <th>Sector</th>
                <th>NIDA</th>
                <th>Beneficiary</th>
                <th>Age</th>
                <th>Sex</th>
                <th>Insurance ID</th>
            </tr>";
    foreach ($insertedData as $data) {
        echo "<tr>
                <td>{$data['district']}</td>
                <td>{$data['section']}</td>
                <td>{$data['sector']}</td>
                <td>{$data['nida']}</td>
                <td>{$data['beneficiary']}</td>
                <td>{$data['age']}</td>
                <td>{$data['sex']}</td>
                <td>{$data['insurance_id']}</td>
              </tr>";
    }
    echo "</table>";
} else {
    echo "<h3>⚠️ No clients were inserted. Check if data already exists in patients.</h3>";
}
?>
