<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include database connection (adjust the path if needed)
  require_once  __DIR__ . '/../../link2.php';

 $db = new Database();
    $conn = $db->connect();
// Function to get patient details based on patient_id
function getPatientDetails($patientId) {
    global $conn;

    $query = "SELECT * FROM patients WHERE patient_id = :patient_id LIMIT 1";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':patient_id', $patientId, PDO::PARAM_INT);

    if ($stmt->execute()) {
        $patient = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($patient) {
            return $patient;
        } else {
            return null; // Patient not found
        }
    } else {
        return null; // Query execution failed
    }
}

if (isset($_GET['patient_id'])) {
    $patientId = $_GET['patient_id'];
    $patientDetails = getPatientDetails($patientId);

    if ($patientDetails) {
        echo json_encode([
            'status' => 'success',
            'data' => $patientDetails
        ]);
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'Patient not found'
        ]);
    }
} else {
    echo json_encode([
        'status' => 'error',
        'message' => 'Patient ID is required'
    ]);
}
?>

