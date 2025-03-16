<?php
require_once '../config/Database.php';
require_once '../models/Patient.php';
require_once '../models/InsurancePatient.php';
require_once '../models/Client.php';

header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    if (!isset($_GET['nida']) || empty(trim($_GET['nida']))) {
        echo json_encode(["status" => "error", "message" => "NIDA is required"]);
        exit;
    }

    $nida = trim($_GET['nida']);

    try {
        // Initialize PDO database connection
        $db = new Database();
        $conn = $db->connect(); // Using PDO connection method

        // Prepare and execute the SQL statement
        $sql = "SELECT c.client_id, p.nida, p.beneficiary, p.age, p.sex, p.tel, i.insurance
                FROM clientts c
                LEFT JOIN patients p ON c.patient_id = p.patient_id
                LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                LEFT JOIN insurances i ON ip.insu_id = i.id
                WHERE p.nida = :nida";

        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':nida', $nida, PDO::PARAM_STR);
        $stmt->execute();

        // Fetch results
        $client_data = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($client_data) {
            echo json_encode(["status" => "success", "data" => $client_data]);
        } else {
            echo json_encode(["status" => "error", "message" => "Client not found"]);
        }
    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()]);
    }
}
?>
