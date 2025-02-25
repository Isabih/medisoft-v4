<?php
error_reporting(1 | 0);
include('../link.php');
session_start();

if (isset($_REQUEST['value'])) {
  $value = $_REQUEST['value'];
  $client = $_REQUEST['client'];
  $name = $_REQUEST['name'];
  $comment = $_REQUEST['comment'];
  $service = $_REQUEST['service'];
  $type = $_REQUEST['type'];
  $action = $_REQUEST['action'];
  $date = date('Y-m-d', strtotime($_REQUEST['date']));
  $period = date('F-m', strtotime($date));
  $user_id = $_SESSION['user_id'];

  // Establish a prepared statement connection
  if ($type == 'text' || $type == 'textarea' || $type == 'date' || $type == 'select-one') {
    if ($comment == 'true') {
      opd_check_insert_update($link, $client, $name, $date, $user_id, $value,null);
    }else{
      opd_check_insert_update($link, $client, $name, $date, $user_id, '',$value);
    }
  }else{
    if($action=='true'){
      opd_check_insert_update($link, $client, $name, $date, $user_id, $value,null);
    }else{
      $que=mysqli_query($link,"DELETE FROM evaluations_old WHERE client_id=$client AND indicator_id=$value AND date='$date' AND user_id=$user_id");
        if(!$que){ die('Could Not Delete Data: '.mysqli_error($link)); }  
    }
  }
}

function opd_check_insert_update($link, $client, $name, $date, $user_id, $cmt, $value){
  $stmt = $link->prepare("SELECT value,comment,indicator_id,client_id FROM evaluations_old WHERE client_id = ? AND indicator_id = ? AND date = ? AND user_id = ?");
  $stmt->bind_param("iiss", $client, $name, $date, $user_id);
  $stmt->execute();
  $result = $stmt->get_result();

  if ($result->num_rows > 0) {
    $stmt = $link->prepare("UPDATE evaluations_old SET comment = ? WHERE client_id = ? AND indicator_id = ? AND date = ? AND user_id = ? AND value = ?");
    $stmt->bind_param("siissd", $value, $client, $name, $date, $user_id, $value);
  } else {
    $stmt = $link->prepare("INSERT INTO evaluations_old (client_id, indicator_id, date, user_id, comment, value)VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iisssd", $client, $name, $date, $user_id, $cmt, $value);

  }
  $stmt->execute();
  $stmt->close();
}