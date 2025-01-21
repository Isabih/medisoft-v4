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

// if ($type_encounter == 'encounter')
// $result = mysqli_query($link, "SELECT COUNT(upid) AS count FROM encounters WHERE upid = '$upid' AND type='encounter' AND date='$date'");
// else
//   $result = mysqli_query($link, "SELECT COUNT(upid) AS count FROM encounters WHERE 1=0");
// $row = mysqli_fetch_assoc($result);
// if ($row['count'] == 0) {

  $encount_id = generateUuid();
  // echo "<script>alert('$encount_id')</script>";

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
      $result = mysqli_query($link, "SELECT COUNT(upid) AS count FROM encounters WHERE upid = '$upid' AND type='encounter' AND date='$date'");
    elseif ($encountermain == 'encountervital')
      $result = mysqli_query($link, "SELECT COUNT(upid) AS count FROM encounters WHERE upid = '$upid' AND type='encountervital' AND date='$date'");
    elseif ($encountermain == 'encounterlabo')
      $result = mysqli_query($link, "SELECT COUNT(upid) AS count FROM encounters WHERE upid = '$upid' AND type='encounterlabo' AND date='$date'");
    elseif ($encountermain == 'encounterlabo')
      $result = mysqli_query($link, "SELECT COUNT(upid) AS count FROM encounters WHERE upid = '$upid' AND type='encounterlabo' AND date='$date'");
    elseif ($encountermain == 'encounterdiag')
      $result = mysqli_query($link, "SELECT COUNT(upid) AS count FROM encounters WHERE upid = '$upid' AND type='encounterdiag' AND date='$date'");
    // else
    //   $result = mysqli_query($link, "SELECT COUNT(upid) AS count FROM encounters WHERE 1=0");
    $row = mysqli_fetch_assoc($result);
    if ($row['count'] == 0) {
      $encount_main_id = generateUuid();
      if ($type_encounter == 'encounter')
      $encountermain = 'encounter';
      // echo "<script>alert('$encount_main_id')</script>";

      $insertEncounterQuery = "INSERT INTO encounters (encount_id, type, upid, client_id, item_id, date) VALUES (?, ?, ?, ?, ?, ?)";
      $stmtmain = $link->prepare($insertEncounterQuery);
      $stmtmain->bind_param('sssiis', $encount_main_id, $encountermain, $upid, $client_id, $item_id, $date);
      if ($stmtmain->execute()) {

        $encount_obse_id = generateUuid();
        if ($encountermain == 'encounterdiag'){
          $encounterobse = 'observationdiag';
          $insertObservQuery = "INSERT INTO encounters (encount_id, type, upid, client_id, item_id, date) VALUES (?, ?, ?, ?, ?, ?)";
          $stmtobs = $link->prepare($insertObservQuery);
          $stmtobs->bind_param('sssiis', $encount_obse_id, $encounterobse, $upid, $client_id, $item_id, $date);
          if ($stmtobs->execute()) {}
        }
        elseif ($encountermain == 'encountervital' && $item_id == 9){

          $encounterobse = 'observationpaint';
          $insertObservQuery = "INSERT INTO encounters (encount_id, type, upid, client_id, item_id, date) VALUES (?, ?, ?, ?, ?, ?)";
          $stmtobs = $link->prepare($insertObservQuery);
          $stmtobs->bind_param('sssiis', $encount_obse_id, $encounterobse, $upid, $client_id, $item_id, $date);
          if ($stmtobs->execute()) {}
        }
          // echo "<script>alert('$encount_obse_id')</script>";
      
      }
    }else{

    }
  }
// }
