<?php
//error reporting scripts


error_reporting(E_ALL);



include __DIR__ . '/../link.php';
require_once __DIR__ . '/php/laboratory_payment_guard.php';
session_start();
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $dalt = urlencode($_POST["dataResult"]);
  $dataComment = $_POST["dataComment"];
  $date = $_POST["dataDate"];
  $plus = "";
  $search = array('@', '#', '&', '*', '(', ')', ':');
  $dataResult = str_replace($plus, '', $dalt);
  $id = $_POST["dataId"];
  $act = $_POST["dataAct"];
  $user1 = urlencode($_POST["dataUser"]);
  $service = $_POST["dataService"];
  $user = $_SESSION["user_id"];

  // Enforce the same current payment rule on the backend.
  $paymentState = getLaboratoryPaymentState(
    $link,
    (int) $id,
    (string) $date
  );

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
  
  if ($dataResult == 2) {
    $checkQuery = "SELECT * FROM lab_results WHERE exam_id = '$act' AND client_id=$id AND date='$date'";
    $result = $link->query($checkQuery);

    if ($result->num_rows > 0) {
      if ($act == 14 || $act == 241)
        $updateQuery = "UPDATE lab_results SET pos_neg_result = '$dataResult',comment = '$dataResult' WHERE exam_id = '$act' AND date='$date' AND client_id=$id";
      else
        $updateQuery = "UPDATE lab_results SET pos_neg_result = '$dataResult',comment = '$dataComment' WHERE exam_id = '$act' AND date='$date' AND client_id=$id";

      if ($link->query($updateQuery) === TRUE) {
        echo "Record updated successfully";
      } else {
        echo "Error updating record: " . $link->error;
      }
    } else {
      if ($act == 14 || $act == 241)
        $insertQuery = "INSERT INTO lab_results (client_id, exam_id, pos_neg_result, comment, date, exam, service, lab_tech) VALUES ($id, '$act', '$dataResult', '$dataResult', '$date', '$user1', '$service', '$user')";
      else
        $insertQuery = "INSERT INTO lab_results (client_id, exam_id, pos_neg_result, comment, date, exam, service, lab_tech) VALUES ($id, '$act', '$dataResult', '$dataComment', '$date', '$user1', '$service', '$user')";

      if ($link->query($insertQuery) === TRUE) {
        if ($service == 10) {
          echo "<script>console.log('Service is 10 - NCDS insert expected');</script>";
        } else {
          echo "<script>console.log('Service is not 10');</script>";
        }
      } else {
        echo "Error: " . $insertQuery . "<br>" . $link->error;
      }
    }
  } else {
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
    } else {
      if ($act == 14 || $act == 241)
        $insertQuery = "INSERT INTO lab_results (client_id, exam_id, pos_neg_result, comment, date, exam, service, lab_tech) VALUES ($id, '$act', '$dataResult', '$dataResult', '$date', '$user1', '$service', '$user')";
      else
        $insertQuery = "INSERT INTO lab_results (client_id, exam_id, pos_neg_result, comment, date, exam, service, lab_tech) VALUES ($id, '$act', '$dataResult', '$dataComment', '$date', '$user1', '$service', '$user')";

      if ($link->query($insertQuery) === TRUE) {
        if ($service == 10) {
          $examIdsWithMois = [119, 243, 296];
          $client_id = $id;
          $exam_id = $act;
          $mois = 99;

          if (in_array((int)$exam_id, $examIdsWithMois)) {
            $query = "SELECT MIN(date) as first_date FROM ncds WHERE client_id = ? AND exam_id = ?";
            $stmtCheck = $link->prepare($query);
            $stmtCheck->bind_param("ii", $client_id, $exam_id);
            $stmtCheck->execute();
            $result = $stmtCheck->get_result();
            $row = $result->fetch_assoc();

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

          // 🌟 Set vitael_id based on exam_id
          switch ((int)$exam_id) {
            case 119:
              $vitael_id = 24;
              break;
            case 243:
              $vitael_id = 22;
              break;
            case 295:
              $vitael_id = 23;
              break;
            default:
              $vitael_id = NULL;
          }

          // Other required NCDS fields
          $date_admission  = $date;
          $date_erollement = NULL;
          $type            = NULL;
          $value           = 0;
          $commentN        = NULL;
          $date_debut      = NULL;
          $date_raison     = NULL;
          $ttt             = NULL;

          $insertNcds = "INSERT INTO ncds (client_id, date, date_admission, date_erollement, type, vitael_id, value, comment, exam_id, date_debut, date_raison, ttt, mois) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

          $stmt2 = $link->prepare($insertNcds);

          if (!$stmt2) {
            echo "Prepare for ncds failed: " . $link->error;
          } else {
            $stmt2->bind_param(
              "isssssiiisssi",
              $client_id,
              $date,
              $date_admission,
              $date_erollement,
              $type,
              $vitael_id,
              $value,
              $commentN,
              $exam_id,
              $date_debut,
              $date_raison,
              $ttt,
              $mois
            );


            if ($stmt2->execute()) {
              echo "ncds insert successful with mois = $mois.<br>";
            } else {
              echo "ncds insert failed: " . $stmt2->error;
            }
          }
        }
      } else {
        echo "Error: " . $insertQuery . "<br>" . $link->error;
      }
    }
  }
}

// Close the database connection
$link->close();