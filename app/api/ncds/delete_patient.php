<?php
// app/api/ncds/delete_patient.php
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../link.php'; // $link (mysqli)

// ---------- helpers ----------
function json_out($arr, $code = 200) {
  http_response_code($code);
  echo json_encode($arr);
  exit;
}

function get_ip() {
  return $_SERVER['REMOTE_ADDR'] ?? '';
}

// ---------- auth ----------
if (empty($_SESSION['user_id'])) {
  json_out(['status' => 'error', 'message' => 'Unauthorized. Please login again.'], 401);
}

$levels = strtolower((string)($_SESSION['levels'] ?? ''));
$post   = strtolower((string)($_SESSION['post'] ?? ''));

$allowed = (
  str_contains($levels, 'admin') ||
  str_contains($levels, 'super') ||
  str_contains($post, 'admin')   ||
  str_contains($post, 'manager')
);

if (!$allowed) {
  json_out(['status' => 'error', 'message' => 'Not allowed to delete patients.'], 403);
}

// ---------- CSRF ----------
$csrfHeader  = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
$csrfSession = $_SESSION['csrf_token'] ?? '';

if (!$csrfSession || !$csrfHeader || !hash_equals($csrfSession, $csrfHeader)) {
  json_out(['status' => 'error', 'message' => 'CSRF failed. Refresh the page and try again.'], 419);
}

// ---------- input ----------
$raw = file_get_contents('php://input');
$payload = json_decode($raw, true);
if (!is_array($payload)) $payload = $_POST;

$client_id = isset($payload['client_id']) ? (int)$payload['client_id'] : 0;
$patient_id = isset($payload['patient_id']) ? trim((string)$payload['patient_id']) : '';
$reason = trim((string)($payload['reason'] ?? 'Permanent delete'));

$link->set_charset('utf8mb4');

/**
 * ✅ If client_id not provided, try resolve from patient_id (CODE)
 * This prevents "client_id is required" if your UI sends patient_id by mistake.
 */
if ($client_id <= 0 && $patient_id !== '') {
  $st = $link->prepare("SELECT client_id FROM clients WHERE patient_id = ? LIMIT 1");
  if ($st) {
    $st->bind_param("s", $patient_id);
    $st->execute();
    $res = $st->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $st->close();
    if ($row && !empty($row['client_id'])) {
      $client_id = (int)$row['client_id'];
    }
  }
}

if ($client_id <= 0) {
  json_out(['status' => 'error', 'message' => 'client_id is required.'], 422);
}

// ---------- snapshot patient ----------
$patientRow = null;
$nida = null;
$upid = null;

// Try clients table first
$st = $link->prepare("SELECT * FROM clients WHERE client_id = ? LIMIT 1");
if ($st) {
  $st->bind_param("i", $client_id);
  $st->execute();
  $res = $st->get_result();
  $patientRow = $res ? $res->fetch_assoc() : null;
  $st->close();
}

// Fallback: patients table (if your system uses it)
if (!$patientRow) {
  $st2 = $link->prepare("SELECT * FROM patients WHERE client_id = ? LIMIT 1");
  if ($st2) {
    $st2->bind_param("i", $client_id);
    $st2->execute();
    $res2 = $st2->get_result();
    $patientRow = $res2 ? $res2->fetch_assoc() : null;
    $st2->close();
  }
}

if ($patientRow) {
  $nida = $patientRow['nida'] ?? null;

  // ✅ upid may NOT exist in your clients table → don't crash
  $upid = $patientRow['upid'] ?? null;
}

$deletedTables = [];
$patientSnapshot = json_encode($patientRow ?: ['client_id' => $client_id], JSON_UNESCAPED_UNICODE);

try {
  $link->begin_transaction();

  // ---------- audit insert ----------
  $auditSql = "INSERT INTO patient_deletion_audit
    (client_id, nida, upid,
     deleted_by_user_id, deleted_by_username, deleted_by_fullname, deleted_by_levels, deleted_by_post,
     deleted_reason, deleted_ip, deleted_tables, patient_snapshot)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?)";

  $stA = $link->prepare($auditSql);
  if (!$stA) {
    throw new Exception("Audit prepare failed: " . $link->error);
  }

  $uid = (int)($_SESSION['user_id'] ?? 0);
  $uname = (string)($_SESSION['name'] ?? $_SESSION['username'] ?? '');
  $fullname = (string)($_SESSION['fullname'] ?? $_SESSION['name'] ?? '');

  $deletedTablesJson = ''; // update later

  $ip = get_ip();
  $levelsRaw = (string)($_SESSION['levels'] ?? '');
  $postRaw   = (string)($_SESSION['post'] ?? '');

  $stA->bind_param(
    "ississssssss",
    $client_id,
    $nida,
    $upid,
    $uid,
    $uname,
    $fullname,
    $levelsRaw,
    $postRaw,
    $reason,
    $ip,
    $deletedTablesJson,
    $patientSnapshot
  );
  $stA->execute();
  $auditId = $stA->insert_id;
  $stA->close();

  // ---------- find tables containing client_id ----------
  $dbRes = $link->query("SELECT DATABASE() AS db");
  $dbRow = $dbRes ? $dbRes->fetch_assoc() : null;
  $dbName = $dbRow['db'] ?? null;
  if (!$dbName) throw new Exception("Could not detect database name.");

  $q = $link->prepare("
    SELECT TABLE_NAME
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = ?
      AND COLUMN_NAME = 'client_id'
  ");
  if (!$q) throw new Exception("INFORMATION_SCHEMA prepare failed: " . $link->error);

  $q->bind_param("s", $dbName);
  $q->execute();
  $r = $q->get_result();

  $tables = [];
  while ($row = $r->fetch_assoc()) {
    $t = $row['TABLE_NAME'];
    if ($t === 'patient_deletion_audit') continue; // exclude audit itself
    if ($t === 'users') continue; // do not touch users
    $tables[] = $t;
  }
  $q->close();

  // ---------- delete from each table ----------
  foreach ($tables as $t) {
    $sql = "DELETE FROM `$t` WHERE client_id = ?";
    $stD = $link->prepare($sql);
    if (!$stD) continue;

    $stD->bind_param("i", $client_id);
    $stD->execute();
    $affected = $stD->affected_rows;
    $stD->close();

    if ($affected > 0) {
      $deletedTables[] = ['table' => $t, 'deleted_rows' => $affected];
    }
  }

  // ---------- update audit row ----------
  $deletedTablesJson = json_encode($deletedTables, JSON_UNESCAPED_UNICODE);

  $stU = $link->prepare("UPDATE patient_deletion_audit SET deleted_tables=? WHERE id=? LIMIT 1");
  if ($stU) {
    $stU->bind_param("si", $deletedTablesJson, $auditId);
    $stU->execute();
    $stU->close();
  }

  $link->commit();

  json_out([
    'status' => 'success',
    'message' => 'Patient deleted permanently.',
    'client_id' => $client_id,
    'deleted_tables' => $deletedTables
  ]);

} catch (Exception $e) {
  $link->rollback();
  json_out([
    'status' => 'error',
    'message' => $e->getMessage()
  ], 500);
}
