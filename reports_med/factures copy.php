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
      include __DIR__ . '/../link.php';
      require "../php/reports-header.php";
      createHeaderDash('home', 'Factures', 'All insurance bills');
      ?>
      <!-- header section end -->

      <!-- form content -->
      <div class="row">
        <div class="col-md-12">
          <table width="100%" style="font-size:15px;color:#000;" cellspacing="0" cellpadding="3">
            <tr style="background-color:#999;border:1px solid #000;">
              <th rowspan="2" style="border:1px solid #000;">No</th>
              <th rowspan="2" style="border:1px solid #000;">MOIS</th>
              <th colspan="15" class="text-center">ASSURANCES</th>
              <th rowspan="2" style="border:1px solid #000;">TOTAL</th>
            </tr>
            <tr style="background-color:#E6E6E6;">
              <th style="border:1px solid #000;">MUSA</th>
              <th style="border:1px solid #000;">RSSB/RAMA</th>
              <th style="border:1px solid #000;">MMI</th>
              <th style="border:1px solid #000;">MEDIPLAN</th>
              <th style="border:1px solid #000;">SANLAM</th>
              <th style="border:1px solid #000;">PRIME</th>
              <th style="border:1px solid #000;">RADIANT</th>
              <th style="border:1px solid #000;">COMPASSION</th>
              <th style="border:1px solid #000;">INDIGENTS</th>
              <th style="border:1px solid #000;">PRIVE</th>
              <th style="border:1px solid #000;">ALIGHT/UNHCR</th>
              <th style="border:1px solid #000;">MIS.UR</th>
              <th style="border:1px solid #000;">PRISONER</th>
              <th style="border:1px solid #000;">UBF</th>
              <th style="border:1px solid #000;">EDEN CARE</th>
            </tr>
            <?php
            $i = 0;
            //find the month
            // $facture = ;
            $retvalfac = mysqli_query($link, "SELECT DISTINCT period FROM orders ORDER BY period DESC");
            if (! $retvalfac) {
              die('Could not get data: ' . mysqli_error($link));
            }
            while ($rowfac = mysqli_fetch_array($retvalfac, MYSQLI_ASSOC)) {
              $i++;
              if ($i % 2 == 0)
                echo '<tr bgcolor="#FFFFFF" class="tr">';
              else
                echo '<tr style="background-color:#E6E6E6;" class="tr">';
              echo '<td>' . $i . '</td>';
              $period = $rowfac['period'];
              echo '<td>' . $rowfac['period'] . '</td>';
              //find wht i need about the month found
              $musa = 0;
              $rama = 0;
              $mmi = 0;
              $mediplan = 0;
              $corar = 0;
              $radiant = 0;
              $compassion = 0;
              $indigent = 0;
              $prive = 0;
              $tprime  = 0;
              $misur = 0;
              $ubf = 0;
              $eden = 0;
              $prisoner = 0;
              $children = 0;
              $tmusa = 0;
              $trama = 0;
              $tmmi = 0;
              $tmediplan = 0;
              $tcorar = 0;
              $tradiant = 0;
              $tcompassion = 0;
              $tindigent = 0;
              $tprive = 0;
              $tm = 0;
              $gt = 0;
              $ambu = 0;
              $tambu = 0;
              $t = 0;
              $prime = 0;
              $tmisur = 0;
              $tprisoner = 0;
              $tubf = 0;
              $teden = 0;
              $tsavech = 0;
              $facture1 = "SELECT i.insurance,ip.categorie,type,quantity,unityp,insured,item 
                      FROM orders o
        LEFT JOIN patients p ON o.client_id = p.patient_id
        LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
        LEFT JOIN insurances i ON ip.insu_id = i.id
        WHERE o.client_id=p.patient_id  AND period='$period'";
              $retvalfac1 = mysqli_query($link, $facture1);
              if (! $retvalfac1) {
                die('Could not get data: ' . mysqli_error($link));
              }
              while ($rowfac1 = mysqli_fetch_array($retvalfac1, MYSQLI_ASSOC)) {
                $insurance = $rowfac1['insurance'];
                $categorie = $rowfac1['categorie'];
                switch ($insurance) {
                  case "MUSA": {
                      if ($rowfac1['type'] == 'TM' && $rowfac1['insured'] == 0 && $rowfac1['item'] == 'MUSA-TM') {
                        $tm += 200;
                      }
                      if ($rowfac1['type'] == 'ambulance' && $rowfac1['insured'] == 1 && $categorie > 1) {
                        $ambu = $rowfac1['quantity'] * $rowfac1['unityp'];
                        $tambu += $ambu;
                      }
                      if ($rowfac1['insured'] == 1) {
                        $musa = $rowfac1['quantity'] * $rowfac1['unityp'];
                        $tmusa += $musa;
                      }
                      break;
                    }
                  case "RSSB": {
                      $rama = $rowfac1['quantity'] * $rowfac1['unityp'];
                      $trama += $rama;
                      break;
                    }
                  case "MMI": {
                      if ($rowfac1['insured'] == 1) {
                        $mmi = $rowfac1['quantity'] * $rowfac1['unityp'];
                        $tmmi += $mmi;
                      }
                      break;
                    }
                  case "MEDIPLAN": {
                      $mediplan = $rowfac1['quantity'] * $rowfac1['unityp'];
                      $tmediplan += $mediplan;
                      break;
                    }
                  case "SANLAM": {
                      $corar = $rowfac1['quantity'] * $rowfac1['unityp'];
                      $tcorar += $corar;
                      break;
                    }
                  case "PRIME": {
                      $prime = $rowfac1['quantity'] * $rowfac1['unityp'];
                      $tprime += $prime;
                      break;
                    }
                  case "RADIANT": {
                      $radiant = $rowfac1['quantity'] * $rowfac1['unityp'];
                      $tradiant += $radiant;
                      break;
                    }
                  case "COMPASSION": {
                      $compassion = $rowfac1['quantity'] * $rowfac1['unityp'];
                      $tcompassion += $compassion;
                      break;
                    }
                  case "INDIGENT": {
                      $indigent = $rowfac1['quantity'] * $rowfac1['unityp'];
                      $tindigent += $indigent;
                      break;
                    }
                  case "PRIVE": {
                      $prive = $rowfac1['quantity'] * $rowfac1['unityp'];
                      $tprive += $prive;
                      break;
                    }
                  case "UR": {
                      $misur = $rowfac1['quantity'] * $rowfac1['unityp'];
                      $tmisur += $misur;
                      break;
                    }
                  case "UBF": {
                      $ubf = $rowfac1['quantity'] * $rowfac1['unityp'];
                      $tubf += $ubf;
                      break;
                    }
                  case "EDEN CARE": {
                      $eden = $rowfac1['quantity'] * $rowfac1['unityp'];
                      $teden += $eden;
                      break;
                    }
                  case "PRISONER": {
                      $prisoner = $rowfac1['quantity'] * $rowfac1['unityp'];
                      $tprisoner += $prisoner;
                      break;
                    }
                  case "ALIGHT/UNHCR": {
                      $children = $rowfac1['quantity'] * $rowfac1['unityp'];
                      $tsavech += $children;
                      break;
                    }
                }
              }
              //$tmusa=$tmusa-$tm;
              $trama = $trama - ($trama * 0.15);
              $tmmi = $tmmi - ($tmmi * 0.15);
              $tmediplan = $tmediplan - ($tmediplan * 0.10);
              $tcorar = $tcorar - ($tcorar * 0.10); //not yet confirmed(%)
              $tradiant = $tradiant - ($tradiant * 0.10); //not yet confirmed(%)
              $gt = $tmusa + $trama + $tmmi + $tmediplan + $tcorar + $tradiant + $tcompassion + $tindigent + $tprive + $tsavech + $tprisoner + $tubf + $teden + $misur;
              $tambu = $tambu * 0.1;
              $t = $tambu + $tm;
              echo '<td>';
              echo '[<a href="../vouchers.php?p=' . $period . '" target="_blank"><strong>' . $tmusa . '  FRW</strong></a>]';
              echo '[<a href="../hcbill3.php?p=' . $period . '" target="_blank"><strong>....</strong></a>]<br>__________';
              echo '(TM:' . $tm . ')<BR>(TM-AMB.:' . $tambu . ')<BR>(TM-TOT.:' . $t . ')';
              echo '</td>';
              echo '<td> <a href="../rssbinvoice.php?p=' . $period . '" target="_blank"><strong>' . $trama . '  FRW</strong></a>';
              echo '<br>________<br>';
              echo '(TM:' . $trama * (100 / 85) * 0.15 . ')';
              echo '</td>';
              echo '<td> <a href="../mminvoice.php?p=' . $period . '" target="_blank"><strong>' . $tmmi * (100 / 85) . '  FRW</strong></a>';
              echo '[<a href="../mminvoice2.php?p=' . $period . '" target="_blank"><strong>....</strong></a>]<br>__________<br>';
              echo '(TM:' . $tmmi * (100 / 85) * 0.15 . ')';
              echo '</td>';
              echo '<td> <a href="../mediplaninvoice.php?p=' . $period . '" target="_blank">' . $tmediplan . '</a></td>';
              echo '<td> <a href="../sanlaminvoice.php?p=' . $period . '" target="_blank">' . $tcorar . '</a></td>';
              echo '<td> <a href="../priminvoice.php?p=' . $period . '" target="_blank">' . $tprime . '</a></td>';
              echo '<td> <a href="../radiantinvoice.php?p=' . $period . '" target="_blank">' . $tradiant . '</a></td>';
              echo '<td> <a href="../compassinvoice.php?p=' . $period . '" target="_blank">' . $tcompassion . '</a></td>';
              echo '<td> <a href="../indigentinvoice.php?p=' . $period . '" target="_blank">' . $tindigent . '</a></td>';
              echo '<td> <a href="../priveinvoice.php?p=' . $period . '" target="_blank">' . $tprive . '</a></td>';
              echo '<td> <a href="../savechildreninvoice.php?p=' . $period . '" target="_blank">' . $tsavech . '</a></td>';
              echo '<td> <a href="../misurinvoice.php?p=' . $period . '" target="_blank">' . $tmisur . '</a></td>';
              echo '<td> <a href="../prisonerinvoice.php?p=' . $period . '" target="_blank">' . $prisoner . '</a></td>';
              echo '<td> <a href="../ubfinvoice.php?p=' . $period . '" target="_blank">' . $ubf . '</a></td>';
              echo '<td> <a href="../edeninvoice.php?p=' . $period . '" target="_blank">' . $eden . '</a></td>';
              echo '<td> ' . $gt . '</td></tr></div>';
            }
            echo '<tr>';
            echo '</tr>';
            ?>
          </table>
        </div>
      </div>

    </div>
  </div>
</body>

</html>