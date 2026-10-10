<?php
require_once  __DIR__ . '/../../link2.php';
require_once  __DIR__ . '/../models/Patient.php';
// require_once  __DIR__ . '/../models/InsurancePatient.php';
// require_once  __DIR__ . '/../models/Client.php';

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

        // Prepare and execute the SQL statement with pattern matching
        $sql = "SELECT c.client_id, p.nida, p.beneficiary, p.age, p.sex, p.tel, i.insurance,u.upid
                FROM clientts c
                LEFT JOIN patients p ON c.client_id = p.patient_id
                LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                LEFT JOIN insurances i ON ip.insu_id = i.id
                JOIN upid_patients u ON c.client_id = u.client_id
                WHERE p.nida LIKE :nida
                LIMIT 5";

        $stmt = $conn->prepare($sql);
        $searchTerm = "%$nida%";  // Allow partial matches
        $stmt->bindParam(':nida', $searchTerm, PDO::PARAM_STR);
        $stmt->execute();

        // Fetch results
        $client_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($client_data) {
            echo json_encode(["status" => "success", "data" => $client_data]);
        } else {
            echo json_encode(["status" => "error", "message" => "No clients found"]);
        }
    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()]);
    }
}
