<?php
// app/api/delete_patient_permanent.php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../../link.php'; // adjust if your link.php path differs

function respond(int $code, array $payload): void {
  http_response_code($code);
  echo json_encode($payload);
  exit;
}

// ---------- Read JSON body ----------
$raw = file_get_contents('php://input') ?: '';
$body = json_decode($raw, true);

if (!is_array($body)) {
  respond(400, ['status' => 'error', 'message' => 'Invalid JSON body']);
}

$patient_id = trim((string)($body['patient_id'] ?? ''));
if ($patient_id === '' || !ctype_digit($patient_id)) {
  respond(400, ['status' => 'error', 'message' => 'patient_id is required']);
}
$patient_id_int = (int)$patient_id;

// ---------- CSRF check ----------
$csrfHeader = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
$csrfSession = $_SESSION['csrf_token'] ?? '';

if ($csrfSession === '' || $csrfHeader === '' || !hash_equals($csrfSession, $csrfHeader)) {
  respond(403, ['status' => 'error', 'message' => 'CSRF check failed']);
}

// ---------- AuthZ (adjust to your rules) ----------
if (empty($_SESSION['name'])) {
  respond(401, ['status' => 'error', 'message' => 'Not authenticated']);
}

// Example: only admin/super users
$level = $_SESSION['levels'] ?? null;   // you mentioned levels/post exist
$post  = $_SESSION['post'] ?? null;

// ✅ Change these conditions to match your system
$allowed = false;
if ($level === 1 || $level === '1' || $post === 'admin' || $post === 'ADMIN') {
  $allowed = true;
}

if (!$allowed) {
  respond(403, ['status' => 'error', 'message' => 'Not authorized to delete patients']);
}

$deleted_by = (string)($_SESSION['name'] ?? 'unknown');

// ---------- DB work ----------
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
  $link->begin_transaction();

  // (Optional) Confirm patient exists (clients table is most likely your “patients list” source)
  $st = $link->prepare("SELECT patient_id, beneficiary, nida, upid FROM clients WHERE patient_id=? LIMIT 1");
  $st->bind_param("i", $patient_id_int);
  $st->execute();
  $patient = $st->get_result()->fetch_assoc();
  $st->close();

  if (!$patient) {
    $link->rollback();
    respond(404, ['status' => 'error', 'message' => 'Patient not found']);
  }

  // Audit (you already have patient_deletion_audit table)
  // If your columns differ, adjust the INSERT accordingly.
  $snapshot = json_encode($patient, JSON_UNESCAPED_UNICODE);

  // Try common audit columns; if your schema differs, edit this query.
  $st = $link->prepare("
    INSERT INTO patient_deletion_audit (patient_id, deleted_by, deleted_at, snapshot)
    VALUES (?, ?, NOW(), ?)
  ");
  $st->bind_param("iss", $patient_id_int, $deleted_by, $snapshot);
  $st->execute();
  $st->close();

  // ✅ Delete child records first (add/remove tables as needed)
  // IMPORTANT: Most of your tables use client_id, some use patient_id — adjust as required.
  $deleteMap = [
    // table => column
    'lab_results' => 'client_id',
    'evaluations' => 'client_id',
    'diag_client' => 'client_id',
    'doctors_notes' => 'client_id',
    'encounter_patients' => 'client_id',
    'encounter_patient_logs' => 'client_id',
    'insurance_patients' => 'client_id',
    'orders' => 'client_id',
    'receipt' => 'client_id',
    'receipts' => 'client_id',
    'vitael_sign' => 'client_id',

    // if some tables really use patient_id instead:
    // 'patients' => 'patient_id',
  ];

  foreach ($deleteMap as $table => $col) {
    $sql = "DELETE FROM `$table` WHERE `$col`=?";
    $st = $link->prepare($sql);
    $st->bind_param("i", $patient_id_int);
    $st->execute();
    $st->close();
  }

  // Finally delete main record (clients)
  $st = $link->prepare("DELETE FROM clients WHERE patient_id=? LIMIT 1");
  $st->bind_param("i", $patient_id_int);
  $st->execute();
  $st->close();

  $link->commit();

  respond(200, ['status' => 'success', 'message' => 'Patient deleted permanently']);
} catch (Throwable $e) {
  if ($link && $link->errno === 0) {
    // ignore
  }
  if ($link) $link->rollback();

  // Log full error server-side
  error_log("delete_patient_permanent.php error: " . $e->getMessage());

  respond(500, ['status' => 'error', 'message' => 'Server error deleting patient']);
}
