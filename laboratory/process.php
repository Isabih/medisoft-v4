<?php
include '../link.php';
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
          $insertNcds = "INSERT INTO ncds (
            client_id, date_admission, mode_admission, date_erollement,
            type, comorbidity, vitael_id, value, comment,
            exam_id, date_debut, raison, date_raison, ttt
          ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

          $stmt2 = $link->prepare($insertNcds);

          if (!$stmt2) {
            echo "Prepare for ncds failed: " . $link->error;
          } else {
            $client_id = $id;
            $date_admission = $date;
            $mode_admission = 'NCDS';
            $date_erollement = $type = $comorbidity = $commentN = $date_debut = $raison = $date_raison = $ttt = NULL;
            $vitael_id = $value = NULL;
            $exam_id = $act;

            $stmt2->bind_param(
              "ssssssssisssss", // 14 placeholders
              $client_id,
              $date_admission,
              $mode_admission,
              $date_erollement,
              $type,
              $comorbidity,
              $vitael_id,
              $value,
              $commentN,
              $exam_id,
              $date_debut,
              $raison,
              $date_raison,
              $ttt
            );

            if ($stmt2->execute()) {
              echo "ncds insert successful.<br>";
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