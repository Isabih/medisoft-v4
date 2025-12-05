<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
  <meta charset="utf-8">
  <title>Dashboard - Home</title>
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <script src="../bootstrap/js/jquery.min.js"></script>
  <script src="../bootstrap/js/bootstrap.min.js"></script>
  <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link href="../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
  <link href="../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
  <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="../css/sidenav-home.css">
  <link rel="stylesheet" href="../css/sidemenu.css">

  <style>
    body {
      margin: 0;
      padding: 0;
      background-image: url('../img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Arial', sans-serif;
    }
  </style>
</head>

<body>
  <?php include "sections/sidenav.html"; ?>
  <div class="container-fluid">
    <div class="container">
      <!-- header section -->
      <?php
      include "../link2.php";
      require "../php/reports-header.php";
      require "sections/manage_weekly.php";
      createHeaderDash('home', 'IDSR', 'Weekly Reporting Form');
      ?>
      <!-- header section end -->

      <!-- form content -->
      <div class="row">
        <div class="col-md-9">
            <form action="hmis.php" method="POST" target="_blank">
          
                  <h3>Select a period</h3>
                  <table>
                        <tr>
                              <!-- <td>Period</td> -->
                              <td><select name="period" class="form-control">
                                          <?php
                                          $per = "SELECT DISTINCT EXTRACT(MONTH FROM date) AS d, EXTRACT(YEAR FROM date) AS y FROM diag_client";
                                          $retvalper = mysqli_query($link, $per);
                                          if (! $retvalper) {
                                                die('Could not get data: ' . mysqli_error($link));
                                          }
                                          while ($rowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                                                $facmonth = $rowper['d'];
                                                $year = $rowper['y'];
                                                if ($facmonth == 10 || $facmonth == 11 || $facmonth == 12) {
                                                      $v = $year . '-' . $rowper['d'];
                                                } else {
                                                      $v = $year . '-0' . $rowper['d'];
                                                }
                                                switch ($facmonth) {
                                                      case "1":
                                                            $facmonth = "January";
                                                            break;
                                                      case "2":
                                                            $facmonth = "February";
                                                            break;
                                                      case "3":
                                                            $facmonth = "March";
                                                            break;
                                                      case "4":
                                                            $facmonth = "April";
                                                            break;
                                                      case "5":
                                                            $facmonth = "May";
                                                            break;
                                                      case "6":
                                                            $facmonth = "June";
                                                            break;
                                                      case "7":
                                                            $facmonth = "July";
                                                            break;
                                                      case "8":
                                                            $facmonth = "August";
                                                            break;
                                                      case "9":
                                                            $facmonth = "September";
                                                            break;
                                                      case "10":
                                                            $facmonth = "October";
                                                            break;
                                                      case "11":
                                                            $facmonth = "November";
                                                            break;
                                                      case "12":
                                                            $facmonth = "December";
                                                            break;
                                                      default:
                                                            echo "error:WRONG MONTH";
                                                }
                                                echo '<option value="' . $v . '">' . $facmonth . '-' . $year . '</option>';
                                          }
                                          ?>
                                    </select>
                              </td>
                              <td><button class="btn btn-primary"><span>OK</span></button></td>
                        </tr>
                  </table>
                  <br><br>
            
      </form>
          <!-- <?php
          // $defper = "SELECT DISTINCT period  FROM orders ORDER BY time DESC LIMIT 1";
          // $defretvalper = mysqli_query($link, $defper);
          // if (!$retvalper) {
            // die('Could not get data: ' . mysqli_error($link)); }
          // while ($defrowper = mysqli_fetch_array($defretvalper, MYSQLI_ASSOC)) {
            // $defperiod = $defrowper['period']; }

          // if (isset($_POST['period'])) {
            // $defperiod = $_POST['period']; }
          ?> -->
        </div>
        <div class="col-md-12">
          <?php include(__DIR__ . '/../hmis/hmis.php'); ?>
        </div>
      </div>

    </div>
  </div>
</body>

</html>