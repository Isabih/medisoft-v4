<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Laboratory</title>
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.css">
  <style>
    @media print {

      .no-print {
        display: none;
      }
    }
  </style>
  <script>
    function printPage() {

      document.getElementById("print-button").style.display = "none";

      window.print();

      document.getElementById("print-button").style.display = "block";
    }
  </script>
</head>

<body>
  <div class="container text-center">

    <h5>Laboratory Test Results Form</h5>
  </div>
  <div class="position-relative">
    <div class="position-absolute top-0 start-0 " style="margin-left: 2%; width:30%">

      <form method="post" action="labor.php">
        <div class="mb-3">
          <label for="client_id" form-label>Client ID:</label>
          <input type="text" id="client_id" name="client_id" class="form-control">
        </div>
        <label for="date" class="form-label">Date:</label>
        <input type="date" id="date" name="date" class="form-control">
        <input type="submit" value="Submit" class="btn btn-success">

      </form>
    </div>

  </div>
  </div>
  </div>

  <?php

  include(__DIR__ . '/../link.php');

  $sql = "SELECT p.beneficiary, p.age, p.sex, p.tel, p.insurance, lr.result 
  FROM patients p 
  LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
  LEFT JOIN insurances i ON ip.insu_id = i.id
  INNER JOIN lab_results lr ON p.patient_id = lr.client_id 
  WHERE p.patient_id = '" . $_POST['client_id'] . "' AND lr.date = '" . $_POST['date'] . "' LIMIT 1";
  $result = $link->query($sql);
  echo '<div class="position-relative">
  <div class="position-absolute top-0 end-0" style="margin-right: 2%">';
  if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
      echo "Beneficiary: " . $row["beneficiary"] . "<br>";
      echo "Age: " . $row["age"] . "<br>";
      echo "Sex: " . $row["sex"] . "<br>";
      echo "Tel: " . $row["tel"] . "<br>";
      echo "Insurance: " . $row["insurance"] . "<br>";
    }
  } else {
    echo "0 results";
  }

  echo '</div></div>';
  $lab = 0;
  $lab_not = 0; //lab not covered by the insurance 
  $i = 0;
  $total = 0;
  if (!empty($_POST['client_id']) && ($_POST['date'])) {

    echo '<br><br><br><br><br><br><br><br><br>
                <div class="col-sm-6 mx-auto">
                <button id="print-button" class="btn btn-primary" onclick="printPage()">Print</button>
                <table class="table table-sm mx-auto">
              <thead>
                <tr>
                  
                  <th scope="col">#</th>
                  <th scope="col">Exam</th>
                  <th scope="col">Result</th>
                  
                </tr></thead>
                <tbody>';
    //  echo $_POST['client_id'];
    $products = "SELECT * FROM orders,acts WHERE orders.item_id = acts.act_id AND acts.type = 'laboratoire' AND orders.client_id = '" . $_POST['client_id'] . "' AND orders.date='" . $_POST['date'] . "' ORDER BY act_id ASC";
    $retval = mysqli_query($link, $products);
    if (!$retval) {
      die('Could not get data: ' . mysqli_error($link));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
      // $i++;
      $actid = $row['act_id'];
      $act = $row['act'];
      $unitpl = $row['unityp'];
      $itm = $row['item_id'];
      // echo $itm;
      $qttyl = $row['quantity'];
      if ($row['insured'] == '1') {
        $lab += $row['unityp'];
      } //calculation for insured services 
      else {
        $lab_not += $row['unityp'];
      } //calculation for not insured services 
      if ($actid == 289 || $actid == 288 || $actid == 287 || $actid == 286 || $actid == 285 || $actid == 284 || $actid == 283 || $actid == 282 || $actid == 281 || $actid == 280 || $actid == 278 || $actid == 277 || $actid == 276 || $actid == 275 || $actid == 274 || $actid == 273 || $actid == 272 || $actid == 271 || $actid == 270 || $actid == 269) {
        $i++;

        echo '<tr><td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;-' . $row['act'] . '</td>';
      } else {
        $i++;
        echo '<td><b>' . $i . '-' . $row['act'] . '</td>';
      }
      $pos = "SELECT result FROM lab_results WHERE act='$act' AND client_id='" . $_POST['client_id'] . "' ";
      $retval1 = mysqli_query($link, $pos);
      if (!$retval1) {
        die('Could not get data: ' . mysqli_error($link));
      }
      while ($rowp = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
        $azm = $rowp['result'];
        // $azc=$rowp['comment'];			 
        // }

        if ($azm) {
          echo '<td>
                  <b>(<font color="green">' . $azm = $rowp['result'] . '</font>)</b>';
          '</b><br></td></tr>';
        }
      }
    }
  }
  echo ' </table></div>';

  $link->close();
  ?>


</body>

</html>