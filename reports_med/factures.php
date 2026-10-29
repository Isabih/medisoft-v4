<?php
// PDO Connection
include '../link.php';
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
      <?php
      require "../php/reports-header.php";
      createHeaderDash('home', 'Factures', 'All insurance bills');
      ?>

      <div class="row">
        <div class="col-md-12">
          <table width="100%" style="font-size:15px;color:#000;" cellspacing="0" cellpadding="3">
            <tr style="background-color:#999;border:1px solid #000;">
              <th rowspan="2">No</th>
              <th rowspan="2">MOIS</th>
              <th colspan="15" class="text-center">ASSURANCES</th>
              <th rowspan="2">TOTAL</th>
            </tr>
            <tr style="background-color:#E6E6E6;">
              <th>MUSA</th>
              <th>RSSB/RAMA</th>
              <th>MMI</th>
              <th>MEDIPLAN</th>
              <th>SANLAM</th>
              <th>PRIME</th>
              <th>RADIANT</th>
              <th>COMPASSION</th>
              <th>INDIGENTS</th>
              <th>PRIVE</th>
              <th>ALIGHT/UNHCR</th>
              <th>MIS.UR</th>
              <th>PRISONER</th>
              <th>UBF</th>
              <th>EDEN CARE</th>
            </tr>

            <?php
            $i = 0;
            $stmt = $dbh->query("SELECT DISTINCT period FROM orders ORDER BY period DESC");
            while ($rowfac = $stmt->fetch(PDO::FETCH_ASSOC)) {
              $i++;
              echo ($i % 2 == 0) ? '<tr bgcolor="#FFFFFF">' : '<tr style="background-color:#E6E6E6;">';
              $period = $rowfac['period'];
              echo "<td>$i</td><td>$period</td>";

              $totals = [
                "MUSA" => 0,
                "RSSB" => 0,
                "MMI" => 0,
                "MEDIPLAN" => 0,
                "SANLAM" => 0,
                "PRIME" => 0,
                "RADIANT" => 0,
                "COMPASSION" => 0,
                "INDIGENT" => 0,
                "PRIVE" => 0,
                "ALIGHT/UNHCR" => 0,
                "UR" => 0,
                "PRISONER" => 0,
                "UBF" => 0,
                "EDEN CARE" => 0
              ];
              $tm = $tambu = $gt = 0;

              $facture = $dbh->prepare("SELECT c.insurance,c.categorie,o.type,o.quantity,o.unityp,o.insured,o.item 
                                         FROM clients c INNER JOIN orders o ON c.client_id = o.client_id 
                                         WHERE o.period = ?");
              $facture->execute([$period]);

              while ($row = $facture->fetch(PDO::FETCH_ASSOC)) {
                $amount = $row['quantity'] * $row['unityp'];
                $insurance = $row['insurance'];
                $categorie = $row['categorie'];
                if ($insurance === "MUSA") {
                  if ($row['type'] == 'TM' && $row['insured'] == 0 && $row['item'] == 'MUSA-TM') $tm += 200;
                  if ($row['type'] == 'ambulance' && $row['insured'] == 1 && $categorie > 1) $tambu += $amount;
                  if ($row['insured'] == 1) $totals["MUSA"] += $amount;
                } else if (isset($totals[$insurance])) {
                  if ($insurance === "MMI" && $row['insured'] != 1) continue;
                  $totals[$insurance] += $amount;
                }
              }

              $totals["RSSB"] *= 0.85;
              $totals["MMI"] *= 0.85;
              $totals["MEDIPLAN"] *= 0.90;
              $totals["SANLAM"] *= 0.90;
              $totals["RADIANT"] *= 0.90;
              $gt = array_sum($totals);
              $tambu *= 0.1;
              $t = $tambu + $tm;

              echo '<td>';
              echo '[<a href="../vouchers.php?p=' . $period . '" target="_blank"><strong>' . $totals['MUSA'] . ' FRW</strong></a>]';
              echo '[<a href="../hcbill3.php?p=' . $period . '" target="_blank"><strong>....</strong></a>]<br>__________';
              echo '(TM:' . $tm . ')<br>(TM-AMB.:' . $tambu . ')<br>(TM-TOT.:' . $t . ')';
              echo '</td>';

              echo '<td> <a href="../rssbinvoice.php?p=' . $period . '" target="_blank"><strong>' . $totals['RSSB'] . ' FRW</strong></a>';
              echo '<br>________<br>';
              echo '(TM:' . ($totals['RSSB'] * (100 / 85) * 0.15) . ')</td>';

              echo '<td> <a href="../mminvoice.php?p=' . $period . '" target="_blank"><strong>' . ($totals['MMI'] * (100 / 85)) . ' FRW</strong></a>';
              echo '[<a href="../mminvoice2.php?p=' . $period . '" target="_blank"><strong>....</strong></a>]<br>__________<br>';
              echo '(TM:' . ($totals['MMI'] * (100 / 85) * 0.15) . ')</td>';

              echo '<td> <a href="../mediplaninvoice.php?p=' . $period . '" target="_blank">' . $totals['MEDIPLAN'] . '</a></td>';
              echo '<td> <a href="../sanlaminvoice.php?p=' . $period . '" target="_blank">' . $totals['SANLAM'] . '</a></td>';
              echo '<td> <a href="../priminvoice.php?p=' . $period . '" target="_blank">' . $totals['PRIME'] . '</a></td>';
              echo '<td> <a href="../radiantinvoice.php?p=' . $period . '" target="_blank">' . $totals['RADIANT'] . '</a></td>';
              echo '<td> <a href="../compassinvoice.php?p=' . $period . '" target="_blank">' . $totals['COMPASSION'] . '</a></td>';
              echo '<td> <a href="../indigentinvoice.php?p=' . $period . '" target="_blank">' . $totals['INDIGENT'] . '</a></td>';
              echo '<td> <a href="../priveinvoice.php?p=' . $period . '" target="_blank">' . $totals['PRIVE'] . '</a></td>';
              echo '<td> <a href="../savechildreninvoice.php?p=' . $period . '" target="_blank">' . $totals['ALIGHT/UNHCR'] . '</a></td>';
              echo '<td> <a href="../misurinvoice.php?p=' . $period . '" target="_blank">' . $totals['UR'] . '</a></td>';
              echo '<td> <a href="../prisonerinvoice.php?p=' . $period . '" target="_blank">' . $totals['PRISONER'] . '</a></td>';
              echo '<td> <a href="../ubfinvoice.php?p=' . $period . '" target="_blank">' . $totals['UBF'] . '</a></td>';
              echo '<td> <a href="../edeninvoice.php?p=' . $period . '" target="_blank">' . $totals['EDEN CARE'] . '</a></td>';
              echo '<td>' . $gt . '</td></tr>';
            }
            ?>
          </table>
        </div>
      </div>
    </div>
  </div>
</body>

</html>