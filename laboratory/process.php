<?php
include __DIR__ . '/../link.php';
session_start();
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $dalt = urlencode($_POST["dataResult"]);
  // $dataComment = urlencode($_POST["dataComment"]);
  $dataComment = $_POST["dataComment"];
  $date = $_POST["dataDate"];
  $plus = "";
  $search = array('@', '#', '&', '*', '(', ')', ':');
  // $dataComment = str_replace($plus,'',$dataR);
  $dataResult = str_replace($plus, '', $dalt);
  $id = $_POST["dataId"];
  $act = $_POST["dataAct"];
  $user1 = $_POST["dataUser"];
  $service = $_POST["dataService"];
  $user = $_SESSION["user_id"];
  // echo $act . '--' . $id . '--' . $date . '--' . $dataComment . '--' . $dataResult . '--' . $user . '--' . $service;
  // Check if the data already exists in the database
  if ($dataResult == 2) {

    $checkQuery = "SELECT * FROM lab_results WHERE exam_id = '$act' AND client_id=$id AND date='$date'";
    $result = $link->query($checkQuery);

    if ($result->num_rows > 0) {
      // Data exists, perform an update
      if ($act == 14 || $act == 241)
        $updateQuery = "UPDATE lab_results SET pos_neg_result = '$dataResult',comment = '$dataResult' WHERE exam_id = '$act' AND date='$date' AND client_id=$id";
      else
        $updateQuery = "UPDATE lab_results SET pos_neg_result = '$dataResult',comment = '$dataComment' WHERE exam_id = '$act' AND date='$date' AND client_id=$id";
      if ($link->query($updateQuery) === TRUE) {
        echo "Record updated successfully";
        // echo '1<br>1';
      } else {
        echo "Error updating record: " . $link->error;
      }
    } else {

      // Data doesn't exist, perform an insert
      if ($act == 14 || $act == 241)
        $insertQuery = "INSERT INTO lab_results (client_id, exam_id, pos_neg_result, comment, date,exam,service,lab_tech)  VALUES ($id,'$act','$dataResult','$dataResult','$date','$user1','$service','$user')";
      if ($service == 10) {
        // echo 'alert ("service 10")';
        error_log("Service is 10 and act is $act");
      } else
        $insertQuery = "INSERT INTO lab_results (client_id, exam_id, pos_neg_result, comment, date,exam,service,lab_tech)  VALUES ($id,'$act','$dataResult','$dataComment','$date','$user1','$service','$user')";
      if ($link->query($insertQuery) === TRUE) {
        if ($service == 10) {
          echo "<script>console.log('Service is 10 - NCDS insert expected');</script>";
        } else {
          echo "<script>console.log('Service is not 10');</script>";
        }
        $upids = mysqli_query($link, "SELECT upid FROM upids WHERE client_id='$id'");
        $upid =  mysqli_fetch_array($upids, MYSQLI_ASSOC);

        if ($upid == 0) {
          // echo '<script>alert("This Patient has no UPID")</script>';
        } else {
          $type_encounter = "observationlabo";
          $item_id = $act;
          include "../encounters/create_encounters.php";
        }
      } else {
        echo "Error: " . $insertQuery . "<br>" . $link->error;
      }
    }
  } else {

    $checkQuery = "SELECT * FROM lab_results,orders WHERE lab_results.client_id=orders.client_id AND exam_id = '$act' AND lab_results.client_id=$id AND lab_results.date='$date' AND lab_results.date=orders.date AND orders.client_id=$id ";
    $result = $link->query($checkQuery);
    // 200379
    if ($result->num_rows > 0) {
      // Data exists, perform an update
      if ($act == 14 || $act == 241)
        $updateQuery = mysqli_query($link, "UPDATE lab_results SET comment = '$dataResult', pos_neg_result = '$dataResult' WHERE exam_id = '$act' AND date='$date' AND client_id=$id");
      else
        $updateQuery = mysqli_query($link, "UPDATE lab_results SET comment = '$dataComment', pos_neg_result = '$dataResult' WHERE exam_id = '$act' AND date='$date' AND client_id=$id");
      if ($updateQuery === TRUE) {
        echo "Record updated successfully";
        $fetch = mysqli_fetch_assoc($result);
        $oid = $fetch['order_id'];
      } else {
        echo "Error updating record: " . $link->error;
      }
    } else {
      // Data doesn't exist, perform an insert
      if ($act == 14 || $act == 241) {

        $insertQuery = "INSERT INTO lab_results (client_id, exam_id, pos_neg_result, comment, date,exam,service,lab_tech)  VALUES ($id,'$act','$dataResult','$dataResult','$date','$user1','$service','$user')";
      } else
        $insertQuery = "INSERT INTO lab_results (client_id, exam_id, pos_neg_result, comment, date,exam,service,lab_tech)  VALUES ($id,'$act','$dataResult','$dataComment','$date','$user1','$service','$user')";
      if ($link->query($insertQuery) === TRUE) {
        if ($service == 10) {
          $examIdsWithMois = [119, 243, 296, 17];

          $client_id = $id;
          $date = $date;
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

          $insertNcds = "INSERT INTO ncds (
            client_id, date, date_admission, date_erollement, type, vitael_id, value, comment, exam_id, date_debut, date_raison, ttt, mois
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

          $stmt2 = $link->prepare($insertNcds);

          if (!$stmt2) {
            echo "Prepare for ncds failed: " . $link->error;
          } else {
            // Ensure values are correctly set or defaulted
            $date_admission  = $date;  // Example logic
            $date_erollement = NULL;
            $type            = NULL;
            $vitael_id       = isset($vitael_id) && is_numeric($vitael_id) ? (int)$vitael_id : NULL;
            $value           = isset($value) && is_numeric($value) ? (int)$value : NULL;
            $commentN        = NULL;
            $exam_id         = isset($exam_id) && is_numeric($exam_id) ? (int)$exam_id : NULL;
            $date_debut      = NULL;
            $date_raison     = NULL;
            $ttt             = NULL;
            $mois            = isset($mois) ? (int)$mois : 99;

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


        $upids = mysqli_query($link, "SELECT upid FROM upids WHERE client_id='$id'");
        $upid =  mysqli_fetch_array($upids, MYSQLI_ASSOC);

        if ($upid == 0) {
          // echo '<script>alert("This Patient has no UPID")</script>';
        } else {
          $type_encounter = "observationlabo";
          $item_id = $act;
          include "../encounters/create_encounters.php";
        }
      } else {
        echo "Error: " . $insertQuery . "<br>" . $link->error;
      }
    }
  }
}
// Close the database connection
$link->close();
