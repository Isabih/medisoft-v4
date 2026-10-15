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
  <title>Laboratory - Exams</title>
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
<?php require_once __DIR__ . '/../../lang/i18n_tag.php'; ?>
</head>

<body>
  <?php include "../sections/sidenav-reporting.html"; ?>
  <div class="container-fluid">
    <div class="container" style="height: 97vh; overflow: auto;">
      <!-- header section -->
      <?php
      require "../../php/header.php";
      createHeaderReporting('home', $_SESSION['name'], $_SESSION['post']);
      ?>
      <!-- header section end -->

      <!-- form content -->
      <div class="row bg-info">
        <form action="" method="POST">
          <div class="row col col-xs-8 col-sm-8 col-md-8 col-lg-8">
            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-8" style="padding: 10px">
              <div class="dashboard-stats">
                <div class="row">
                  <div class="col-md-2">&nbsp;Period:&nbsp;&nbsp;From</div>
                  <div class="col-md-8 d-flex">
                    <input type="date" class="form-control" size="7" value="<?php echo date('Y-m-d') ?>" name="p1">
                    &nbsp;&nbsp;To&nbsp;&nbsp;
                    <input type="date" class="form-control" size="7" value="<?php echo date('Y-m-d') ?>" name="p2">
                  </div>
                  <div class="col-md-2"><button class="btn btn-primary"><span>OK</span></button></div>
                </div>
              </div>
            </div>
          </div>
        </form>
        <div class="row col col-xs-8 col-sm-8 col-md-8 col-lg-8">
          <div class="col-xs-12 col-sm-6 col-md-6 col-lg-8" style="padding: 10px">
            <input type="text" class="form-control mx-4 border border-warning" size="7" placeholder="Searching" id="searchInput">
          </div>
        </div>
      </div>
      <div class="row">
        <div class="row col col-xs-8 col-sm-8 col-md-8 col-lg-8 m-2">
          <table class="table table-sm table-light border border-dark">
            <tr class="table-primary">
              <th colspan="4">
                <?php
                error_reporting(E_ERROR | E_PARSE);
                if (isset($_POST['p1']) && ($_POST['p2'])) {
                  $service = $_POST['service'];
                  $p1 = $_POST['p1'];
                  $p2 = $_POST['p2'];
                  echo '<center>From <i><u>' . $p1 . '</u></i>&nbsp; Au &nbsp;<i><u>' . $p2 . '</u></i>';
                }
                ?>
              </th>
            </tr>
            <tr class="table-secondary">
              <th>No</th>
              <th>&nbsp;CLIENT ID</th>
              <th>&nbsp;BENEFICIARY</th>
              <th>&nbsp;EXAMS</th>
            </tr>
            <tbody id="tableBody">

              <?php
              $i = 0;
              $j = 0;
              $tot = 0;
              $med = "SELECT DISTINCT orders.client_id,beneficiary,orders.date FROM orders,patients WHERE orders.client_id = patients.patient_id AND orders.date BETWEEN '$p1' AND '$p2' order by orders.date";
              $retvalmed = mysqli_query($link, $med);
              if (!$retvalmed) {
                die('Could not get data: ' . mysqli_error($link));
              }
              while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
                $i++;
                $client = $rowmed['client_id'];
                $ben = $rowmed['beneficiary'];
                $datex = $rowmed['date'];
                if ($i % 2 == 0)
                  echo '<tr class="table-success">';
                else
                  echo '<tr class="table-light">';
                echo '<td>' . $i . '</td>';
                echo '<td>' . $client . '</td>';
                echo '<td>' . $ben . '</td><td>';
                $products = "SELECT * FROM orders,acts WHERE orders.item_id=acts.act_id AND client_id=$client AND orders.date BETWEEN '$p1' AND '$p2'";
                $retval = mysqli_query($link, $products);
                if (!$retval) {
                  die('Could not get data: ' . mysqli_error($link));
                }
                while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                  $j++;
                  $itm = $row['item_id'];
                  echo '<div style=" border-bottom:1px solid #000;"><b>&nbsp;- ' . $row['act'] . '</b>';

                  $pos = "SELECT result,comment FROM lab_results WHERE act='$itm' AND client_id='$client' ";
                  $retval1 = mysqli_query($link, $pos);
                  if (!$retval1) {
                    die('Could not get data: ' . mysqli_error($link));
                  }
                  while ($rowp = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
                    $azm = $rowp['result'];
                    $azc = $rowp['comment'];
                  }
                  if ($azm == 1) {
                    echo '<b>(<font color="red">Positive</font>)</b></div>';
                    '</b><br>';
                  } elseif ($azm == 0) {
                    echo '<b>(<font color="green">Negative</font>)</b></div>';
                    '</b><br>';
                  } else {
                    echo '<b>(<font color="blue">' . $azc . '</font>)</b></div>';
                    '</b><br>';
                  }
                  // echo'<br>';			 				  
                }

                echo '</td></tr>';
              }
              ?>
            </tbody>
            <tfoot>
              <tfoot>
                <tr class="table-secondary">
                  <th colspan="4"><br></th>
                </tr>
              </tfoot>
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