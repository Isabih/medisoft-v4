<?php
error_reporting(E_ERROR | E_PARSE);
session_start();
include __DIR__ . '/../../link.php';

if (isset($_REQUEST['value'])) {
  $value = $_REQUEST['value'];
  $client = $_REQUEST['client'];
  $name = $_REQUEST['name'];
  $comment = $_REQUEST['comment'];
  $service = $_REQUEST['service'];
  $type = $_REQUEST['type'];
  // $action=$_REQUEST['action'];
  $date = $_REQUEST['date'];
  $date = date('Y-m-d', strtotime($date));
  $period = date('F-m', strtotime($date));
  $user_id = $_SESSION['user_id'];

  if ($type == 'textarea') {
    # code...
    echo '' . $name . '--' . $client;
    if ($comment == 'true') {
      $qry = mysqli_query($link, "SELECT * FROM evaluations_old WHERE client_id=$client AND indicator_id=$name AND date='$date' AND user_id=$user_id");
      if (!$qry) {
        die('Could Not Get Data:12 ' . mysqli_error($link));
      }
      if ($qry_ret = mysqli_num_rows($qry) > 0) {
        $que = mysqli_query($link, "UPDATE evaluations_old SET comment='$value' WHERE client_id=$client AND indicator_id=$name AND date='$date' AND user_id=$user_id");
        if (!$que) {
          die('Could Not UPDATE Data: ' . mysqli_error($link));
        }
      } else {
        $query = mysqli_query($link, "INSERT INTO evaluations_old (client_id,page,indicator_id,value,comment,date,service,user_id)VALUES($client,$max,$name,Null,'$value','$date',$service,$user_id)");
        if (!$query) {
          die('Could Not Insert Data:1 ' . mysqli_error($link));
        }
        if ($query) {
          echo 'Yeah Man !';
        }
      }
    }
  }
}
