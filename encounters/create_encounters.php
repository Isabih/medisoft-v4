<?php
include "../link.php";

function generateUuid()
{
  return sprintf(
    '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0x0fff) | 0x4000,
    mt_rand(0, 0x3fff) | 0x8000,
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff)
  );
}

$upid = $upid['upid'];
if (empty($id))
  $client_id = $lastId;
else
  $client_id = $id;
if (empty($item_id))
  $item_id = 0;
$client_id;

$encount_id = generateUuid();

$sql = "INSERT INTO encounters (encount_id, type, upid, client_id, item_id, date) VALUES (:encount_id, :type_enc, :upid, :client_id, :item_id, :date)";
$stmt = $dbh->prepare($sql);

$stmt->bindParam(':encount_id', $encount_id);
$stmt->bindParam(':type_enc', $type_encounter);
$stmt->bindParam(':upid', $upid);
$stmt->bindParam(':client_id', $client_id);
$stmt->bindParam(':item_id', $item_id);
$stmt->bindParam(':date', $date);
if ($stmt->execute()) {
  $data = [
    'upid' => $upid,
  ];
  echo '<span class="bg-light mx-2 p-2 shadow-sm"> UPID:' . $data['upid'] . '</span>';
  if ($type_encounter == 'encounter')
  count_for_checking($link,$date,$upid,'encounter');
  elseif ($encountermain == 'encountervital')
  count_for_checking($link,$date,$upid,'encountervital');
  elseif ($encountermain == 'encounterlabo')
  count_for_checking($link,$date,$upid,'encounterlabo');
  elseif ($encountermain == 'observationpaint')
  count_for_checking($link,$date,$upid,'observationpaint');
  elseif ($type_encounter == 'consultation')
  count_for_checking($link,$date,$upid,'consultation');
  elseif ($encountermain == 'encounterdiag')
  count_for_checking($link,$date,$upid,'encounterdiag');
  elseif ($type_encounter == 'requestvital')
    $result = mysqli_query($link, "SELECT COUNT(upid) AS count FROM encounters WHERE 1=1");
  else //if($type_encounter == "consultation")
    $result = mysqli_query($link, "SELECT COUNT(upid) AS count FROM encounters WHERE 1=1");

  // $row = mysqli_fetch_assoc($result); 
  if ($row['count'] == 0) {
    $encount_main_id = generateUuid();
    if ($type_encounter == 'encounter')
      $encountermain = 'encounter';
    elseif ($type_encounter == 'requestvital')
      $encountermain = 'observationvital';
    elseif ($type_encounter == 'consultation')
      $encountermain = 'encounterconsult';
    else if(1==0){
      $insertEncounterQuery = "INSERT INTO encounters (encount_id, type, upid, client_id, item_id, date) VALUES (?, ?, ?, ?, ?, ?)";
      $stmtmain = $link->prepare($insertEncounterQuery);
      $stmtmain->bind_param('sssiis', $encount_main_id, $encountermain, $upid, $client_id, $item_id, $date);
      if ($stmtmain->execute()) {
        // $encount_obse_id = generateUuid();
        // if ($encountermain == 'encounterdiag') {
        //   $encounterobse = 'observationdiag';
        //   observations($link, $encount_obse_id, $encounterobse, $upid, $client_id, $item_id, $date);
        // }elseif ($encountermain == 'encounterconsult') {
        //   $encounterobse = 'observationconsult';
        //   observations($link, $encount_obse_id, $encounterobse, $upid, $client_id, $item_id, $date);
        // }
      }
    }
  } else {
  }
}
function observations($link, $encount_obse_id, $encounterobse, $upid, $client_id, $item_id, $date)
{
  $insertObservQuery = "INSERT INTO encounters (encount_id, type, upid, client_id, item_id, date) VALUES (?, ?, ?, ?, ?, ?)";
  $stmtobs = $link->prepare($insertObservQuery);
  $stmtobs->bind_param('sssiis', $encount_obse_id, $encounterobse, $upid, $client_id, $item_id, $date);
  if ($stmtobs->execute()) {
  }
}

function count_for_checking($link,$date,$upid,$type){
  $result = mysqli_query($link, "SELECT COUNT(upid) AS count FROM encounters WHERE upid = '$upid' AND type='$type' AND date='$date'");
  $row = mysqli_fetch_assoc($result);

  return $row ;
}
