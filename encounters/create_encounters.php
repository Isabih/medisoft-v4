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

$encount_id = generateUuid();
$upid = $upid['upid'];
$client_id = $id;
// $date = date('Y-m-d');
// $date = date('Y-m-d H:i:s');
$result = mysqli_query($link, "SELECT COUNT(upid) AS count FROM encounters WHERE upid = '$upid' AND date='$date'");
$row = mysqli_fetch_assoc($result);
if ($row['count'] == 0) {
  $sql = "INSERT INTO encounters (encount_id, upid, client_id, date) VALUES (:encount_id, :upid, :client_id, :date)";
  $stmt = $dbh->prepare($sql);

  $stmt->bindParam(':encount_id', $encount_id);
  $stmt->bindParam(':upid', $upid);
  $stmt->bindParam(':client_id', $client_id);
  $stmt->bindParam(':date', $date);
  if ($stmt->execute()) {
    $lastId = $dbh->lastInsertId();
    $data = [
      'upid' => $upid,
    ];
    echo '<span class="bg-light mx-2 p-2 shadow-sm"> UPID:'.$data['upid'].'</span>';

  }
}
