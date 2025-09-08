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
      if ($service == 1)
        header("Location: ../../opd/opd-adult.php?service=1&client_id=$client_id&date=$date");
      else if ($service == 2)
        header("Location: ../../consultation/consultation.php?service=2&client_id=$client_id&date=$date");
      else if ($service == 3)
        header("Location: ../../opd/opd-adult.php?service=3&client_id=$client_id&date=$date");
      else if ($service == 4)
        header("Location: ../../consultation/consultation.php?service=4&client_id=$client_id&date=$date");
      else if ($service == 5)
        header("Location: ../../consultation/consultation.php?service=5&client_id=$client_id&date=$date");
      else if ($service == 6)
        header("Location: ../../consultation/consultation.php?service=6&client_id=$client_id&date=$date");
      else if ($service == 7)
        header("Location: ../../pcmi/pcmi.php?service=7&client_id=$client_id&date=$date");
      else if ($service == 8)
        header("Location: ../../consultation/consultation.php?service=8&client_id=$client_id&date=$date");
      else if ($service == 9)
        header("Location: ../../opd/opd-adult.php?service=9&client_id=$client_id&date=$date");
      else if ($service == 10)
        header("Location: ../../ncds/ncds.php?service=10&client_id=$client_id&date=$date");
      else if ($service == 11)
        header("Location: ../../opd/opd-adult.php?service=11&client_id=$client_id&date=$date");
      else if ($service == 13)
        header("Location: ../../opd/opd-adult.php?service=13&client_id=$client_id&date=$date");
      else if ($service == 14)
        header("Location: ../../consultation/consultation.php?service=14&client_id=$client_id&date=$date");
      else if ($service == 15)
        header("Location: ../../opd/opd-adult.php?service=15&client_id=$client_id&date=$date");
      exit();
    } else {
      echo "Error: Could not update token_end.";
    }
  } catch (PDOException $e) {
    echo "DB Error: " . $e->getMessage();
  }
}
