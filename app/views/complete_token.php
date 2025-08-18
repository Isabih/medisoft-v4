<?php
require_once "../../link2.php";

if (isset($_POST['completed'])) {
  $client_id = intval($_POST['client_id']);
  $date = $_POST['date'];
  $service = $_POST['service'];
  echo "<script>alert('Client ID: $client_id, Date: $date, Service: $service');</script>";

  $db = new Database();
  $conn = $db->connect();

  try {
    // Update only the latest row that has no token_end
    $sql = "UPDATE clientts SET token_end = NOW() WHERE client_id = :client_id AND date = :date AND token_end IS NULL";

    $stmt = $conn->prepare($sql);
    $stmt->bindParam(":client_id", $client_id, PDO::PARAM_INT);
    $stmt->bindParam(":date", $date, PDO::PARAM_STR);

    if ($stmt->execute()) {
      if($service == 10)
      header("Location: ../../ncds/ncds.php?service=10&client_id=$client_id&date=$date");
      // else if($service == 11)
      exit();
    } else {
      echo "Error: Could not update token_end.";
    }
  } catch (PDOException $e) {
    echo "DB Error: " . $e->getMessage();
  }
}
