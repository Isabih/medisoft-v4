<?php
/**
 * process.php - save one laboratory result (called by assets/js/lab.js).
 *
 * Same decision tree, same tables and same response texts as before; every
 * statement is now a prepared statement and every input is typed.
 *   POST dataResult, dataComment, dataId, dataDate, dataAct, dataUser, dataService
 */
error_reporting(E_ALL);

require_once __DIR__ . '/php/lab_auth.php';          // 401 when there is no session
include __DIR__ . '/../link.php';
require_once __DIR__ . '/php/laboratory_payment_guard.php';
require_once __DIR__ . '/php/lab_view_helpers.php';
require_once __DIR__ . '/php/lab_status.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  http_response_code(405);
  exit;
}

$dataResult  = trim((string) ($_POST["dataResult"] ?? ''));   // '1' | '3' | '2' | '4' | blood group 'A+' ...
$dataComment = (string) ($_POST["dataComment"] ?? '');
$date        = lab_date($_POST["dataDate"] ?? '', '');
$id          = (int) ($_POST["dataId"] ?? 0);
$act         = (int) ($_POST["dataAct"] ?? 0);
$user1       = urlencode((string) ($_POST["dataUser"] ?? ''));  // kept: the `exam` column has always stored it this way
$service     = (int) ($_POST["dataService"] ?? 0);
$user        = (string) ($_SESSION["user_id"] ?? '');

if ($date === '' || $id <= 0 || $act <= 0) {
  http_response_code(400);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(['status' => 'error', 'code' => 'BAD_REQUEST', 'message' => 'Missing patient, exam or date.']);
  exit;
}

/* Workflow gate: the visit must have been received (samples collected) and the test must not be rejected. */
$visit = lab_status_of($link, $id, $date);
if (!$visit['received']) {
  http_response_code(409);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(['status' => 'error', 'code' => 'NOT_RECEIVED', 'message' => 'Receive the patient and collect the samples before entering results.']);
  exit;
}
if (isset($visit['rejected'][$act])) {
  http_response_code(409);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(['status' => 'error', 'code' => 'REJECTED', 'message' => 'This examination was rejected. Reopen it before entering a result.']);
  exit;
}

// Enforce the same current payment rule on the backend.
$paymentState = getLaboratoryPaymentState($link, $id, $date);
if ($paymentState['private'] === true && $paymentState['locked'] === true) {
  http_response_code(403);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode([
    'status' => 'error',
    'code' => 'PAYMENT_REQUIRED',
    'message' => 'This private patient has unpaid laboratory examinations.'
  ]);
  exit;
}

$isBloodGroup = ($act == 14 || $act == 241);
// For blood-group exams the comment mirrors the result, as before.
$commentToStore = $isBloodGroup ? $dataResult : $dataComment;

function lab_run(mysqli $link, string $sql, string $types, array $params)
{
  $stmt = $link->prepare($sql);
  if (!$stmt) {
    return false;
  }
  $stmt->bind_param($types, ...$params);
  $ok = $stmt->execute();
  return $ok ? $stmt : false;
}

if ($dataResult == 2) {
  /* ---- "Others" / numeric value ---- */
  $check = lab_run($link, "SELECT exam_id FROM lab_results WHERE exam_id = ? AND client_id = ? AND date = ?", 'iis', [$act, $id, $date]);
  $exists = $check && $check->get_result()->num_rows > 0;

  if ($exists) {
    $upd = lab_run($link, "UPDATE lab_results SET pos_neg_result = ?, comment = ? WHERE exam_id = ? AND date = ? AND client_id = ?", 'ssisi', [$dataResult, $commentToStore, $act, $date, $id]);
    echo $upd ? "Record updated successfully" : "Error updating record: " . $link->error;
  } else {
<<<<<<< HEAD
    $ins = lab_run($link, "INSERT INTO lab_results (client_id, exam_id, pos_neg_result, comment, date, exam, service, lab_tech) VALUES (?, ?, ?, ?, ?, ?, ?, ?)", 'iissssis', [$id, $act, $dataResult, $commentToStore, $date, $user1, $service, $user]);
    if ($ins) {
      echo $service == 10 ? "<script>console.log('Service is 10 - NCDS insert expected');</script>" : "<script>console.log('Service is not 10');</script>";
=======
    // Was: joined to `orders` and required lab_results.date = orders.date to
    // find an existing row. That join could miss an already-saved result
    // (e.g. order date vs. result date drift), pushing a re-save into the
    // INSERT branch below against a row that already exists - the update
    // would then silently fail, since the front end never checks the
    // response body. Use the same, simpler existence check already used
    // above for the "Others" (dataResult == 2) case.
    $checkQuery = "SELECT * FROM lab_results WHERE exam_id = '$act' AND client_id=$id AND date='$date'";
    $result = $link->query($checkQuery);

    if ($result->num_rows > 0) {
      if ($act == 14 || $act == 241)
        $updateQuery = mysqli_query($link, "UPDATE lab_results SET comment = '$dataResult', pos_neg_result = '$dataResult' WHERE exam_id = '$act' AND date = '$date' AND client_id = $id");
      else
        $updateQuery = mysqli_query($link, "UPDATE lab_results SET comment = '$dataComment', pos_neg_result = '$dataResult' WHERE exam_id = '$act' AND date = '$date' AND client_id = $id");

      if ($updateQuery === TRUE) {
        echo "Record updated successfully";
      } else {
        echo "Error updating record: " . $link->error;
      }
>>>>>>> b848c9a56435597b59b8201d8ade80bcdc6959b8
    } else {
      echo "Error: insert failed<br>" . $link->error;
    }
  }
} else {
  /* ---- Positif / Negatif / Not done / blood group ---- */
  $check = lab_run($link, "SELECT lab_results.exam_id FROM lab_results, orders WHERE lab_results.client_id = orders.client_id AND exam_id = ? AND lab_results.client_id = ? AND lab_results.date = ? AND lab_results.date = orders.date AND orders.client_id = ?", 'iisi', [$act, $id, $date, $id]);
  $exists = $check && $check->get_result()->num_rows > 0;

  if ($exists) {
    $upd = lab_run($link, "UPDATE lab_results SET comment = ?, pos_neg_result = ? WHERE exam_id = ? AND date = ? AND client_id = ?", 'ssisi', [$commentToStore, $dataResult, $act, $date, $id]);
    echo $upd ? "Record updated successfully" : "Error updating record: " . $link->error;
  } else {
    $ins = lab_run($link, "INSERT INTO lab_results (client_id, exam_id, pos_neg_result, comment, date, exam, service, lab_tech) VALUES (?, ?, ?, ?, ?, ?, ?, ?)", 'iissssis', [$id, $act, $dataResult, $commentToStore, $date, $user1, $service, $user]);
    if (!$ins) {
      echo "Error: insert failed<br>" . $link->error;
    } elseif ($service == 10) {
      /* NCDs side-effect - unchanged logic (was already parameterised). */
      $examIdsWithMois = [119, 243, 296];
      $client_id = $id;
      $exam_id = $act;
      $mois = 99;

      if (in_array((int)$exam_id, $examIdsWithMois)) {
        $stmtCheck = $link->prepare("SELECT MIN(date) as first_date FROM ncds WHERE client_id = ? AND exam_id = ?");
        $stmtCheck->bind_param("ii", $client_id, $exam_id);
        $stmtCheck->execute();
        $row = $stmtCheck->get_result()->fetch_assoc();

        if (!$row || !$row['first_date']) {
          $mois = 0;
        } else {
          $firstDateObj = new DateTime($row['first_date']);
          $currentDateObj = new DateTime($date);
          $interval = $firstDateObj->diff($currentDateObj);
          $months = ($interval->y * 12) + $interval->m;
          $mois = floor($months / 3);
        }
      }

      switch ((int)$exam_id) {
        case 119: $vitael_id = 24; break;
        case 243: $vitael_id = 22; break;
        case 295: $vitael_id = 23; break;
        default:  $vitael_id = NULL;
      }

      $date_admission  = $date;
      $date_erollement = NULL;
      $type            = NULL;
      $value           = 0;
      $commentN        = NULL;
      $date_debut      = NULL;
      $date_raison     = NULL;
      $ttt             = NULL;

      $stmt2 = $link->prepare("INSERT INTO ncds (client_id, date, date_admission, date_erollement, type, vitael_id, value, comment, exam_id, date_debut, date_raison, ttt, mois) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
      if (!$stmt2) {
        echo "Prepare for ncds failed: " . $link->error;
      } else {
        $stmt2->bind_param("isssssiiisssi", $client_id, $date, $date_admission, $date_erollement, $type, $vitael_id, $value, $commentN, $exam_id, $date_debut, $date_raison, $ttt, $mois);
        if ($stmt2->execute()) {
          echo "ncds insert successful with mois = $mois.<br>";
        } else {
          echo "ncds insert failed: " . $stmt2->error;
        }
      }
    }
  }
}

$link->close();
