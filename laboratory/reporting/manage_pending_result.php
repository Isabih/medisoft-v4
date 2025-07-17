<?php
session_start();
include(__DIR__ . '/../../link.php');
if (!$_SESSION['valid_user']) {
  header("Location: ../../login.php");
  exit;
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
  <meta charset="utf-8">
  <title>Laboratory - Print Previews</title>
  <link rel="stylesheet" href="../../bootstrap/css/bootstrap.min.css">
  <script src="../../bootstrap/js/jquery.min.js"></script>
  <script src="../../bootstrap/js/bootstrap.min.js"></script>
  <link href="../../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link href="../../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
  <link href="../../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
  <link rel="shortcut icon" href="../../img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="../../css/sidenav-home.css">
  <link rel="stylesheet" href="../../css/home-sidenav.css">

  <style>
    body {
      margin: 0;
      padding: 0;
      background-image: url('../../img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Arial', sans-serif;
    }
  </style>
</head>

<body>
  <?php include "../sections/sidenav-reporting.html"; ?>
  <div class="container-fluid">
    <div class="container" style="height: 95vh; overflow: auto;">
      <!-- header section -->
      <?php
      require "../../php/header.php";
      createHeaderReporting('home', $_SESSION['name'], $_SESSION['post']);
      ?>
      <!-- header section end -->

      <!-- form content -->
      <div class="row bg-info">
        <div class="card border-info m-2 rounded" style="max-width:100%;">
          <form action="" method="post">
            <div class="card-header">
              <div class="row">
                <div class="col-1 mb-1">
                  <span class="input-group-text">Date :</span>
                </div>
                <div class="col-2 mb-1">
                  <input type="date" name="date1" value="<?= date('Y-m-d') ?>" class="form-control"
                    aria-describedby="button-addon2">
                </div>
                <div class="col-1 mb-1">
                  <button class="btn btn-outline-primary" type="submit" id="button-addon2">OK</button>
                </div>

              </div>
              <div class="row col col-xs-8 col-sm-8 col-md-8 col-lg-8">
                <div class="col-xs-12 col-sm-6 col-md-6 col-lg-8" style="padding: 10px">
                  <input type="text" class="form-control mx-4 border border-warning" size="7"
                    placeholder="Searching" id="searchInput">
                </div>
              </div>
            </div>
          </form>

        </div>
      </div>
      <div class="row">
        <div class="card-body ">
          <table width="100%" border="1" style="font-size:15px; border-collapse: collapse;" cellspacing="0"
            cellpadding="0">


            <tbody id="tableBody">

              <?php
              if (isset($_POST['date1'])) {
                $date1 = $_POST['date1'];
                $products = "SELECT COUNT(DISTINCT client_id) AS tot FROM orders,acts WHERE orders.item=acts.act_id AND orders.type='laboratoire' AND orders.date='$date1' AND orders.done=0 AND orders.discharge=0";
                $retval = mysqli_query($link, $products);
                if (!$retval) {
                  die('Could not get data: ' . mysqli_error($link));
                }
                while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                  echo $row['tot'];
                }
              ?>
                Patient(s) on the list</button></center><br />

                <center>
                  <!--<table style="font-size:13px; border-collapse: collapse;"  width="400" border="1" cellspacing="0" cellpadding="0">-->
                  <table width="100%" border="1" style="font-size:15px; border-collapse: collapse;"
                    cellspacing="0" cellpadding="0">
                    <tr bgcolor="#CCCCCC">
                      <th colspan="5" style="font-size:20px;">
                        <center>Waiting List</center>
                      </th>
                    </tr>
                    <tr bgcolor="skyblue">
                      <th>
                        <center>No</center>
                      </th>
                      <th>Names</th>
                      <th>
                        <center>Client Code</center>
                      </th>
                      <th>
                        <center>Select</center>
                      </th>
                    </tr>
                  <?php

                  $products1 = "SELECT DISTINCT client_id FROM orders,acts WHERE orders.type='laboratoire' AND orders.item=acts.act_id AND orders.date='$date1' AND orders.done=0 ";
                  $retval1 = mysqli_query($link, $products1);
                  if (!$retval1) {
                    die('Could not get data: ' . mysqli_error($link));
                  }
                  while ($row1 = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
                    $clien = $row1['client_id'];
                    //echo $row['tot'];
                    //echo $clien.' ';
                  }

                  $i = 0;
                  $client_infos = "SELECT DISTINCT p.beneficiary, i.insurance, o.date, o.service, o.done, o.client_id
                  FROM orders o
                  LEFT JOIN patients p ON o.client_id = p.patient_id
                  LEFT JOIN acts a ON o.client_id = p.patient_id
                  LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                  LEFT JOIN insurances i ON ip.insu_id = i.id
                  WHERE p.patient_id=o.client_id 
                  AND o.item=a.act_id AND o.type='laboratoire' AND o.done=0 AND o.date='$date1' AND o.discharge=0";

                  $qry_run = mysqli_query($link, $client_infos);
                  if (!$qry_run) {
                    die('Could not get data:' . mysqli_error($link));
                  }

                  while ($rows = mysqli_fetch_array($qry_run, MYSQLI_ASSOC)) {
                    $i++;
                    $code = $rows['client_id'];
                    $insu = $rows['insurance'];
                    $service = $rows['service'];
                    $date = $rows['date'];
                    $ser = $services[$service] ?? 'Unknown';
                    if ($i % 2 == 0) {
                      echo '<tr bgcolor="#D9FFD9">';
                    } else {
                      echo '<tr bgcolor="#FFF">';
                    }

                    echo '<form action="../laboratory.php?code=' . $code . '&service=' . $service . '&insu=' . $insu . '&date=' . $date . '" method="POST" target="_blank" name="form1">';
                    echo '<td><center>' . $i . '</center></td>';
                    echo '<td>' . ucfirst($rows['beneficiary']) . '</td>';
                    echo '<td><center>' . $code . '</center></td>';
                    echo '<input type="hidden" name="date" size="8" value="' . $date . '" autofocus="autofocus">';
                    echo '<input type="hidden" name="insurance" size="8" value="' . $insu . '" autofocus="autofocus">';
                    echo '<td><center>' . $service . '</center></td>';
                    echo '<input type="hidden" name="service" size="8" value="' . $service . '" autofocus="autofocus">';
                    echo '<input type="hidden" name="code" size="8" value="' . $code . '" autofocus="autofocus">';
                    echo '<td width="70"><center><button class="button"><span>Ok</span></button></center></td>';
                    echo '</form>';
                  }
                  echo '</tr>';
                } ?>


            </tbody>

          </table>
        </div>
      </div>
    </div>
  </div>
  <script>
    const searchInput = document.getElementById('searchInput');
    const tableBody = document.getElementById('tableBody');

    searchInput.addEventListener('input', function() {
      const searchValue = this.value.toLowerCase();

      // Loop through each row in the table body
      const rows = tableBody.getElementsByTagName('tr');
      for (let i = 0; i < rows.length; i++) {
        const row = rows[i];
        const cells = row.getElementsByTagName('td');

        // Check if any cell in the row contains the search value
        let found = false;
        for (let j = 0; j < cells.length; j++) {
          const cellValue = cells[j].textContent.toLowerCase();
          if (cellValue.includes(searchValue)) {
            found = true;
            break;
          }
        }

        // Show or hide the row based on search result
        if (found) {
          row.style.display = '';
        } else {
          row.style.display = 'none';
        }
      }
    });
  </script>
</body>

</html>