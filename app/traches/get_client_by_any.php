<?php
require_once '../config/Database.php';
require_once '../models/Patient.php';
require_once '../models/InsurancePatient.php';
require_once '../models/Client.php';

header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] === "GET") {
  if (!isset($_GET['any']) || empty(trim($_GET['any']))) {
    echo json_encode(["status" => "error", "message" => "Put in ANY of your choice."]);
    exit;
  }

  $any = trim($_GET['any']);

  try {
    // Initialize PDO database connection
    $db = new Database();
    $conn = $db->connect(); // Using PDO connection method

    // Prepare and execute the SQL statement with pattern matching
    $sql = "SELECT c.client_id, p.nida, p.beneficiary, p.age, p.sex, p.tel, i.insurance,u.upid
                FROM clients c
                LEFT JOIN patients p ON c.patient_id = p.patient_id
                LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                LEFT JOIN insurances i ON ip.insu_id = i.id
                JOIN upids u ON c.client_id = u.client_id
                WHERE u.upid LIKE :any OR p.nida LIKE :any OR p.beneficiary LIKE :any 
                OR c.client_id LIKE :any
                LIMIT 5";

    $stmt = $conn->prepare($sql);
    $searchTerm = "%$any%";  // Allow partial matches
    $stmt->bindParam(':any', $searchTerm, PDO::PARAM_STR);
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
