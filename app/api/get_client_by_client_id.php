<?php
require_once  __DIR__ . '/../../link2.php';

header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] === "GET") {
  if (!isset($_GET['code']) || empty(trim($_GET['code']))) {
    echo json_encode(["status" => "error", "message" => "CODE is required"]);
    exit;
  }

  $code = trim($_GET['code']);
  $searchTerm = "$code%"; // for LIKE search

  // Get pagination parameters
  $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
  $limit = isset($_GET['limit']) ? min(200, max(1, (int)$_GET['limit'])) : 10;   // 11 Oct 2026: clamped
  $offset = ($page - 1) * $limit;

  try {
    // Initialize PDO database connection
    $db = new Database();
    $conn = $db->connect();

    // 28 Sep 2026: patients.insurance_id is the insurance_patients row, not the scheme; the
    // direct join to insurances labelled every MUSA member PRIVE on the Existing tab.
    $sql = "SELECT 
        p.patient_id, 
        p.nida, 
        p.beneficiary, 
        p.chef, 
        TIMESTAMPDIFF(YEAR, p.age, CURDATE()) AS age, 
        p.age AS birth_date, 
        CASE WHEN p.sex = 1 THEN 'M' ELSE 'F' END AS sex, 
        p.tel, 
        i.insurance, 
        u.upid
      FROM patients p
      LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
      LEFT JOIN insurances i ON ip.insu_id = i.id
      JOIN upid_patients u ON p.patient_id = u.patient_id
      WHERE p.patient_id LIKE :code 
      ORDER BY p.patient_id ASC
      LIMIT :limit OFFSET :offset
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bindValue(':code', $searchTerm, PDO::PARAM_STR);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    $client_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Count total matching records
    $countSql = "SELECT COUNT(*) as total 
      FROM patients p
      LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
      LEFT JOIN insurances i ON ip.insu_id = i.id
      JOIN upid_patients u ON p.patient_id = u.patient_id
      WHERE p.patient_id LIKE :any   -- 11 Oct 2026: same WHERE as the list above (it counted nida / name / upid matches the list never returned)
    ";

    $countStmt = $conn->prepare($countSql);
    $countStmt->bindValue(':any', $searchTerm, PDO::PARAM_STR);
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
      echo json_encode([
        "status" => "error",
        "message" => "No clients found: use NIDA / UPID / NAME / Patient ID"
      ]);
    }
  } catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()]);
  }
}
