<?php
header('Content-Type: text/plain; charset=utf-8');

$openmrsHost = $_GET['host'] ?? '192.168.1.15';
$openmrsUser = $_GET['dbuser'] ?? 'root';
$openmrsPass = $_GET['dbpass'] ?? 'Ubuzima1.';
$openmrsDb = $_GET['dbname'] ?? 'openmrs';
$hivProgramUuid = '5ea0ebfb-cec3-4cce-9479-58cf2ac5b7fa';

echo "=== OpenMRS MySQL HIV Enrollment Test ===\n";
echo "Connecting to MySQL: $openmrsHost\n";
echo "Database: $openmrsDb\n";
echo "User: $openmrsUser\n\n";

try {
    $conn = new mysqli($openmrsHost, $openmrsUser, $openmrsPass, $openmrsDb);
    
    if ($conn->connect_error) {
        echo "FAILED: Connection error: " . $conn->connect_error . "\n";
        exit;
    }
    
    echo "SUCCESS: Connected to MySQL\n\n";
    
    // Test 1: List all tables to understand schema
    echo "Test 1: Listing tables that might contain enrollment data...\n";
    $tablesResult = $conn->query("SHOW TABLES LIKE '%program%'");
    if ($tablesResult) {
        while ($row = $tablesResult->fetch_row()) {
            echo "- " . $row[0] . "\n";
        }
    }
    echo "\n";
    
    // Test 2: Check patient_program table structure
    echo "Test 2: Checking patient_program table structure...\n";
    $programTable = $conn->query("DESCRIBE patient_program");
    if ($programTable) {
        echo "patient_program columns:\n";
        while ($row = $programTable->fetch_assoc()) {
            echo "- " . $row['Field'] . " (" . $row['Type'] . ")\n";
        }
    } else {
        echo "patient_program table not found\n";
    }
    echo "\n";
    
    // Test 3: Check if patient_program is the enrollment table
    echo "Test 3: Checking sample data in patient_program...\n";
    $sampleQuery = "SELECT * FROM patient_program LIMIT 1";
    $sampleResult = $conn->query($sampleQuery);
    if ($sampleResult && $sampleResult->num_rows > 0) {
        echo "Sample enrollment record:\n";
        echo json_encode($sampleResult->fetch_assoc(), JSON_PRETTY_PRINT) . "\n";
    } else {
        echo "No data in patient_program\n";
    }
    echo "\n";
    
    // Test 4: Try to find HIV program in program table
    echo "Test 4: Searching for HIV program in program table...\n";
    $programQuery = "SELECT program_id, uuid, name, description FROM program WHERE uuid = ? OR name LIKE '%HIV%' LIMIT 5";
    $stmt = $conn->prepare($programQuery);
    $stmt->bind_param("s", $hivProgramUuid);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        echo "Found programs:\n";
        while ($row = $result->fetch_assoc()) {
            echo "- ID: " . $row['program_id'] . ", UUID: " . $row['uuid'] . ", Name: " . $row['name'] . "\n";
        }
    } else {
        echo "No HIV program found with UUID or name\n";
    }
    echo "\n";
    
    // Test 5: Query enrollments for HIV program (limit 5)
    echo "Test 5: Querying enrollments for HIV program (limit 5)...\n";
    $enrollmentQuery = "
        SELECT 
            pp.patient_program_id,
            pp.patient_id,
            pp.program_id,
            pp.date_enrolled,
            pp.date_completed,
            pp.location_id,
            pp.creator,
            pp.date_created,
            pp.changed_by,
            pp.date_changed,
            pp.voided,
            pp.uuid,
            prog.name as program_name,
            prog.uuid as program_uuid
        FROM patient_program pp
        JOIN program prog ON pp.program_id = prog.program_id
        WHERE prog.uuid = ? 
        AND pp.voided = 0
        LIMIT 5
    ";
    
    $stmt = $conn->prepare($enrollmentQuery);
    $stmt->bind_param("s", $hivProgramUuid);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        echo "Found " . $result->num_rows . " enrollments:\n";
        while ($row = $result->fetch_assoc()) {
            echo "Enrollment ID: " . $row['patient_program_id'] . "\n";
            echo "Patient ID: " . $row['patient_id'] . "\n";
            echo "Program: " . $row['program_name'] . " (" . $row['program_uuid'] . ")\n";
            echo "Date Enrolled: " . $row['date_enrolled'] . "\n";
            echo "Date Completed: " . ($row['date_completed'] ?? 'NULL') . "\n";
            echo "UUID: " . $row['uuid'] . "\n";
            echo "---\n";
        }
    } else {
        echo "No enrollments found\n";
    }
    echo "\n";
    
    // Test 6: Count active enrollments (no completion date)
    echo "Test 6: Counting active enrollments (no completion date)...\n";
    $countQuery = "
        SELECT COUNT(*) as total
        FROM patient_program pp
        JOIN program prog ON pp.program_id = prog.program_id
        WHERE prog.uuid = ? 
        AND pp.voided = 0
        AND pp.date_completed IS NULL
    ";
    
    $stmt = $conn->prepare($countQuery);
    $stmt->bind_param("s", $hivProgramUuid);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result) {
        $row = $result->fetch_assoc();
        echo "Total active enrollments: " . $row['total'] . "\n";
    }
    echo "\n";
    
    // Test 7: Get patient details for first active enrollment
    echo "Test 7: Getting patient details for first active enrollment...\n";
    
    // First, check patient table structure to find person reference
    echo "Patient table columns:\n";
    $patientStructure = $conn->query("DESCRIBE patient");
    while ($row = $patientStructure->fetch_assoc()) {
        echo "- " . $row['Field'] . " (" . $row['Type'] . ")\n";
    }
    echo "\n";
    
    // Check person table structure
    echo "Person table columns:\n";
    $personStructure = $conn->query("DESCRIBE person");
    while ($row = $personStructure->fetch_assoc()) {
        echo "- " . $row['Field'] . " (" . $row['Type'] . ")\n";
    }
    echo "\n";
    
    // In OpenMRS, patient and person are 1:1, patient_id equals person_id
    $patientQuery = "
        SELECT 
            p.patient_id,
            p.allergy_status,
            person.gender,
            person.birthdate,
            person.birthdate_estimated,
            person.dead,
            person.death_date,
            person.uuid as person_uuid,
            pn.given_name,
            pn.family_name,
            pi.identifier
        FROM patient_program pp
        JOIN program prog ON pp.program_id = prog.program_id
        JOIN patient p ON pp.patient_id = p.patient_id
        JOIN person ON p.patient_id = person.person_id
        JOIN person_name pn ON person.person_id = pn.person_id AND pn.preferred = 1
        LEFT JOIN patient_identifier pi ON p.patient_id = pi.patient_id
        WHERE prog.uuid = ? 
        AND pp.voided = 0
        AND pp.date_completed IS NULL
        LIMIT 1
    ";
    
    $stmt = $conn->prepare($patientQuery);
    $stmt->bind_param("s", $hivProgramUuid);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        echo "First active patient:\n";
        $row = $result->fetch_assoc();
        echo json_encode($row, JSON_PRETTY_PRINT) . "\n";
    } else {
        echo "No active patient found\n";
    }
    
    echo "\n=== Test Complete ===\n";
    
    $conn->close();
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
