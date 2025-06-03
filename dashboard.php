<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
error_reporting(E_ERROR | E_PARSE); 
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
require 'link.php';
$percent = $_SESSION['percentage']??0;
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="utf-8">
    <title>Dashboard - Home</title>
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <script src="bootstrap/js/jquery.min.js"></script>
    <script src="bootstrap/js/bootstrap.min.js"></script>
    <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <link href="dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
    <link href="dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
    <link rel="stylesheet" href="css/home.css">

    <style>
    body {
        margin: 0;
        padding: 0;
        background-image: url('img/31.jpg');
        background-size: cover;
        background-attachment: fixed;
        font-family: 'Arial', sans-serif;
        line-height: 1.6;
    }

    fieldset {
        border: 1px solid #c0c0c0;
        margin-bottom: 20px;
        padding: 20px;
    }

    legend {
        font-size: 1.2em;
    }
    </style>
    <?php 
    	ini_set('memory_limit', '5000M');
      ini_set('max_execution_time', 0);
      $tdue = 0;
      function gaby($insu, $code, $date, $cat)
      {
        include('link1.php');
        $tottm = 0;
        $tot_insured = 0;
        $tot_not_insured = 0;
        $tot = 0;
        global $due;
        $due = 0;
        $histo = "SELECT * FROM orders WHERE client_id=$code AND date='$date' AND status !=1"; // get the date 
        $retval1 = mysqli_query($con, $histo);
        if (!$retval1) {
          die('Could not get data: ' . mysqli_error($con));
        }
        while ($row1 = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
          $verified = $row1['verified'];
          $item = $row1['item'];
          $type = $row1['type'];
          $qtty = $row1['quantity'];
          $order = $row1['order_id'];
          $unitp = $row1['unityp'];
          $tot += $row1['unityp'] * $qtty;
    
          if ($row1['insured'] == 1 && $insu !== 'MUSA' && $insu !== 'PRIVE') {
            $tot_insured += $row1['unityp'] * $qtty;
          }
    
          if ($row1['insured'] == 1 && $type == 'ambulance' && $cat == 1) {
            $tot_insured = 0;
          } elseif ($row1['insured'] == 1 && $type == 'ambulance' && $cat > 0 && $cat > 1 && $insu == 'MUSA') {
            $tot_insured += ($row1['unityp'] * $qtty) / 10;
          } elseif ($row1['insured'] == 1 && $type == 'ambulance') {
            $tot_insured += $row1['unityp'] * $qtty;
          } elseif ($row1['insured'] == 0) {
            $tot_not_insured += $row1['unityp'] * $qtty;
          } elseif ($type == 'TM') {
            $tottm += $row1['unityp'] * $qtty;
          }
          
    
        }
        if ($insu == 'MUSA') {
          $ticket = $tottm;
          if ($cat == 1)
            $due = $tot_not_insured;
          else
            $due = $tot_not_insured + $tot_insured;
        } elseif ($insu == 'PRIVE') {
          $due = $tot;
        }elseif ($insu == 'RSSB') {
          $due = $tot;
        } elseif ($insu == 'MMI') {
          $due = $tot;
        }elseif ($insu == 'Save the Children') {
          $due = $tot_not_insured;
        } elseif ($insu == 'PRISONER') {
          $due = $tot_not_insured;
        } else {
          $ticket = $tot_insured * ($cat / 100);
          $due = $ticket + $tot_not_insured;
        }
      }
    
    ?>
</head>

<body>
    <div class="container-fluid ">
        <div class="container">
            <?php
      require "php/header.php";
      createHeaderDash('home', 'Dashboard', 'Home');

      ?>
            <!-- header section end -->
            <!-- form for dates -->
            <div class="col-lg-9">
                <div class="row">
                    <div class="col-md-6">
                        <form method="GET" action="" class="date-range-form d-flex align-items-center">
                            <div class="mr-2">
                                <label for="from_date" class="form-label">From</label>
                                <input type="date" id="from_date" name="from_date" class="form-control"
                                    value="<?php echo isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-d'); ?>" />
                            </div>

                            <div class="mr-2">
                                <label for="to_date" class="form-label">To</label>
                                <input type="date" id="to_date" name="to_date" class="form-control"
                                    value="<?php echo isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d'); ?>" />
                            </div>

                            <button type="submit" class="btn btn-primary" style="margin-top:6%">OK</button>
                        </form>
                    </div>

                    <div class="col-md-6" style="margin-top:1%">
                        <div class="d-flex justify-content-center align-items-center">
                            <h3 style="color:green;">
                                Data From
                                <?php echo isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-d'); ?>
                                To
                                <?php echo isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d'); ?>
                            </h3>
                        </div>
                    </div>
                </div>
            </div>


            <div class="row">

                <div class="row col col-xs-8 col-sm-8 col-md-8 col-lg-8">
                    <?php
                      function createSection1($location, $title, $table)
          {
            require 'link1.php';
            $from_date = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-d');
            $to_date = isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d');

            // $date = date('Y-m-d');
            // $date = '2024-04-19';
            $query = "SELECT * FROM $table";
            if ($title == "Out of Stock (DISTRBUTION)")

              $query = "SELECT * FROM $table WHERE qtty = 0";
            if ($title == "Out of Stock")
              $query = "SELECT * FROM $table WHERE balance = 0";
            if ($title == "Total Patients") {
              $discharge = "SELECT DISTINCT client_id FROM $table WHERE date BETWEEN '$from_date' AND '$to_date' AND cache = 1";
              $still = "SELECT DISTINCT client_id FROM $table WHERE date BETWEEN '$from_date' AND '$to_date' AND cache NOT IN (1)";
              $comple = mysqli_query($con, $discharge);
              $uncomple = mysqli_query($con, $still);
              $completed = mysqli_num_rows($comple);
              $uncompleted = mysqli_num_rows($uncomple);
            }
            if ($title == "Total Medicine") {
              $most_used = "SELECT DISTINCT item FROM orders WHERE date BETWEEN '$from_date' AND '$to_date' AND type ='med'";
              $drgs = mysqli_query($con, $most_used);
              $drugs_most_used = mysqli_num_rows($drgs);
            }
            if ($title == "Total Consummables") {
              $most_used = "SELECT DISTINCT item FROM orders WHERE date BETWEEN '$from_date' AND '$to_date' AND type ='consommable'";
              $conso = mysqli_query($con, $most_used);
              $consos_most_used = mysqli_num_rows($conso);
            }
            if ($title == "Total Exams") {
              $most_used = "SELECT DISTINCT item FROM orders WHERE date BETWEEN '$from_date' AND '$to_date' AND type ='laboratoire'";
              $query = "SELECT * FROM $table WHERE type ='laboratoire'";
              $exam_avail = mysqli_query($con, $query);
              $avail = mysqli_num_rows($exam_avail);
              $exam = mysqli_query($con, $most_used);
              $exams_most_used = mysqli_num_rows($exam);
            }
            if ($title == "Total Act Medical") {
              $most_used = "SELECT DISTINCT item FROM orders WHERE date BETWEEN '$from_date' AND '$to_date' AND type NOT IN('laboratoire')";
              $query = "SELECT * FROM $table WHERE type NOT IN('laboratoire')";
              $exam_avail = mysqli_query($con, $query);
              $avail_med_act = mysqli_num_rows($exam_avail);
              $exam = mysqli_query($con, $most_used);
              $med_acts_most_used = mysqli_num_rows($exam);
            }
            $result = mysqli_query($con, $query);
            $count = mysqli_num_rows($result);


            if ($title == "Expired") {
              // logic
              $count = 0;
              while ($row = mysqli_fetch_array($result)) {
                $expiry_date = $row['expdate'];
                if (substr($expiry_date, 3) < date('y'))
                  $count++;
                else if (substr($expiry_date, 3) == date('y')) {
                  if (substr($expiry_date, 0, 2) < date('m'))
                    $count++;
                }
              }
            }

            ?>
                    <div class="col-xs-12 col-sm-6 col-md-6 col-lg-4" style="padding: 10px">
                        <div class="dashboard-stats" onclick="location.href=\''<?= $location ?>'\'">
                            <div class="visual d-flex">
                                <a class="text-dark text-decoration-none d-flex mr-4" href="<?= $location ?>">
                                    <div class="d-flex">
                                        <span class="h4"><?php if ($title == "Total Patients")
                        echo $uncompleted;
                      elseif ($title == "Total Exams")
                        echo $avail . '';
                      elseif ($title == "Total Act Medical")
                        echo $avail_med_act . '';
                      else
                        echo $count ?>
                                        </span>
                                        <span class="h6 m-2"><i
                                                class="fa fa-play fa-rotate-270 text-warning"></i></span>
                                    </div>
                                    <div class="d-flex">
                                        <?php if ($title == "Total Patients") { ?>
                                        <span class="h4"><?= $completed; ?> </span>
                                        <span class="h6 mx-2 mt-1"><i
                                                class="fa fa-play fa-rotate-90 text-success"></i></span>
                                        <?php } elseif ($title == "Total Medicine") { ?>
                                        <span class="h4"><?= $drugs_most_used; ?> </span>
                                        <span class="h6 mx-2 mt-1"><i
                                                class="fa fa-play fa-rotate-90 text-success"></i></span>
                                        <?php } elseif ($title == "Total Exams") { ?>
                                        <span class="h4"><?= $exams_most_used; ?> </span>
                                        <span class="h6 mx-2 mt-1"><i
                                                class="fa fa-play fa-rotate-90 text-success"></i></span>
                                        <?php } elseif ($title == "Total Consummables") { ?>
                                        <span class="h4"><?= $consos_most_used; ?> </span>
                                        <span class="h6 mx-2 mt-1"><i
                                                class="fa fa-play fa-rotate-90 text-success"></i></span>
                                        <?php } elseif ($title == "Total Act Medical") { ?>
                                        <span class="h4"><?= $med_acts_most_used; ?> </span>
                                        <span class="h6 mx-2 mt-1"><i
                                                class="fa fa-play fa-rotate-90 text-success"></i></span>
                                        <?php } ?>
                                    </div>
                                </a>
                                <?php if ($title == "Total Patients") { ?>
                                <span class="h3 ml-4 mr-1 text-success"><?= $completed + $uncompleted; ?> </span>
                                <div class="small font-weight-bold mt-2">Patients</div>
                                <?php } ?>
                            </div>
                            <div class="small font-weight-bold"><?= $title ?></div>
                        </div>
                    </div>
                    <?php
          }
          createSection1('#', 'Total Patients', 'orders');
          createSection1('#', 'Total Medicine', 'products');
          createSection1('#', 'Total Exams', 'acts');
          createSection1('#', 'Total Consummables', 'consommables');
          createSection1('#', 'Total Act Medical', 'acts');
          createSection1('', 'Out of Stock (DISTRBUTION)', 'products');
          // createSection1('', 'Expired', 'stock');
          // createSection1('', 'Out of Stock', 'stock');
          // createSection1('', 'Expired', 'stock');
          ?>

                </div>

                <div class="col col-xs-4 col-sm-4 col-md-4 col-lg-4" style="padding: 7px 0; margin-left: 15px;">
                    <fieldset>
                        <legend>
                            <?php
                $from_date = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-d');
                $to_date = isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d');
                echo ' FROM ' . $from_date . ' TO ' . $to_date . ' Report';
                $totpriso = 0;
                $totgbv = 0;
                $totmusa = 0;
                $totsav = 0;
                $totubf = 0;
                $totur = 0;
                $totprive = 0;
                $totrssb = 0;
                $totmmi = 0;
                $total_recept=0;
                $remaining =0;
                // receipt amount
                $query = "SELECT o.unityp * o.quantity AS net_total 
                FROM orders o
                JOIN receipts r ON o.order_id = r.order_id AND o.client_id = r.client_id
                WHERE date BETWEEN '$from_date' AND '$to_date'";
                $result = mysqli_query($link, $query);
                while ($row = mysqli_fetch_array($result)) {
                    $total_recept += $row['net_total'];
                }
            
            ?>
                        </legend>
                        <table class="table table-bordered table-striped table-hover">
                            <tbody>
                                <?php 
				$i = 0;
				$analy = "SELECT  DISTINCT p.client_id,ip.categorie, p.beneficiary,i.insurance, o.date 
        FROM orders o
        LEFT JOIN patients p ON o.client_id = p.patient_id
        LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
        LEFT JOIN insurances i ON ip.insu_id = i.id
        WHERE o.client_id=p.patient_id 
        AND o. date BETWEEN '$from_date' AND '$to_date' AND item NOT IN(288) AND o.status!=1 ORDER BY o.date DESC";
				$retvalanaly = mysqli_query($link, $analy);
				if (!$retvalanaly) {
					die('Could not get data: ' . mysqli_error($link));
				}
				while ($rowanaly = mysqli_fetch_array($retvalanaly, MYSQLI_ASSOC)) {
					$code = $rowanaly['client_id'];
					$insu = $rowanaly['insurance'];
					$date = $rowanaly['date'];
					$cat = $rowanaly['categorie'];
					$i++;

	
					gaby($insu, $code, $date, $cat);
					// echo  "nahahh: ".round($due,1)."<br>";

					$remaining += $due;
				}

        $expected = $remaining + $total_recept;
?>
                                <tr>
                                    <th>Total Amount Paid</th>
                                    <th class="text-success">Frw. <font size="+1">
                                            <?= number_format(round($total_recept, 2)); ?></font>
                                    </th>
                                </tr>

                                <tr>
                                    <th>Total Amount Expected</th>
                                    <th>Frw. <font size="+1">
                                            <?= number_format(round($expected, 1));  //echo ' Ngiyi '.$totprive;?></font>
                                    </th>
                                </tr>

                                <tr>
                                    <th>Total Remain to Pay</th>
                                    <th class="text-danger">Frw. <font size="+1">
                                            <?= number_format(round($remaining, 1)); ?></font>
                                    </th>
                                </tr>
                            </tbody>
                        </table>
                    </fieldset>
                </div>




            </div>

            <hr style="border-top: 2px solid #09f;">

            <div class="row">

                <?php
        function createSectionInsu($insu, $location, $title)
        { ?>
                <div class="col-xs-12 col-sm-6 col-md-3 col-lg-3" style="padding: 10px;">
                    <div class="dashboard-stats" style="padding: 30px 15px;"
                        onclick="location.href=<?= '\'' . $location . '\'' ?>">
                        <div class="h5 text-center"><?= $title ?></div>
                        <div class="row m-1">
                            <div class="col-md-3 p-2 m-1 rounded " style="background-color: #09f;">
                                <font color=white size=+1><?php insurance('MUSA') ?></font><br> MUSA
                            </div>
                            <div class="col-md-3 p-2 m-1 rounded " style="background-color: #09f;">
                                <font color=white size=+1><?php insurance('RSSB') ?></font><br> RSSB
                            </div>
                            <div class="col-md-3 p-2 m-1 rounded " style="background-color: #09f;">
                                <font color=white size=+1><?php insurance('PRIME') ?></font><br> PRIME
                            </div>
                            <div class="col-md-3 p-2 m-1 rounded " style="background-color: #09f;">
                                <font color=white size=+1><?php insurance('MMI') ?></font><br> MMI
                            </div>
                        </div>
                        <div class="row m-1">
                            <div class="col-md-3 p-2 mx-1 rounded " style="background-color: #09f;">
                                <font color=white size=+1><?php insurance('RADIANT') ?></font><br> RADIA..
                            </div>
                            <div class="col-md-3 p-2 mx-1 rounded " style="background-color: #09f;">
                                <font color=white size=+1><?php insurance('SANLAM') ?></font><br> SANL..
                            </div>
                            <div class="col-md-3 p-2 mx-1 rounded " style="background-color: #09f;">
                                <font color=white size=+1><?php insurance('INDIGENT') ?></font><br> INDIG..
                            </div>
                            <div class="col-md-3 p-2 mx-1 rounded " style="background-color: #09f;">
                                <font color=white size=+1><?php insurance('PRIVE') ?></font><br> PRIVE
                            </div>
                        </div>
                    </div>
                </div>
                <?php
        }
        function createSectionInsur($insu, $location, $title)
        { ?>
                <div class="col-xs-12 col-sm-6 col-md-3 col-lg-3" style="padding: 10px;">
                    <div class="dashboard-stats" style="padding: 30px 15px;"
                        onclick="location.href=<?= '\'' . $location . '\'' ?>">
                        <div class="h5 text-center"><?= $title ?></div>
                        <div class="row m-1">
                            <div class="col-md-3 p-2 m-1 rounded " style="background-color: #09f;">
                                <font color=white size=+1><?php insurance('UR') ?></font><br> MIS.UR
                            </div>
                            <div class="col-md-3 p-2 m-1 rounded " style="background-color: #09f;">
                                <font color=white size=+1><?php insurance('Save th Children') ?></font><br>SAVE...
                            </div>
                            <div class="col-md-3 p-2 m-1 rounded " style="background-color: #09f;">
                                <font color=white size=+1><?php insurance('UBF') ?></font><br> UBF
                            </div>
                            <div class="col-md-3 p-2 m-1 rounded " style="background-color: #09f;">
                                <font color=white size=+1><?php insurance('GBV') ?></font><br> GBV
                            </div>
                            <div class="col-md-3 p-2 m-1 rounded " style="background-color: #09f;">
                                <font color=white size=+1><?php insurance('EDEN CARE') ?></font><br> EDEN...
                            </div>
                            <div class="col-md-3 p-2 m-1 rounded " style="background-color: #09f;">
                                <font color=white size=+1><?php insurance('PRISONER') ?></font><br> PRISO...
                            </div>
                        </div>

                    </div>
                </div>
                <?php
        }
        function insurance($insu)
        {
          require 'link1.php';
          // $date = date('Y-m-d');
          $from_date = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-d');
          $to_date = isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d');

          $discharge = "SELECT DISTINCT o.client_id 
          FROM orders o
          LEFT JOIN patients p ON o.client_id = p.patient_id
          LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
          LEFT JOIN insurances i ON ip.insu_id = i.id
          WHERE o.client_id=p.patient_id 
          WHERE o.date BETWEEN '$from_date' AND '$to_date' AND o.client_id = p.client_id AND insurance = '$insu'";
          $comple = mysqli_query($con, $discharge);
          $completed = mysqli_num_rows($comple);
          echo $completed;
        }
        function createSection2($icon, $location, $title)
        { ?>
                <div class="col-xs-12 col-sm-6 col-md-3 col-lg-3" style="padding: 10px;">
                    <div class="dashboard-stats" style="padding: 30px 15px;"
                        onclick="location.href=<?= '\'' . $location . '\'' ?>">
                        <div class="text-center">
                            <span class="h1"><i class="fa fa-<? $icon ?> p-2"></i></span>
                            <div class="h5"><?= $title ?></div>
                        </div>
                    </div>
                </div>
                <?php
        }

        createSectionInsu('', '#', 'Today\'s Patients by Insurances');
        createSectionInsur('', '#', 'Today\'s Patients by Insurances');
        createSection2('address-card', '#', '');
        createSection2('handshake', '#', '');
        createSection2('shopping-bag', '#', '');
        createSection2('group', '#', '');
        // createSection2('bar-chart', '#', '');
        // createSection2('book', '#', '');
        // createSection2('book', '#', '');
        ?>

            </div>
            <!-- form content end -->

            <hr style="border-top: 2px solid #09f;">
        </div>
    </div>
</body>

</html>