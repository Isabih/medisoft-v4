<?php
// app/api/ncds/delete_patient_permanently.php
error_reporting(0);
ini_set('display_errors', 0);

session_start();
require_once __DIR__ . "/../../../link.php";

function redirect_back(string $msg, string $type = 'success') {
  $_SESSION['flash_msg'] = $msg;
  $_SESSION['flash_type'] = $type;
  $back = $_SERVER['HTTP_REFERER'] ?? '/';
  header("Location: " . $back);
  exit;
}

function json_out(int $code, array $payload) {
  http_response_code($code);
  header("Content-Type: application/json");
  echo json_encode($payload);
  exit;
}

$isRedirect = isset($_POST['redirect']) && $_POST['redirect'] == '1';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  if ($isRedirect) redirect_back("Method not allowed", "error");
  json_out(405, ["ok" => false, "message" => "Method not allowed"]);
}

// CSRF
$csrf = (string)($_POST["csrf"] ?? "");
if (empty($_SESSION["csrf_token"]) || !hash_equals($_SESSION["csrf_token"], $csrf)) {
  if ($isRedirect) redirect_back("Invalid CSRF token", "error");
  json_out(419, ["ok" => false, "message" => "Invalid CSRF token"]);
}

// Inputs
$client_id = (int)($_POST["client_id"] ?? 0);
$reason    = trim((string)($_POST["reason"] ?? ""));
$confirm   = trim((string)($_POST["confirm"] ?? ""));

if ($client_id <= 0) {
  if ($isRedirect) redirect_back("Missing client_id", "error");
  json_out(422, ["ok" => false, "message" => "Missing client_id"]);
}
if (mb_strlen($reason) < 5) {
  if ($isRedirect) redirect_back("Reason required (min 5 chars)", "error");
  json_out(422, ["ok" => false, "message" => "Reason required (min 5 chars)"]);
}
if ($confirm !== "DELETE") {
  if ($isRedirect) redirect_back("Type DELETE to confirm", "error");
  json_out(422, ["ok" => false, "message" => "Type DELETE to confirm"]);
}

// Auth
$sessionName   = (string)($_SESSION["name"] ?? "");
$sessionUserId = (int)($_SESSION["user_id"] ?? 0);

if ($sessionName === "" && $sessionUserId <= 0) {
  if ($isRedirect) redirect_back("Not authenticated", "error");
  json_out(401, ["ok" => false, "message" => "Not authenticated"]);
}

// Load user from DB
$user = null;

if ($sessionUserId > 0) {
  $q = mysqli_query($link, "SELECT id, fullname, username, levels, post FROM users WHERE id={$sessionUserId} LIMIT 1");
  if ($q) $user = mysqli_fetch_assoc($q);
}

if (!$user && $sessionName !== "") {
  $sn = mysqli_real_escape_string($link, $sessionName);
  $q = mysqli_query($link, "SELECT id, fullname, username, levels, post FROM users WHERE username='{$sn}' OR fullname='{$sn}' LIMIT 1");
  if ($q) $user = mysqli_fetch_assoc($q);
  if ($user) {
    $_SESSION["user_id"] = (int)$user["id"];
    $_SESSION["levels"]  = (string)$user["levels"];
    $_SESSION["post"]    = (string)$user["post"];
  }
}

if (!$user) {
  if ($isRedirect) redirect_back("Unauthorized user", "error");
  json_out(403, ["ok" => false, "message" => "Unauthorized user"]);
}

// Authorization
$levels = strtolower(trim((string)($user["levels"] ?? "")));
$post   = strtolower(trim((string)($user["post"] ?? "")));
$allowedLevels = ["admin", "superadmin"];
$isAllowed = in_array($levels, $allowedLevels, true) || (strpos($post, "admin") !== false);

if (!$isAllowed) {
  if ($isRedirect) redirect_back("Not allowed to delete patients", "error");
  json_out(403, ["ok" => false, "message" => "Not allowed to permanently delete patients"]);
}

// Find DB name
$dbRow = mysqli_fetch_assoc(mysqli_query($link, "SELECT DATABASE() AS db"));
$db = (string)($dbRow["db"] ?? "");
if ($db === "") {
  if ($isRedirect) redirect_back("Cannot detect DB", "error");
  json_out(500, ["ok" => false, "message" => "Cannot detect DB"]);
}

mysqli_begin_transaction($link);

try {
  // Fetch patient
  $pid = (int)$client_id;
  $q = mysqli_query($link, "SELECT * FROM clients WHERE client_id={$pid} LIMIT 1");
  $patient = $q ? mysqli_fetch_assoc($q) : null;

  if (!$patient) {
    mysqli_rollback($link);
    if ($isRedirect) redirect_back("Patient not found", "error");
    json_out(404, ["ok" => false, "message" => "Patient not found"]);
  }

  $nida = (string)($patient["nida"] ?? "");
  $upid = (string)($patient["upid"] ?? "");
  $snapshot = json_encode($patient, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

  // Discover all tables with client_id
  $tables = [];
  $stmt = mysqli_prepare($link, "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=? AND COLUMN_NAME='client_id'");
  mysqli_stmt_bind_param($stmt, "s", $db);
  mysqli_stmt_execute($stmt);
  $res = mysqli_stmt_get_result($stmt);
  while ($row = mysqli_fetch_assoc($res)) $tables[] = $row["TABLE_NAME"];
  mysqli_stmt_close($stmt);

  $skip = ["clients", "patient_deletion_audit"];
  $deletedCounts = [];

  foreach ($tables as $t) {
    if (in_array($t, $skip, true)) continue;
    $tSafe = str_replace("`", "", $t);
    $sql = "DELETE FROM `{$tSafe}` WHERE client_id=?";
    $st = mysqli_prepare($link, $sql);
    if (!$st) continue;
    mysqli_stmt_bind_param($st, "i", $pid);
    mysqli_stmt_execute($st);
    $deletedCounts[$tSafe] = mysqli_stmt_affected_rows($st);
    mysqli_stmt_close($st);
  }

  // Delete from clients
  mysqli_query($link, "DELETE FROM clients WHERE client_id={$pid} LIMIT 1");
  if (mysqli_affected_rows($link) < 1) {
    mysqli_rollback($link);
    if ($isRedirect) redirect_back("Failed deleting patient", "error");
    json_out(500, ["ok" => false, "message" => "Failed deleting patient"]);
  }

  // Audit (if table exists)
  $ip = (string)($_SERVER["REMOTE_ADDR"] ?? "");
  $tablesJson = json_encode($deletedCounts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  $uid = (int)($user["id"] ?? 0);
  $uname = (string)($user["username"] ?? "");
  $fname = (string)($user["fullname"] ?? "");
  $lev = (string)($user["levels"] ?? "");
  $po = (string)($user["post"] ?? "");

  mysqli_query($link, "CREATE TABLE IF NOT EXISTS patient_deletion_audit (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    client_id BIGINT NOT NULL,
    nida VARCHAR(64) NULL,
    upid VARCHAR(64) NULL,
    deleted_by_user_id INT(11) NOT NULL,
    deleted_by_username VARCHAR(50) NULL,
    deleted_by_fullname VARCHAR(80) NULL,
    deleted_by_levels VARCHAR(40) NULL,
    deleted_by_post VARCHAR(40) NULL,
    deleted_reason TEXT NOT NULL,
    deleted_ip VARCHAR(64) NULL,
    deleted_tables LONGTEXT NULL,
    patient_snapshot LONGTEXT NULL,
    deleted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (client_id),
    INDEX (deleted_by_user_id),
    INDEX (deleted_at)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

  $stmt = mysqli_prepare($link, "INSERT INTO patient_deletion_audit
    (client_id,nida,upid,deleted_by_user_id,deleted_by_username,deleted_by_fullname,deleted_by_levels,deleted_by_post,deleted_reason,deleted_ip,deleted_tables,patient_snapshot)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
  if ($stmt) {
    mysqli_stmt_bind_param($stmt, "ississssssss",
      $pid, $nida, $upid,
      $uid, $uname, $fname, $lev, $po,
      $reason, $ip, $tablesJson, $snapshot
    );
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
  }

  mysqli_commit($link);

  if ($isRedirect) redirect_back("Patient permanently deleted ✅", "success");
  json_out(200, ["ok" => true, "message" => "Patient permanently deleted"]);

} catch (Throwable $e) {
  mysqli_rollback($link);
  if ($isRedirect) redirect_back("Server error while deleting", "error");
  json_out(500, ["ok" => false, "message" => "Server error"]);
}
