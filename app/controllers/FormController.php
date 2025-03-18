<?php
$conn = new mysqli("localhost", "root", "Hadassah", "gihogwenew");

if ($conn->connect_error) {
    die("<div class='alert alert-danger'>Connection failed: " . $conn->connect_error . "</div>");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $required_fields = ["beneficiary", "nida", "age", "sex", "tel", "insurance"];

    $missing_fields = [];
    foreach ($required_fields as $field) {
        if (!isset($_POST[$field]) || empty(trim($_POST[$field]))) {
            $missing_fields[] = $field;
        }
    }

    if (!empty($missing_fields)) {
        die("<div class='alert alert-danger'>Missing required fields: " . implode(", ", $missing_fields) . ".</div>");
    }

    $beneficiary = htmlspecialchars($_POST["beneficiary"]);
    $nida = htmlspecialchars($_POST["nida"]);
    $age = htmlspecialchars($_POST["age"]);
    $sex = htmlspecialchars($_POST["sex"]);
    $tel = htmlspecialchars($_POST["tel"]);
    $insurance_name = trim($_POST["insurance"]);

    // default values 
    $district = isset($_POST["district"]) ? (int) $_POST["district"] : 23;
    $sector = isset($_POST["sector"]) ? (int) $_POST["sector"] : 1111;
    $cellule = isset($_POST["cellule"]) ? (int) $_POST["cellule"] : 12;
    $village = isset($_POST["village"]) ? (int) $_POST["village"] : 1;

    // Default values
    $service_id = 1;
    // $nida = 1198770007270085;
    // $tel= 0782967092;
    $user_id = 1;
    $section = 23;
    $prisoner = isset($_POST["prisoner"]) ? (int) $_POST["prisoner"] : 0;
    $disability = isset($_POST["disability"]) ? (int) $_POST["disability"] : 0;

    $stmt = $conn->prepare("SELECT id FROM insurances WHERE insurance = ?");
    $stmt->bind_param("s", $insurance_name);
    $stmt->execute();
    $result = $stmt->get_result();
    $insurance = $result->fetch_assoc();
    $stmt->close();

    if (!$insurance) {
        die("<div class='alert alert-danger'>Error: Insurance '$insurance_name' not found in the database. Please check your insurance table.</div>");
    }

    $insurance_id = $insurance["id"];

    if (!$insurance_id) {
        die("<div class='alert alert-danger'>Error: Insurance ID is missing. Check your insurances table.</div>");
    }

    $conn->begin_transaction();

    try {
        // Insert insurance patient
        $stmt = $conn->prepare("INSERT INTO insurance_patients (insu_id, created_at, updated_at) VALUES (?, NOW(), NOW())");
        $stmt->bind_param("i", $insurance_id);
        $stmt->execute();
        $insurance_patient_id = $stmt->insert_id;
        $stmt->close();

        // Insert patient
        $stmt = $conn->prepare("INSERT INTO patients (nida, insurance_code, famille, chef, beneficiary, age, sex, tel, section, created_at, updated_at, user_id, insurance_id) 
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW(), ?, ?)");
        $stmt->bind_param("sssssisiiii", $nida, $nida, $nida, $beneficiary, $beneficiary, $age, $sex, $tel, $section, $user_id, $insurance_patient_id);
        $stmt->execute();
        $patient_id = $stmt->insert_id;
        $stmt->close();

        $stmt = $conn->prepare("INSERT INTO clientts (patient_id, service_id, district, sector, cellule, village, time, prisoner, disability, user_id) 
                                VALUES (?, ?, ?, ?, ?, ?, NOW(), ?, ?, ?)");
        $stmt->bind_param("iiiiiiiii", $patient_id, $service_id, $district, $sector, $cellule, $village, $prisoner, $disability, $user_id);
        $stmt->execute();
        // $stmt->close();

        $conn->commit();
        echo "<div class='alert alert-success'>Data successfully inserted!</div>";
    } catch (Exception $e) {
        $conn->rollback();
        echo "<div class='alert alert-danger'>Error In Clientts: " . $e->getMessage() . "</div>";
    }
}
?>
