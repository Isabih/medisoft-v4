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
                                                <td>
                                                      <select name="period" class="form-control">
                                                            <?php
                                                            // Get previously selected period (if any)
                                                            $selectedPeriod = isset($_POST['period']) ? $_POST['period'] : '';

                                                            $per = "SELECT DISTINCT EXTRACT(MONTH FROM date) AS d, EXTRACT(YEAR FROM date) AS y FROM diag_client";
                                                            $retvalper = mysqli_query($link, $per);

                                                            if (!$retvalper) {
                                                                  die('Could not get data: ' . mysqli_error($link));
                                                            }

                                                            while ($rowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {

                                                                  $facmonth = $rowper['d'];
                                                                  $year = $rowper['y'];

                                                                  // Format value YYYY-MM
                                                                  $v = sprintf("%04d-%02d", $year, $facmonth);

                                                                  // Month name
                                                                  $months = [
                                                                        1 => "January",
                                                                        2 => "February",
                                                                        3 => "March",
                                                                        4 => "April",
                                                                        5 => "May",
                                                                        6 => "June",
                                                                        7 => "July",
                                                                        8 => "August",
                                                                        9 => "September",
                                                                        10 => "October",
                                                                        11 => "November",
                                                                        12 => "December"
                                                                  ];

                                                                  $monthName = $months[$facmonth];

                                                                  // Check if this option should remain selected
                                                                  $isSelected = ($v == $selectedPeriod) ? 'selected' : '';

                                                                  echo "<option value='$v' $isSelected>$monthName - $year</option>";
                                                            }
                                                            ?>
                                                      </select>
                                                </td>

                                                <td>
                                                      <button class="btn btn-primary" name="okBtn"><span>OK</span></button>
                                                </td>
                                          </tr>
                                    </table>

                              </form>
                        </div>
                        <div class="col-md-12">
                              <?php include(__DIR__ . '/../hmis/hmis.php'); ?>
                        </div>
                  </div>

            </div>
      </div>
</body>

</html>