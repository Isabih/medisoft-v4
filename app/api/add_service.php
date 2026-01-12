<?php
require_once __DIR__ . '/../../link2.php';
header('Content-Type: application/json');
session_start();

$database = new Database();
$pdo = $database->connect();

if (!$pdo) {
  echo json_encode(["status" => "error", "message" => "Database connection error"]);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  echo json_encode(["status" => "error", "message" => "Invalid request"]);
  exit;
}

$client_id  = $_POST['client_id'] ?? null;
$service_id = $_POST['service_id'] ?? null;
$date       = $_POST['date'] ?? null;
$user_id    = $_SESSION['user_id'] ?? null;

if (!$client_id || !$service_id || !$date || !$user_id) {
  echo json_encode(["status" => "error", "message" => "Missing data"]);
  exit;
}

try {
  $pdo->beginTransaction();

  /* =============================
     PREVENT DUPLICATE SERVICE
  ============================== */
  $stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM clientts
     WHERE client_id = ? AND service_id = ? AND date = ?"
  );
  $stmt->execute([$client_id, $service_id, $date]);

  if ($stmt->fetchColumn() > 0) {
    $pdo->rollBack();
    echo json_encode(["status" => "exists", "message" => "Service already assigned"]);
    exit;
  }

  /* =============================
     PATIENT CODE (PADDED ID)
  ============================== */
  $patientCode = str_pad($client_id, 6, '0', STR_PAD_LEFT);

  /* =============================
     GET FOSA
  ============================== */
  $stmt = $pdo->query(
    "SELECT fosaid FROM address WHERE address_id = 1 LIMIT 1"
  );
  $fosaid = str_pad((int)$stmt->fetchColumn(), 4, '0', STR_PAD_LEFT);

	/* =============================
		FORMAT DATE
	============================== */
	$year  = date('y');
	$month = date('m');
	$day   = date('d');

	/* =============================
		BUILD VISIT CODE
	============================== */
	$visit = "v-$year$month$day-$fosaid-$patientCode";

  /* =============================
     TOKEN (PER SERVICE / DAY)
  ============================== */
  $stmt = $pdo->prepare(
    "SELECT COALESCE(MAX(token),0) + 1
     FROM clientts WHERE service_id = ? AND date = ?"
  );
  $stmt->execute([$service_id, $date]);
  $token = (int)$stmt->fetchColumn();

  /* =============================
     INSERT SERVICE
  ============================== */
  $stmt = $pdo->prepare(
    "INSERT INTO clientts
     (client_id, service_id, visits, date, token, time, user_id)
     VALUES (?, ?, ?, ?, ?, NOW(), ?)"
  );

  $stmt->execute([
    $client_id,
    $service_id,
    $visit,
    $date,
    $token,
    $user_id
  ]);

  $pdo->commit();

  echo json_encode([
    "status" => "success",
    "visit"  => $visit,
    "token"  => $token
  ]);

} catch (Exception $e) {
  $pdo->rollBack();
  echo json_encode([
    "status" => "error",
    "message" => $e->getMessage()
  ]);
}
