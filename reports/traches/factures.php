<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Insurance Bills - Medisoft HIS</title>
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
    :root {
      --primary: #4f46e5;
      --primary-dark: #4338ca;
      --success: #10b981;
      --danger: #ef4444;
      --warning: #f59e0b;
      --info: #3b82f6;
      --light: #f8fafc;
      --dark: #1e293b;
      --border: #e2e8f0;
      --shadow: 0 1px 3px rgba(0,0,0,0.1);
      --shadow-lg: 0 10px 25px rgba(0,0,0,0.1);
    }

    body {
      margin: 0;
      padding: 0;
      background: linear-gradient(135deg, #56ccf2 0%, #2f80ed 100%);
      min-height: 100vh;
      font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
    }

    .content-wrapper {
      background: rgba(255, 255, 255, 0.95);
      border-radius: 16px;
      box-shadow: var(--shadow-lg);
      padding: 2rem;
      margin: 2rem auto;
      max-width: 98%;
    }

    .page-header {
      margin-bottom: 2rem;
      padding-bottom: 1rem;
      border-bottom: 2px solid var(--border);
    }

    .page-header h1 {
      color: var(--dark);
      font-size: 1.875rem;
      font-weight: 700;
      margin: 0;
    }

    .page-header p {
      color: #64748b;
      margin: 0.5rem 0 0;
    }

    .table-responsive {
      border-radius: 12px;
      overflow: hidden;
      box-shadow: var(--shadow);
      background: white;
    }

    .modern-table {
      width: 100%;
      border-collapse: separate;
      border-spacing: 0;
      font-size: 0.875rem;
    }

    .modern-table thead {
      background: linear-gradient(180deg, #0d6aa8 0%, #5fccdf 100%);
      color: white;
    }

    .modern-table th {
      padding: 1rem 0.75rem;
      font-weight: 600;
      text-align: center;
      border: 1px solid rgba(255,255,255,0.1);
      font-size: 0.8rem;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    .modern-table tbody tr {
      transition: all 0.2s ease;
      border-bottom: 1px solid var(--border);
    }

    .modern-table tbody tr:hover {
      background: #f1f5f9;
      transform: scale(1.01);
      box-shadow: var(--shadow);
    }

    .modern-table tbody tr:nth-child(even) {
      background: #f8fafc;
    }

    .modern-table td {
      padding: 0.875rem 0.75rem;
      text-align: center;
      border: 1px solid var(--border);
      color: var(--dark);
    }

    .modern-table td:first-child {
      font-weight: 600;
      color: var(--primary);
    }

    .invoice-link {
      display: inline-block;
      padding: 0.375rem 0.75rem;
      background: linear-gradient(180deg, #0d6aa8 0%, #5fccdf 100%);
      color: white;
      text-decoration: none;
      border-radius: 6px;
      font-weight: 500;
      transition: all 0.2s ease;
      margin: 2px;
    }

    .invoice-link:hover {
      background: var(--primary-dark);
      color: white;
      transform: translateY(-2px);
      box-shadow: 0 4px 8px rgba(79, 70, 229, 0.3);
    }

    .invoice-link strong {
      font-weight: 600;
    }

    .tm-info {
      display: block;
      font-size: 0.75rem;
      color: #64748b;
      margin-top: 0.25rem;
      padding-top: 0.25rem;
      border-top: 1px dashed var(--border);
    }

    .amount {
      font-weight: 600;
      color: white;
    }

    .total-cell {
      background: #fef3c7 !important;
      font-weight: 700;
      color: var(--dark);
      font-size: 0.95rem;
    }

    @media (max-width: 768px) {
      .content-wrapper {
        padding: 1rem;
        margin: 1rem;
      }

      .modern-table {
        font-size: 0.75rem;
      }

      .modern-table th,
      .modern-table td {
        padding: 0.5rem 0.25rem;
      }
    }
  </style>
</head>

<body>
  <?php include "sections/sidenav.html"; ?>
  <div class="container-fluid">
    <div class="content-wrapper">
      <!-- header section -->
      <?php
      include __DIR__ . '/../link.php';
      require "../php/reports-header.php";
      createHeaderDash('home', 'Factures', 'All insurance bills');
      ?>
      <!-- header section end -->

      <div class="page-header">
        <h1><i class="fas fa-file-invoice-dollar"></i> Insurance Bills</h1>
        <p>Comprehensive monthly billing report for all insurance providers</p>
      </div>

      <!-- form content -->
      <div class="table-responsive">
        <table class="modern-table">
          <thead>
            <tr>
              <th rowspan="2">No</th>
              <th rowspan="2">Period</th>
              <th colspan="15">Insurance Providers</th>
              <th rowspan="2">Total</th>
            </tr>
            <tr>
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
          </thead>
          <tbody>
            <?php
            $i = 0;
            //find the month
            $facture = "SELECT DISTINCT period FROM orders ORDER BY period DESC";
            $retvalfac = mysqli_query($link, $facture);
            if (! $retvalfac) {
              die('Could not get data: ' . mysqli_error($link));
            }
            while ($rowfac = mysqli_fetch_array($retvalfac, MYSQLI_ASSOC)) {
              $i++;
              echo '<tr>';
              echo '<td>' . $i . '</td>';
              $period = $rowfac['period'];
              echo '<td><strong>' . $rowfac['period'] . '</strong></td>';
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
              echo '<a class="invoice-link" href="../vouchers.php?p=' . $period . '" target="_blank"><strong>' . number_format($tmusa) . ' FRW</strong></a> ';
              echo '<a class="invoice-link" href="../hcbill3.php?p=' . $period . '" target="_blank"><i class="fas fa-file-alt"></i></a>';
              echo '<span class="tm-info">TM: ' . number_format($tm) . ' | AMB: ' . number_format($tambu) . ' | TOT: ' . number_format($t) . '</span>';
              echo '</td>';
              echo '<td><a class="invoice-link" href="../rssbinvoice.php?p=' . $period . '" target="_blank"><strong>' . number_format($trama) . ' FRW</strong></a>';
              echo '<span class="tm-info">TM: ' . number_format($trama * (100 / 85) * 0.15) . '</span>';
              echo '</td>';
              echo '<td><a class="invoice-link" href="../mminvoice.php?p=' . $period . '" target="_blank"><strong>' . number_format($tmmi * (100 / 85)) . ' FRW</strong></a> ';
              echo '<a class="invoice-link" href="../mminvoice2.php?p=' . $period . '" target="_blank"><i class="fas fa-file-alt"></i></a>';
              echo '<span class="tm-info">TM: ' . number_format($tmmi * (100 / 85) * 0.15) . '</span>';
              echo '</td>';
              echo '<td><a class="invoice-link" href="../mediplaninvoice.php?p=' . $period . '" target="_blank"><span class="amount">' . number_format($tmediplan) . '</span></a></td>';
              echo '<td><a class="invoice-link" href="../sanlaminvoice.php?p=' . $period . '" target="_blank"><span class="amount">' . number_format($tcorar) . '</span></a></td>';
              echo '<td><a class="invoice-link" href="../priminvoice.php?p=' . $period . '" target="_blank"><span class="amount">' . number_format($tprime) . '</span></a></td>';
              echo '<td><a class="invoice-link" href="../radiantinvoice.php?p=' . $period . '" target="_blank"><span class="amount">' . number_format($tradiant) . '</span></a></td>';
              echo '<td><a class="invoice-link" href="../compassinvoice.php?p=' . $period . '" target="_blank"><span class="amount">' . number_format($tcompassion) . '</span></a></td>';
              echo '<td><a class="invoice-link" href="../indigentinvoice.php?p=' . $period . '" target="_blank"><span class="amount">' . number_format($tindigent) . '</span></a></td>';
              echo '<td><a class="invoice-link" href="../priveinvoice.php?p=' . $period . '" target="_blank"><span class="amount">' . number_format($tprive) . '</span></a></td>';
              echo '<td><a class="invoice-link" href="../savechildreninvoice.php?p=' . $period . '" target="_blank"><span class="amount">' . number_format($tsavech) . '</span></a></td>';
              echo '<td><a class="invoice-link" href="../misurinvoice.php?p=' . $period . '" target="_blank"><span class="amount">' . number_format($tmisur) . '</span></a></td>';
              echo '<td><a class="invoice-link" href="../prisonerinvoice.php?p=' . $period . '" target="_blank"><span class="amount">' . number_format($tprisoner) . '</span></a></td>';
              echo '<td><a class="invoice-link" href="../ubfinvoice.php?p=' . $period . '" target="_blank"><span class="amount">' . number_format($tubf) . '</span></a></td>';
              echo '<td><a class="invoice-link" href="../edeninvoice.php?p=' . $period . '" target="_blank"><span class="amount">' . number_format($teden) . '</span></a></td>';
              echo '<td class="total-cell">' . number_format($gt) . ' FRW</td></tr>';
            }
            ?>
          </tbody>
        </table>
      </div>

    </div>
  </div>
</body>

</html>