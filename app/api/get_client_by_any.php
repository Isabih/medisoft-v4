<?php
require_once  __DIR__ . '/../../link2.php';
require_once  __DIR__ . '/../models/Patient.php';
// require_once  __DIR__ . '/../models/InsurancePatient.php';
// require_once  __DIR__ . '/../models/Client.php';

header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] === "GET") {
  // if (!isset($_GET['any']) || empty(trim($_GET['any']))) {
  //   echo json_encode(["status" => "error", "message" => "Search parameter is required."]);
  //   exit;
  // }

  $any = trim($_GET['any']);

  // Get pagination parameters
  $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
  $limit = isset($_GET['limit']) ? min(200, max(1, (int)$_GET['limit'])) : 30;   // 11 Oct 2026: clamped (a limit of 0 divided by zero below)
  $offset = ($page - 1) * $limit; // Calculate offset for pagination

  try {
    // Initialize PDO database connection
    $db = new Database();
    $conn = $db->connect(); // Using PDO connection method

    // Prepare and execute the SQL statement with pattern matching & pagination
    $sql = "SELECT p.patient_id, p.nida, p.beneficiary, p.chef, TIMESTAMPDIFF(YEAR, p.age, CURDATE()) AS age, p.age AS birth_date, CASE WHEN p.sex = 1 THEN 'M' ELSE 'F' END AS sex, p.tel, i.insurance, u.upid
    FROM patients p
    LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
    LEFT JOIN insurances i ON ip.insu_id = i.id
    JOIN upid_patients u ON p.patient_id = u.patient_id
    WHERE u.upid LIKE :any OR p.nida LIKE :any OR p.beneficiary LIKE :any 
    ORDER BY p.patient_id DESC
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
    $countSql = "SELECT COUNT(*) as total FROM patients p 
    LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
    LEFT JOIN insurances i ON ip.insu_id = i.id
    JOIN upid_patients u ON p.patient_id = u.patient_id
    WHERE u.upid LIKE :any OR p.nida LIKE :any OR p.beneficiary LIKE :any";   // 11 Oct 2026: same WHERE as the list above (it also counted patient_id matches the list never returned, so the pager showed empty last pages)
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
