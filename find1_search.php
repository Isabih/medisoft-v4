<?php
include(__DIR__ . '/link.php');
if (isset($_REQUEST['client'])) {
  $code = $_REQUEST['client'];
  $defper = "SELECT * FROM patients WHERE insurance_code='$code' OR patient_id='$code' OR beneficiary LIKE'%$code%'  LIMIT 1";
  $retvalper = mysqli_query($link, $defper);
  if (! $retvalper) {
    die('Could not get data: ' . mysqli_error($link));
  }
  while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
    $id = $defrowper['patient_id'];
  }
  if (!empty($id))
    include(__DIR__ . '/find_existing_p.php');
  else
    include(__DIR__ . '/find_musa1.php');
}
