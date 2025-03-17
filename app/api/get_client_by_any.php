<?php
require_once '../config/Database.php';
require_once '../models/Patient.php';
require_once '../models/InsurancePatient.php';
require_once '../models/Client.php';

header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] === "GET") {
  // if (!isset($_GET['any']) || empty(trim($_GET['any']))) {
  //   echo json_encode(["status" => "error", "message" => "Search parameter is required."]);
  //   exit;
  // }

  $any = trim($_GET['any']);

  // Get pagination parameters
  $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
  $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
  $offset = ($page - 1) * $limit; // Calculate offset for pagination

  try {
    // Initialize PDO database connection
    $db = new Database();
    $conn = $db->connect(); // Using PDO connection method

    // Prepare and execute the SQL statement with pattern matching & pagination
    $sql = "SELECT c.client_id, c.patient_id, p.nida, p.beneficiary, p.age, p.sex, p.tel, i.insurance, u.upid
                FROM clientts c
                LEFT JOIN patients p ON c.patient_id = p.patient_id
                LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                LEFT JOIN insurances i ON ip.insu_id = i.id
                JOIN upids u ON c.client_id = u.client_id
                WHERE u.upid LIKE :any OR p.nida LIKE :any OR p.beneficiary LIKE :any 
                ORDER BY c.client_id DESC
                LIMIT :limit OFFSET :offset ";

    $stmt = $conn->prepare($sql);
    $searchTerm = "%$any%"; // Allow partial matches
    $stmt->bindParam(':any', $searchTerm, PDO::PARAM_STR);
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    // Fetch results
    $client_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Count total records for pagination
    $countSql = "SELECT COUNT(*) as total FROM clientts c
                     LEFT JOIN patients p ON c.patient_id = p.patient_id
                     LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                     LEFT JOIN insurances i ON ip.insu_id = i.id
                     JOIN upids u ON c.client_id = u.client_id
                     WHERE u.upid LIKE :any OR p.nida LIKE :any OR p.beneficiary LIKE :any 
                     OR p.patient_id LIKE :any";
    $countStmt = $conn->prepare($countSql);
    $countStmt->bindParam(':any', $searchTerm, PDO::PARAM_STR);
    $countStmt->execute();
    $totalCount = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];

    if ($client_data) {
      echo json_encode([
        "status" => "success",
        "data" => $client_data,
        "pagination" => [
          "current_page" => $page,
          "limit" => $limit,
          "total_records" => $totalCount,
          "total_pages" => ceil($totalCount / $limit)
        ]
      ]);
    } else {
      echo json_encode(["status" => "error", "message" => "No clients found : use NIDA / UPID or NAME..."]);
    }
  } catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()]);
  }
}
