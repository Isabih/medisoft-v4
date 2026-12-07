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

    // if ($stmt->execute()) {
    //   if ($service == 1)
    //     header("Location: ../../opd/opd-adult.php?service=1&client_id=$client_id&date=$date");
    //   else if ($service == 2)
    //     header("Location: ../../cpn/cpn.php?service=2&client_id=$client_id&date=$date");
    //   else if ($service == 3)
    //     header("Location: ../../opd/opd-adult.php?service=3&client_id=$client_id&date=$date");
    //   else if ($service == 4)
    //     header("Location: ../../consultation/consultation.php?service=4&client_id=$client_id&date=$date");
    //   else if ($service == 5)
    //     header("Location: ../../maternity/maternity.php?service=5&client_id=$client_id&date=$date");
    //   else if ($service == 6)
    //     header("Location: ../../consultation/consultation.php?service=6&client_id=$client_id&date=$date");
    //   else if ($service == 7)
    //     header("Location: ../../pcmi/pcmi.php?service=7&client_id=$client_id&date=$date");
    //   else if ($service == 8)
    //     header("Location: ../../consultation/consultation.php?service=8&client_id=$client_id&date=$date");
    //   else if ($service == 9)
    //     header("Location: ../../opd/opd-adult.php?service=9&client_id=$client_id&date=$date");
    //   else if ($service == 10)
    //     header("Location: ../../ncds/ncds.php?service=10&client_id=$client_id&date=$date");
    //   else if ($service == 11)
    //     header("Location: ../../opd/opd-adult.php?service=11&client_id=$client_id&date=$date");
    //   else if ($service == 13)
    //     header("Location: ../../opd/opd-adult.php?service=13&client_id=$client_id&date=$date");
    //   else if ($service == 14)
    //     header("Location: ../../consultation/consultation.php?service=14&client_id=$client_id&date=$date");
    //   else if ($service == 15)
    //     header("Location: ../../opd/opd-adult.php?service=15&client_id=$client_id&date=$date");
    //   exit();
    // } else {
    //    header("Location: ../../detail/details.php?client_id=$client_id&date=$date&service=$service");
    // }


    if ($stmt->execute()) {
      $redirect = "";

      if ($service == 1)
        $redirect = "../../opd/opd-adult.php?service=1&client_id=$client_id&date=$date";
      else if ($service == 2)
        $redirect = "../../cpn/cpn.php?service=2&client_id=$client_id&date=$date";
      else if ($service == 3)
        $redirect = "../../opd/opd-adult.php?service=3&client_id=$client_id&date=$date";
      else if ($service == 4)
        $redirect = "../../consultation/consultation.php?service=4&client_id=$client_id&date=$date";
      else if ($service == 5)
        $redirect = "../../maternity/maternity.php?service=5&client_id=$client_id&date=$date";
      else if ($service == 6)
        $redirect = "../../consultation/consultation.php?service=6&client_id=$client_id&date=$date";
      else if ($service == 7)
        $redirect = "../../pcmi/pcmi.php?service=7&client_id=$client_id&date=$date";
      else if ($service == 8)
        $redirect = "../../opd/surgery.php?service=8&client_id=$client_id&date=$date";
      else if ($service == 9)
        $redirect = "../../opd/opd-adult.php?service=9&client_id=$client_id&date=$date";
      else if ($service == 10)
        $redirect = "../../ncds/ncds.php?service=10&client_id=$client_id&date=$date";
      else if ($service == 11)
        $redirect = "../../opd/opd-adult.php?service=11&client_id=$client_id&date=$date";
      else if ($service == 13)
        $redirect = "../../opd/opd-adult.php?service=13&client_id=$client_id&date=$date";
      else if ($service == 14)
        $redirect = "../../opd/opd-adult.php?service=14&client_id=$client_id&date=$date";   // Ecography: same page as the other services (24 Nov 2026)
      else if ($service == 15)
        $redirect = "../../opd/opd-adult.php?service=15&client_id=$client_id&date=$date";
      else if ($service == 18)
        $redirect = "../../opd/opd-adult.php?service=18&client_id=$client_id&date=$date";
      else if ($service == 20)   // Inter-transfer (6 Nov 2026): same page as OPD Adults
        $redirect = "../../opd/opd-adult.php?service=20&client_id=$client_id&date=$date";
      else if ($service == 19)
        $redirect = "../../opd/opd-adult.php?service=19&client_id=$client_id&date=$date";

      header("Location: $redirect&client_id=$client_id&date=$date&completed=0");
      exit();
    }
  } catch (PDOException $e) {
    echo "DB Error: " . $e->getMessage();
  }
}
