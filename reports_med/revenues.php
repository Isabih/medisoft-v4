<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 30000);
?>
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
  <link rel="stylesheet" href="../css/reporting.css">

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
<?php require_once __DIR__ . '/../lang/i18n_tag.php'; ?>
</head>

<body>
  <?php include "sections/sidenav.html"; ?>
  <div class="container-fluid">
    <div class="container">
      <!-- header section -->
      <?php
      require "../php/reports-header.php";
      createHeaderDash('home', 'Reports', 'Monthly Revenues');
      require "../link.php";
      ?>
      <!-- header section end -->

      <!-- form content -->
      <div class="card" style="overflow: auto;">
        <div class="card-body">
          <div class="row ">
            <div class="col-md-4">
              <fieldset>
                <legend>Revenues Period</legend>
                <form action="" method="post">
                  <div class="d-flex">
                    <div>
                      <!-- <label for="periode">&nbsp;</label> -->
                      <select class="form-control mx-2" style="width:230px;" id="periode" name="periode">
                        <?php
                        $per = "SELECT DISTINCT period  FROM orders ORDER BY time DESC";
                        $retvalper = mysqli_query($link, $per);
                        if (!$retvalper) {
                          die('Could not get data: ' . mysqli_error($link));
                        }
                        while ($rowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                          echo '<option value="' . $rowper['period'] . '">' . $rowper['period'] . '</option>';
                        }
                        ?>
                      </select>
                    </div>

                    <div>
                      <!-- <label for="submit">&nbsp;</label> -->
                      <button class="btn btn-primary" type="submit" id="submit" name="submit" value="submit">OK</button>
                    </div>
                  </div>
                </form>
              </fieldset>
            </div>
          </div>
          <div class="row">
            <div class="col-md-9">
              <?php
              $defper = "SELECT DISTINCT period  FROM orders ORDER BY time DESC LIMIT 1";
              $defretvalper = mysqli_query($link, $defper);
              if (!$retvalper) {
                die('Could not get data: ' . mysqli_error($link));
              }
              while ($defrowper = mysqli_fetch_array($defretvalper, MYSQLI_ASSOC)) {
                $defperiod = $defrowper['period'];
              }


              ?>
            </div>
            <div class="col-md-12">
              <table class="text-dark" width="100%" height="194" border="1" cellpadding="0" cellspacing="0">
                <tr>
                  <th class="text-center" colspan="17"><?php if (isset($_POST['periode'])) $defperiod;
                                                        else echo 'No period Selected'; ?></th>
                </tr>
                <tr>
                  <?php
                  cost_header('Assurances', 180, '#FFF');
                  cost_header('COST FOR CONSULTATION', 50, '#ccc');
                  cost_header('COST FOR LABORATORY TESTS', 50, '#ccc');
                  cost_header('COST FOR MEDICAL IMAGING', 50, '#ccc');
                  cost_header('COST FOR HOSPITALISATION', 50, '#ccc');
                  cost_header('OPHTALMOLOGY', 50, '#ccc');
                  cost_header('PHYSIOTHELAPY', 50, '#ccc');
                  cost_header('CPN', 50, '#ccc');
                  cost_header('MAT', 50, '#ccc');
                  cost_header('PF', 50, '#ccc');
                  cost_header('COST FOR PRCEDURES AND MATERIALS', 50, '#ccc');
                  cost_header('COST FOR OTHERS CONSUMABLES', 50, '#ccc');
                  cost_header('COST FOR AMBULANCES ', 50, '#ccc');
                  cost_header('COST FOR MEDECINES', 50, '#ccc');
                  cost_header('TOTAL AMOUNT', 50, '#ccc');
                  cost_header('15% TOTAL AMOUNT', 50, '#ccc');
                  cost_header('85% TOTAL AMOUNT', 50, '#ccc');
                  ?>
                </tr>
                <?php
                if (isset($_POST['periode'])) {
                  $defperiod = $_POST['periode'];
                ?>
                  <tr>
                    <?php
                    cost_calculation($link, $defperiod, 'RSSB');
                    ?>
                  </tr>
                  <tr>
                    <?php
                    cost_calculation($link, $defperiod, 'MMI');
                    ?>
                  </tr>
                  <tr>
                    <?php
                    cost_calculation($link, $defperiod, 'MUSA');
                    ?>
                  </tr>
                  <tr>
                    <?php
                    cost_calculation($link, $defperiod, 'INDIGENTS');
                    ?>
                  </tr>
                  <tr>
                    <?php
                    cost_calculation($link, $defperiod, 'PRIVE');
                    ?>
                  </tr>
                  <tr>
                    <?php
                    cost_calculation($link, $defperiod, 'ALIGHT/UNHCR');
                    ?>
                  </tr>
                  <tr>
                    <?php
                    cost_calculation($link, $defperiod, 'MIS UR');
                    ?>
                  </tr>
                  <tr>
                    <?php
                    cost_calculation($link, $defperiod, 'PRISONERS');
                    ?>
                  </tr>
                  <tr>
                    <?php
                    cost_calculation($link, $defperiod, 'UBF');
                    ?>
                  </tr>
                  <tr>
                    <?php
                    cost_calculation($link, $defperiod, 'EDEN CARE');
                    ?>
                  </tr>
                  <tr>
                    <?php
                    tot_calculation($link, $defperiod, 'TOTAL');
                    ?>
                  </tr>
                <?php } ?>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php
  function cost_calculation($link, $defperiod, $insu)
  {
    echo '<td class="p-2">' . $insu . '</td>';
    echo '<td class="p-2">' . calculate($link, 'consultation', $defperiod, $insu) . '</td>';
    echo '<td class="p-2">' . calculate($link, 'laboratoire', $defperiod, $insu) . '</td>';
    echo '<td class="p-2">' . calculate($link, '', $defperiod, $insu) . '</td>';
    echo '<td class="p-2">' . calculate($link, 'hospitalisation', $defperiod, $insu) . '</td>';
    echo '<td class="p-2">' . calculate($link, '', $defperiod, $insu) . '</td>';
    echo '<td class="p-2">' . calculate($link, '', $defperiod, $insu) . '</td>';
    echo '<td class="p-2">' . calculate($link, '', $defperiod, $insu) . '</td>';
    echo '<td class="p-2">' . calculate($link, '', $defperiod, $insu) . '</td>';
    echo '<td class="p-2">' . calculate($link, '', $defperiod, $insu) . '</td>';
    echo '<td class="p-2">' . calculate($link, '', $defperiod, $insu) . '</td>';
    echo '<td class="p-2">' . calculate($link, 'medical', $defperiod, $insu) . '</td>';
    echo '<td class="p-2">' . calculate($link, 'ambulance', $defperiod, $insu) . '</td>';
    echo '<td class="p-2">' . calculate($link, 'med', $defperiod, $insu) . '</td>';
    echo '<td class="p-2">' . tot_insu_calculate($link, $defperiod, $insu) . '</td>';
    echo '<td class="p-2">' . round(tot_insu_calculate($link, $defperiod, $insu) * 0.15, 2) . '</td>';
    echo '<td class="p-2">' . round(tot_insu_calculate($link, $defperiod, $insu) * 0.85, 2) . '</td>';
  }

  function tot_calculation($link, $defperiod, $insu)
  {
    echo '<td class="p-2">' . $insu . '</td>';
    echo '<td class="p-2">' . TOT_calculate($link, 'consultation', $defperiod) . '</td>';
    echo '<td class="p-2">' . tot_calculate($link, 'laboratoire', $defperiod) . '</td>';
    echo '<td class="p-2">' . tot_calculate($link, '', $defperiod) . '</td>';
    echo '<td class="p-2">' . tot_calculate($link, 'hospitalisation', $defperiod) . '</td>';
    echo '<td class="p-2">' . tot_calculate($link, '', $defperiod) . '</td>';
    echo '<td class="p-2">' . tot_calculate($link, '', $defperiod) . '</td>';
    echo '<td class="p-2">' . tot_calculate($link, '', $defperiod) . '</td>';
    echo '<td class="p-2">' . tot_calculate($link, '', $defperiod) . '</td>';
    echo '<td class="p-2">' . tot_calculate($link, '', $defperiod) . '</td>';
    echo '<td class="p-2">' . tot_calculate($link, '', $defperiod) . '</td>';
    echo '<td class="p-2">' . tot_calculate($link, 'medical', $defperiod) . '</td>';
    echo '<td class="p-2">' . tot_calculate($link, 'ambulance', $defperiod) . '</td>';
    echo '<td class="p-2">' . tot_calculate($link, 'med', $defperiod) . '</td>';
    echo '<td class="p-2">' . gtot_insu_calculate($link, $defperiod) . '</td>';
    echo '<td class="p-2">' . round(gtot_insu_calculate($link, $defperiod) * 0.15, 2) . '</td>';
    echo '<td class="p-2">' . round(gtot_insu_calculate($link, $defperiod) * 0.85, 2) . '</td>';
  }

  function cost_header($title, $width, $bgcolor)
  {
    echo '<th bgcolor=' . $bgcolor . ' class="p-2" width="' . $width . '%">' . $title . '</th>';
  }

  function calculate($link, $type, $defperiod, $insu)
  {
    $totc = 0;
    if ($type == 'med')
      $cost_calc =  mysqli_query($link, "SELECT SUM(quantity), unityp  FROM invoice_prod WHERE type='$type' AND period='$defperiod' AND insurance = '$insu'");
    elseif ($type == 'medical')
      $cost_calc =  mysqli_query($link, "SELECT SUM(quantity), unityp  FROM invoice_conso WHERE type='$type' AND period='$defperiod' AND insurance = '$insu'");
    else
      $cost_calc =  mysqli_query($link, "SELECT SUM(quantity), unityp  FROM invoice_act WHERE type='$type' AND period='$defperiod' AND insurance = '$insu'");
    if (!$cost_calc) {
      die('Could not get data: ' . mysqli_error($link));
    }
    while ($rowmed1 = mysqli_fetch_array($cost_calc, MYSQLI_ASSOC)) {
      $medcost = $rowmed1['SUM(quantity)'] * $rowmed1['unityp'];
      $totc += $medcost;
    }
    return $totc;
  }


  function tot_calculate($link, $type, $defperiod)
  {
    $totalc = 0;
    $totalc = calculate($link, $type, $defperiod, 'RSSB') + calculate($link, $type, $defperiod, 'MMI') + calculate($link, $type, $defperiod, 'MUSA') + calculate($link, $type, $defperiod, 'INDIGENTS') + calculate($link, $type, $defperiod, 'PRIVE') + calculate($link, $type, $defperiod, 'ALIGHT/UNHCR') + calculate($link, $type, $defperiod, 'MIS UR') + calculate($link, $type, $defperiod, 'PRISONERS') + calculate($link, $type, $defperiod, 'UBF') + calculate($link, $type, $defperiod, 'EDEN CARE');
    return $totalc;
  }

  function tot_insu_calculate($link, $defperiod, $insu)
  {
    $totalc = 0;
    $totalc = calculate($link, 'consultation', $defperiod, $insu) + calculate($link, 'laboratoire', $defperiod, $insu) + calculate($link, '', $defperiod, $insu) + calculate($link, 'hospitalisation', $defperiod, $insu) + calculate($link, '', $defperiod, $insu) + calculate($link, '', $defperiod, $insu) + calculate($link, '', $defperiod, $insu) + calculate($link, '', $defperiod, $insu) + calculate($link, '', $defperiod, $insu) + calculate($link, '', $defperiod, $insu) + calculate($link, 'medical', $defperiod, $insu) + calculate($link, 'ambulance', $defperiod, $insu) + calculate($link, 'med', $defperiod, $insu);
    return $totalc;
  }

  function gtot_insu_calculate($link, $defperiod)
  {
    $totalc = 0;
    $totalc = tot_insu_calculate($link, $defperiod, 'RSSB') + tot_insu_calculate($link, $defperiod, 'MMI') + tot_insu_calculate($link, $defperiod, 'MUSA') + tot_insu_calculate($link, $defperiod, 'INDIGENTS') + tot_insu_calculate($link, $defperiod, 'PRIVE') + tot_insu_calculate($link, $defperiod, 'ALIGHT/UNHCR') + tot_insu_calculate($link, $defperiod, 'MIS UR') + tot_insu_calculate($link, $defperiod, 'PRISONERS') + tot_insu_calculate($link, $defperiod, 'UBF') + tot_insu_calculate($link, $defperiod, 'EDEN CARE');
    return $totalc;
  }
  ?>
</body>

</html>