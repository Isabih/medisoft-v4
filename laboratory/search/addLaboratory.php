<?php
/**
 * addLaboratory.php - add one examination to a patient's orders for the day.
 * Same tables, tariff rules and response text as before; prepared statements,
 * typed inputs, session guard. (The unreachable voucher block that referenced
 * undefined variables, and the includes of files that do not exist, are gone.)
 *   POST act, actid, labo, code, insu, date, service
 */
require_once __DIR__ . '/../php/lab_auth.php';
require_once("dbcontroller.php");
require_once __DIR__ . '/../php/lab_view_helpers.php';

if (!isset($_POST['labo'])) {
  exit;
}

$prod    = (int) ($_POST['actid'] ?? 0);
$id      = (int) ($_POST['code'] ?? 0);
$insu    = trim((string) ($_POST['insu'] ?? ''));
$date    = lab_date($_POST['date'] ?? '', '');
$service = (int) ($_POST['service'] ?? 0);
$user    = (string) ($_SESSION['name'] ?? '');

if ($prod <= 0 || $id <= 0 || $date === '') {
  http_response_code(400);
  echo 'Error: missing exam, patient or date.';
  exit;
}

/* Current user id from the session name (as before). */
$stmt = $link->prepare("SELECT id FROM users WHERE fullname = ?");
$stmt->bind_param('s', $user);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
if (!$row) {
  die('Error in the SELECT query' . mysqli_error($link));
}
$uid = (int) $row['id'];

/* Already ordered today by this user? */
$stmt = $link->prepare("SELECT client_id, item, type, quantity, unityp, date, insured, user FROM orders WHERE type IN('laboratoire','consultation') AND quantity=1 AND item = ? AND client_id = ? AND date = ? AND user = ?");
$stmt->bind_param('iisi', $prod, $id, $date, $uid);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
  echo 'This Exam is already Added !!!';
  exit;
}

/* Tariff by insurance - unchanged mapping. */
$stmt = $link->prepare("SELECT type, ta, tb, tc, td, te, insured FROM acts WHERE act_id = ?");
$stmt->bind_param('i', $prod);
$stmt->execute();
$rowp = $stmt->get_result()->fetch_assoc();
if (!$rowp) {
  die('Could not get data: unknown act');
}
$ta = $rowp['ta']; $tb = $rowp['tb']; $tc = $rowp['tc']; $td = $rowp['td']; $te = $rowp['te'];
$insured = $rowp['insured'];
$type = $rowp['type'];

$tarif = 0;
switch ($insu) {
  case "MUSA":         $tarif = $ta; break;
  case "MEDIPLAN":     $tarif = $td; break;
  case "SANLAM":       $tarif = $td; break;
  case "RADIANT":      $tarif = $td; break;
  case "RSSB":         $tarif = $tc; break;
  case "MMI":          $tarif = $tb; break;
  case "UR":           $tarif = $tb; break;
  case "INDIGENT":     $tarif = $te; break;
  case "COMPASSION":   $tarif = $te; break;
  case "PRIVE":        $tarif = $te; break;
  case "PRIME":        $tarif = $td; break;
  case "UBF":          $tarif = $td; break;
  case "ALIGHT/UNHCR": $tarif = $ta; break;
  case "PRISONER":     $tarif = $te; break;
  case "EDEN CARE":    $tarif = $td; break;
  default: // No Insurance
}
$tarif  = (float) $tarif;
$status = 'finished';
$period = date("F-Y", strtotime($date));

/* 18 Dec 2026: every exam is saved with the service the patient comes from. When the lab page was opened without a
   service (service 0 = no service), take the service of the patient's other orders that day, else the service of the
   day's queue ticket (clientts). Only if none is found does it stay 0. */
if ($service <= 0) {
  $stmt = $link->prepare("SELECT service FROM orders WHERE client_id = ? AND date = ? AND service > 0 AND (deleted IS NULL OR deleted = 0) ORDER BY order_id DESC LIMIT 1");
  $stmt->bind_param('is', $id, $date);
  $stmt->execute();
  $r = $stmt->get_result()->fetch_assoc();
  if ($r) $service = (int) $r['service'];
}
if ($service <= 0) {
  $stmt = $link->prepare("SELECT service_id FROM clientts WHERE client_id = ? AND date = ? AND service_id > 0 ORDER BY service_id LIMIT 1");
  if ($stmt) {
    $stmt->bind_param('is', $id, $date);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    if ($r) $service = (int) $r['service_id'];
  }
}

$stmt = $link->prepare("INSERT INTO orders (client_id, item, type, unityp, service, period, date, status, insured, user) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param('iisdissssi', $id, $prod, $type, $tarif, $service, $period, $date, $status, $insured, $uid);
if (!$stmt->execute()) {
  echo 'Error: could not add the examination. ' . $stmt->error;
  exit;
}

$stmt = $link->prepare("UPDATE orders SET service = ? WHERE item = ? AND client_id = ? AND date = ? AND user = ?");
$stmt->bind_param('iiisi', $service, $prod, $id, $date, $uid);
$stmt->execute();

$_SESSION['prod'] = $prod;
echo 'Added';
