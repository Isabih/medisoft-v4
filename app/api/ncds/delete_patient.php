<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . "/../../link.php"; // $link mysqli

// ---------- 1) Auth ----------
if (empty($_SESSION['user_id'])) {
  http_response_code(401);
  echo json_encode(["status" => "error", "message" => "Unauthorized"]);
  exit;
}

// ---------- 2) CSRF ----------
$csrf = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
  http_response_code(403);
  echo json_encode(["status" => "error", "message" => "Invalid CSRF token"]);
  exit;
}

// ---------- 3) Permission (adjust to your system) ----------
$levels = (string)($_SESSION['levels'] ?? '');
$post   = (string)($_SESSION['post'] ?? '');

// Example: allow only admins/superusers
$isAdmin = (stripos($levels, 'admin') !== false) || (stripos($post, 'admin') !== false) || ($levels === '1');

if (!$isAdmin) {
  http_response_code(403);
  echo json_encode(["status" => "error", "message" => "Not allowed"]);
  exit;
}

// ---------- 4) Inputs ----------
$patient_id = trim($_POST['patient_id'] ?? '');
$reason     = trim($_POST['reason'] ?? '');

if ($patient_id === '' || $reason === '') {
  http_response_code(422);
  echo json_encode(["status" => "error", "message" => "patient_id and reason are required"]);
  exit;
}

$deleted_by = (int)$_SESSION['user_id'];
$ip         = $_SERVER['REMOTE_ADDR'] ?? '';
$ua         = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250);

// ---------- helpers ----------
function hasColumn(mysqli $link, string $table, string $col): bool {
  $sql = "SELECT 1
            FROM information_schema.columns
           WHERE table_schema = DATABASE()
             AND table_name = ?
             AND column_name = ?
           LIMIT 1";
  $st = $link->prepare($sql);
  if (!$st) return false;
  $st->bind_param("ss", $table, $col);
  $st->execute();
  $st->store_result();
  $ok = $st->num_rows > 0;
  $st->close();
  return $ok;
}

function deleteBy(mysqli $link, string $table, string $col, string $patient_id): void {
  $sql = "DELETE FROM `$table` WHERE `$col` = ?";
  $st = $link->prepare($sql);
  if (!$st) throw new Exception("Prepare failed for $table.$col");
  $st->bind_param("s", $patient_id);
  $st->execute();
  $st->close();
}

// ---------- 5) Start TX ----------
$link->begin_transaction();

try {
  // 5.1 Fetch patient (clients is your main source in list_patient.js)
  $st = $link->prepare("SELECT patient_id, nida, beneficiary, chef FROM clients WHERE patient_id = ? LIMIT 1");
  $st->bind_param("s", $patient_id);
  $st->execute();
  $patient = $st->get_result()->fetch_assoc();
  $st->close();

  if (!$patient) {
    $link->rollback();
    echo json_encode(["status" => "error", "message" => "Patient not found in clients"]);
    exit;
  }

  // 5.2 Log into your existing audit table (patient_deletion_audit)
  // If your audit table column names differ, tell me and I’ll match them exactly.
  if (hasColumn($link, "patient_deletion_audit", "patient_id")) {
    // best guess columns; adjust if needed
    $cols = [
      "patient_id" => true,
      "deleted_by" => hasColumn($link, "patient_deletion_audit", "deleted_by"),
      "reason"     => hasColumn($link, "patient_deletion_audit", "reason"),
      "ip_address" => hasColumn($link, "patient_deletion_audit", "ip_address"),
      "user_agent" => hasColumn($link, "patient_deletion_audit", "user_agent"),
      "nida"       => hasColumn($link, "patient_deletion_audit", "nida"),
    ];

    $fields = ["patient_id"];
    $vals   = ["?"];
    $types  = "s";
    $binds  = [$patient_id];

    if ($cols["nida"])       { $fields[]="nida";       $vals[]="?"; $types.="s"; $binds[]=$patient["nida"] ?? ""; }
    if ($cols["deleted_by"]) { $fields[]="deleted_by"; $vals[]="?"; $types.="i"; $binds[]=$deleted_by; }
    if ($cols["reason"])     { $fields[]="reason";     $vals[]="?"; $types.="s"; $binds[]=$reason; }
    if ($cols["ip_address"]) { $fields[]="ip_address"; $vals[]="?"; $types.="s"; $binds[]=$ip; }
    if ($cols["user_agent"]) { $fields[]="user_agent"; $vals[]="?"; $types.="s"; $binds[]=$ua; }

    $sql = "INSERT INTO patient_deletion_audit (" . implode(",", $fields) . ")
            VALUES (" . implode(",", $vals) . ")";

    $st = $link->prepare($sql);
    if (!$st) throw new Exception("Prepare failed for audit insert");

    // bind_param dynamic
    $st->bind_param($types, ...$binds);
    $st->execute();
    $st->close();
  }

  // 5.3 Delete dependent data (ONLY if table contains the column)
  // We try common patient columns: patient_id, client_id, code, code1
  $tablesToClean = [
    // very likely patient-linked tables in your DB
    "appointement",
    "lab_results",
    "ncds",
    "insurance_patients",
    "maternal_records",
    "vitael_sign",
    "doctors_notes",
    "diag_client",
    "diag_client_s",
    "encounter_main",
    "encounter_patient_logs",
    "encounter_patients",
    "encounters",
    "facture",
    "receipt",
    "receipts",
    "orders",
    "patients",
    "upid_patients",
    "verification",
    "cbhi",
    "rssb",
    "recyclebin",
    // add more if you know they store patient_id/client_id
  ];

  $candidateCols = ["patient_id", "client_id", "code", "code1"];

  foreach ($tablesToClean as $t) {
    foreach ($candidateCols as $c) {
      if (hasColumn($link, $t, $c)) {
        deleteBy($link, $t, $c, $patient_id);
      }
    }
  }

  // 5.4 Finally delete the patient record permanently
  deleteBy($link, "clients", "patient_id", $patient_id);

  $link->commit();
  echo json_encode(["status" => "success", "message" => "Patient deleted permanently"]);

} catch (Throwable $e) {
  $link->rollback();
  http_response_code(500);
  echo json_encode(["status" => "error", "message" => "Server error", "detail" => $e->getMessage()]);
}
