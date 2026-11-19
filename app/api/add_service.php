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

if (!$client_id || !$service_id || !$date) {
  echo json_encode(["status" => "error", "message" => "Missing data"]);
  exit;
}

try {
  $pdo->beginTransaction();

  /* ==============================
     CHECK IF SERVICE ALREADY EXISTS
  =============================== */
  $stmt = $pdo->prepare(
    "SELECT * FROM clientts
     WHERE client_id = ? AND date = ?"
  );
  $stmt->execute([$client_id, $date]);
  $existing = $stmt->fetch(PDO::FETCH_ASSOC);

  /*
   * EDEN CARE ENCOUNTER PROTECTION
   * A reserved or started Eden Care visit must stay linked
   * to its original service encounter.
   */
  if ($existing && (int)$existing['service_id'] !== (int)$service_id) {
    $check = $pdo->prepare(
      "SELECT id FROM eden_care_visit_requests
       WHERE patient_id = ?
         AND DATE(created_at) = ?
         AND status IN ('reserved', 'sending', 'accepted',
                        'confirmed', 'uncertain')
       LIMIT 1"
    );
    $check->execute([$client_id, $date]);

    if ($check->fetchColumn()) {
      $pdo->rollBack();
      echo json_encode([
        'status' => 'error',
        'message' =>
          'This patient already has an Eden Care visit linked ' .
          'to another service. Open the existing visit instead.'
      ]);
      exit;
    }
  }

  /* ==============================
     PATIENT CODE (PADDED ID)
  =============================== */
  $patientCode = str_pad($client_id, 6, '0', STR_PAD_LEFT);

  /* ==============================
     GET FOSA
  =============================== */
  $stmt = $pdo->query(
    "SELECT fosaid FROM address WHERE address_id = 1 LIMIT 1"
  );
  $fosaid = str_pad((int)$stmt->fetchColumn(), 4, '0', STR_PAD_LEFT);

  /* ==============================
     FORMAT DATE & VISIT CODE
  =============================== */
  $year  = date('y', strtotime($date));
  $month = date('m', strtotime($date));
  $day   = date('d', strtotime($date));

  $visit = "v-$year$month$day-$fosaid-$patientCode";

  /* ==============================
     TOKEN (PER SERVICE / DAY)
  =============================== */
  $stmt = $pdo->prepare(
    "SELECT COALESCE(MAX(token),0) + 1
     FROM clientts WHERE service_id = ? AND date = ?"
  );
  $stmt->execute([$service_id, $date]);
  $token = (int)$stmt->fetchColumn();

  /* ==============================
     UPDATE EXISTING OR INSERT NEW
  =============================== */
  if ($existing) {
    // Update service_id, visit, token, user_id
    $stmt = $pdo->prepare(
      "UPDATE clientts
           SET service_id = ?, visits = ?, token = ?, time = NOW(), user_id = ?
           WHERE client_id = ? AND date = ?"
    );
    $stmt->execute([
      $service_id,
      $visit,
      $token,
      $user_id,
      $client_id,
      $date
    ]);

    $status = "updated";
  } else {
    // Insert new service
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

    $status = "success";
  }

  $pdo->commit();

  echo json_encode([
    "status"     => $status,
    "client_id" => $client_id,
    "service_id"=> $service_id,
    "date"      => $date,
    "visit"     => $visit,
    "token"     => $token
  ]);

} catch (Exception $e) {
  $pdo->rollBack();
  echo json_encode([
    "status" => "error",
    "message" => $e->getMessage()
  ]);
}