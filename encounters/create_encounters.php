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


$upid = isset($upid['upid']) ? $upid['upid'] : null;
$id = isset($id) ? $id : null;
$item_id = isset($item_id) ? $item_id : 0;
$date = date('Y-m-d');

$client_id = empty($id) ? $lastId : $id;
$encount_id = generateUuid();
try {

  if ($type_encounter != "encounter") {
    $sql = "INSERT INTO encounters (encount_id, type, upid, client_id, item_id, date) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $dbh->prepare($sql);
    $stmt->execute([$encount_id, $type_encounter, $upid, $client_id, $item_id, $date]);

    $query = "SELECT COUNT(upid) AS count FROM encounters WHERE upid = ? AND type = ? AND date = ?";
    $checkStmt = $dbh->prepare($query);
    $type_mapping = [
      'observationvital' => 'encountervital',
      'observationpaint' => 'consultation',
      'observationlabo' => 'encounterlabo',
      'diagnostic' => 'consultation',
      'medication' => 'encountermed',
      'consultation' => 'consultation'
    ];

    $encountermain = $type_mapping[$type_encounter] ?? null;

    if ($encountermain) {
      $checkStmt->execute([$upid, $encountermain, $date]);
      $row = $checkStmt->fetch(PDO::FETCH_ASSOC);

      if ($row['count'] == 0) {
        $encount_main_id = generateUuid();
        $insertQuery = "INSERT INTO encounters (encount_id, type, upid, client_id, item_id, date) VALUES (?, ?, ?, ?, ?, ?)";
        $insertStmt = $dbh->prepare($insertQuery);
        $insertStmt->execute([$encount_main_id, $encountermain, $upid, $client_id, $item_id, $date]);
      } else {
        //update type where client_id = $client_id and date = $date
        // $updateQuery = "UPDATE encounters SET rhie_status = 2 WHERE type =? AND client_id = ? AND date =?";
        // $updateStmt = $dbh->prepare($updateQuery);
        // $updateStmt->execute([$encountermain, $client_id, $date]);
      }
    }
  } else {
    // echo "Skipping insert: type is 'encounter'.";
  }
} catch (PDOException $e) {
  echo "Error: " . $e->getMessage();
}
