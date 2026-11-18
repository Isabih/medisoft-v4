<?php
// app/api/delete_patient_permanent.php
if (session_status() === PHP_SESSION_NONE) session_start();

header("Content-Type: application/json; charset=utf-8");

function out($code, $payload) {
  http_response_code($code);
  echo json_encode($payload);
  exit;
}

if (empty($_SESSION["name"])) {
  out(401, ["status" => "error", "message" => "Not logged in"]);
}

// CSRF
$csrfHeader = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";
$csrfSess   = $_SESSION["csrf_token"] ?? "";
if (!$csrfSess || !$csrfHeader || !hash_equals($csrfSess, $csrfHeader)) {
  out(403, ["status" => "error", "message" => "CSRF failed"]);
}

// Authorization (adjust if needed)
$levels = (string)($_SESSION["levels"] ?? "");
$post   = strtolower((string)($_SESSION["post"] ?? ""));
$allowed = ($levels === "1" || $post === "admin" || $post === "superadmin");
if (!$allowed) {
  out(403, ["status" => "error", "message" => "Not authorized"]);
}

require_once __DIR__ . "/../../link.php"; // adjust if needed

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function columnExists($link, $table, $column) {
  $sql = "
    SELECT 1
      FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = ?
       AND COLUMN_NAME = ?
     LIMIT 1
  ";
  $st = $link->prepare($sql);
  $st->bind_param("ss", $table, $column);
  $st->execute();
  $ok = (bool)$st->get_result()->fetch_row();
  $st->close();
  return $ok;
}

// Read JSON input
$raw = file_get_contents("php://input") ?: "";
$body = json_decode($raw, true);
if (!is_array($body)) out(400, ["status"=>"error","message"=>"Invalid JSON body"]);

$incoming = trim((string)($body["patient_id"] ?? $body["client_id"] ?? ""));
if ($incoming === "" || !ctype_digit($incoming)) {
  out(400, ["status"=>"error","message"=>"patient_id/client_id is required"]);
}
$cid = (int)$incoming;

// ✅ Detect correct PK column in clients table
$clientsPk = null;
if (columnExists($link, "clients", "patient_id")) $clientsPk = "patient_id";
else if (columnExists($link, "clients", "client_id")) $clientsPk = "client_id";
else out(500, ["status"=>"error","message"=>"Could not find patient_id or client_id in clients table"]);

try {
  $link->begin_transaction();

  // Fetch patient snapshot (use dynamic PK column)
  $sql = "
    SELECT
      `$clientsPk` AS patient_key,
      nida, upid, beneficiary, chef, age, sex, insurance
    FROM clients
    WHERE `$clientsPk` = ?
    LIMIT 1
  ";
  $st = $link->prepare($sql);
  $st->bind_param("i", $cid);
  $st->execute();
  $patient = $st->get_result()->fetch_assoc();
  $st->close();

  if (!$patient) {
    $link->rollback();
    out(404, ["status"=>"error","message"=>"Patient not found"]);
  }

  // ✅ Delete related rows (these tables use client_id in your DB)
  $tablesToDelete = [
    ["lab_results", "client_id"],
    ["evaluations", "client_id"],
    ["diag_client", "client_id"],
    ["doctors_notes", "client_id"],
    ["encounter_patients", "client_id"],
    ["encounter_patient_logs", "client_id"],
    ["insurance_patients", "client_id"],
    ["ncds", "client_id"],
  ];

  $deletedTables = [];
  foreach ($tablesToDelete as $t) {
    [$table, $col] = $t;

    // if column doesn't exist in that table, skip safely
    if (!columnExists($link, $table, $col)) continue;

    $sql = "DELETE FROM `$table` WHERE `$col` = ?";
    $st = $link->prepare($sql);
    $st->bind_param("i", $cid);
    $st->execute();
    $affected = $st->affected_rows;
    $st->close();

    if ($affected > 0) $deletedTables[] = ["table" => $table, "rows" => $affected];
  }

  // Insert audit row (matches your columns)
  $deleted_by_user_id   = (int)($_SESSION["user_id"] ?? 0);
  $deleted_by_username  = (string)($_SESSION["username"] ?? $_SESSION["name"] ?? "");
  $deleted_by_fullname  = (string)($_SESSION["name"] ?? "");
  $deleted_by_levels    = (string)($_SESSION["levels"] ?? "");
  $deleted_by_post      = (string)($_SESSION["post"] ?? "");
  $deleted_reason       = trim((string)($body["reason"] ?? "Manual permanent delete from patient list"));
  $deleted_ip           = (string)($_SERVER["REMOTE_ADDR"] ?? "");
  $deleted_tables_json  = json_encode($deletedTables, JSON_UNESCAPED_UNICODE);
  $patient_snapshot     = json_encode($patient, JSON_UNESCAPED_UNICODE);

  $nida = (string)($patient["nida"] ?? "");
  $upid = (string)($patient["upid"] ?? "");

  $st = $link->prepare("
    INSERT INTO patient_deletion_audit
      (client_id, nida, upid,
       deleted_by_user_id, deleted_by_username, deleted_by_fullname,
       deleted_by_levels, deleted_by_post,
       deleted_reason, deleted_ip, deleted_tables, patient_snapshot)
    VALUES
      (?, ?, ?,
       ?, ?, ?,
       ?, ?,
       ?, ?, ?, ?)
  ");

  $st->bind_param(
    "ississssssss",
    $cid, $nida, $upid,
    $deleted_by_user_id, $deleted_by_username, $deleted_by_fullname,
    $deleted_by_levels, $deleted_by_post,
    $deleted_reason, $deleted_ip, $deleted_tables_json, $patient_snapshot
  );
  $st->execute();
  $st->close();

  // Finally delete patient row from clients using correct PK
  $sql = "DELETE FROM clients WHERE `$clientsPk` = ? LIMIT 1";
  $st = $link->prepare($sql);
  $st->bind_param("i", $cid);
  $st->execute();
  $st->close();

  $link->commit();

  out(200, ["status"=>"success","message"=>"Deleted permanently", "deleted_tables"=>$deletedTables, "pk"=>$clientsPk]);

} catch (Throwable $e) {
  if (isset($link)) $link->rollback();
  out(500, ["status"=>"error","message"=>$e->getMessage()]);
}
