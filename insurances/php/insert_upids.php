<?php
$datePart = date("ymd");
$result = $link->query("SELECT MAX(client_id) AS last_id FROM clients");
$row = $result->fetch_assoc();
$lastId = $row['last_id'] ?? 0;
$nextId = $lastId + 1;
$temp = "TP" . $datePart . formatNumberTemp($nextId);

if (isset($_POST['insuranceOption'])) {
  $upid = $_POST['upid_rhie'];
  $name_rhie = $_POST['name_rhie'];
  $sex_rhie = $_POST['sex_rhie'];
  $dob_rhie = $_POST['dob_rhie'];
  $place = $_POST['place_rhie'];
  $id_rhie = $_POST['id_rhie'];
  $code = $_POST['code'];
  $doc_type_rhie = $_POST['doc_type_rhie'];
  if ($doc_type_rhie == "TEMPID")
    $id_rhie = $temp;
  $clients = mysqli_query($link, "SELECT client_id FROM clients WHERE nida='$id_rhie'");
  $client = mysqli_fetch_array($clients, MYSQLI_ASSOC);
  if ($upid == 0) {
    // $clid =0;
  } else
    if (empty($client['client_id']))
    $clid = 0;
  elseif (!empty($code))
    $clid = $code;
  else
    $clid = $client['client_id'];
  // echo $id;
  $result = mysqli_query($link, "SELECT COUNT(*) AS count FROM upids WHERE upid = '$upid'");
  $row = mysqli_fetch_assoc($result);
  if ($row['count'] == 0) {
    $upids = mysqli_query($link, "INSERT INTO upids (upid,document_type,document_number,client_id,status) VALUES('$upid','$doc_type_rhie','$id_rhie',$clid,1)");
    if (!$upids) {
      die('ErRoR into upids on 170: ' . mysqli_error($link));
    }
  }

  // require __DIR__ . '/client_registry_uploader.php';

} else {
  echo "did not";
}

function formatNumberTemp($num)
{
  $num = (int) $num;
  $numStr = (string) $num;
  if (strlen($numStr) == 1) {
    return "0000000" . $numStr;
  } elseif (strlen($numStr) == 2) {
    return "000000" . $numStr;
  } elseif (strlen($numStr) == 3) {
    return "00000" . $numStr;
  } elseif (strlen($numStr) == 4) {
    return "0000" . $numStr;
  } elseif (strlen($numStr) == 5) {
    return "000" . $numStr;
  } elseif (strlen($numStr) == 6) {
    return "00" . $numStr;
  } elseif (strlen($numStr) == 7) {
    return "0" . $numStr;
  } else {
    return $numStr;
  }
}
