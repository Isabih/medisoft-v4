<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
  <meta charset="utf-8">
  <title>Dashboard - Home</title>
  <link rel="stylesheet" href="../../bootstrap/css/bootstrap.min.css">
  <script src="../../bootstrap/js/jquery.min.js"></script>
  <script src="../../bootstrap/js/bootstrap.min.js"></script>
  <link href="../../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link href="../../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
  <link href="../../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
  <link rel="shortcut icon" href="../../img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="../../css/sidenav-home.css">
  <link rel="stylesheet" href="../../css/sidemenu.css">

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
  <?php include "sections/sidenav.html"; ?>
  <div class="container-fluid">
    <div class="container">
      <!-- header section -->
      <?php
      require "../../php/reports-ncds-header.php";
      createHeaderDash('home', 'Heart Failure', 'Follow up');
      ?>
      <!-- header section end -->

      <!-- form content -->
      <div class="row">
        <div class="col-md-12">
          <div class="card">
            <div class="card-body" style="overflow-x:scroll ;height: 640px;">
              <h5 class="card-title">Heart Failure Report</h5>
              <p class="card-text">This report provides a detailed overview of heart failure management and treatment
                for the selected client over a period of 36 months.</p>
              <?php
              include '../../link.php';
              if ($client_id) {
                $finalMonthlyTTT = [];

                $stmt = mysqli_prepare($link, "SELECT 
                      m19.mois,
                      m19.value,
                      CAST(m26.ttt AS UNSIGNED),
                      p.ncds
                    FROM ncds m19
                    LEFT JOIN ncds m26 ON m19.client_id = m26.client_id AND m26.vitael_id = 26
                    LEFT JOIN products p ON CAST(m26.ttt AS UNSIGNED) = p.prod_id
                    WHERE m19.client_id = ?
                      AND m19.vitael_id = 19
                      AND m19.value = 3
                      AND m19.mois BETWEEN 0 AND 36
                    ORDER BY m19.mois
                ");
                mysqli_stmt_bind_param($stmt, 's', $client_id);
                mysqli_stmt_execute($stmt);

                mysqli_stmt_bind_result($stmt, $mois, $value, $prodId, $ncds);

                while (mysqli_stmt_fetch($stmt)) {
                  $m = (int)$mois;
                  if (!isset($finalMonthlyTTT[$m]['value_3'])) {
                    $finalMonthlyTTT[$m]['value_3'] = [];
                  }
                  if ($ncds) {
                    $finalMonthlyTTT[$m]['value_3'][] = $ncds;
                  }
                }
                mysqli_stmt_close($stmt);
              }
              ?>
              <table style="width:99%" border="1" class="table table-bordered table-sm bg-white">

                <tr>
                  <th colspan="37" style="text-align:center;">HEART FAILURE</th>
                </tr>
                <tr style="font-size: small;">
                  <td>No</td>
                  <td>Code</td>
                  <td>Name</td>
                  <td>Date</td>
                  <?php for ($m = 0; $m <= 36; $m++): ?>
                    <td style="text-align: center; font-weight: bold;">
                      <?= $m === 0 ? 'Month 0' : "Month $m" ?>
                    </td>
                  <?php endfor; ?>
                </tr>
                <tr style="font-size: small;">
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <?php for ($m = 0; $m <= 36; $m++): ?>
                    <td>HEART FAILURE TTT</td>
                  <?php endfor; ?>
                </tr>
                <?php
                $i = 0;
                // Query to get distinct patient data with ncds info
                $stmt = mysqli_query($link, "SELECT DISTINCT p.patient_id, p.beneficiary, n.date, n.vitael_id, n.mois, n.value 
                    FROM ncds n
                    LEFT JOIN patients p ON n.client_id = p.patient_id
                    WHERE n.vitael_id = 19 AND n.value = 4 AND n.mois BETWEEN 0 AND 36
                    ORDER BY n.mois
                ");

                // Loop through results and display beneficiary details
                while ($row = mysqli_fetch_assoc($stmt)) :
                  $patientId   = $row['patient_id'];
                  $beneficiary = htmlspecialchars($row['beneficiary']); // fixed typo
                  $date        = htmlspecialchars($row['date']);
                  $vitaelId    = (int)$row['vitael_id'];
                  $mois        = (int)$row['mois'];
                  $value       = (int)$row['value'];
                  $i++;
                ?>
                  <tr>
                    <td rowspan="2" align="center"><?= $i; ?></td>
                    <td rowspan="2" align="center"><?= $patientId; ?></td>
                    <td rowspan="2" align="center" style="word-wrap:normal;"><?= $beneficiary ?></td>
                    <td rowspan="2" align="center"><?= $date ?></td>
                    <?php
                    for ($m = 0; $m <= 36; $m++) {
                      $data = $monthlyPressure[$m] ?? [];

                      if (
                        isset($data['diagnosis_value'], $data['systolic'], $data['diastolic']) &&
                        $data['diagnosis_value'] === 3 &&
                        is_numeric($data['systolic']) && is_numeric($data['diastolic'])
                      ) {
                        echo '<td>' . htmlspecialchars($data['systolic'] . '/' . $data['diastolic']) . '</td>';
                      } else {
                        echo '<td><span style="color:#ccc;">-</span></td>';
                      }
                    }
                    ?>
                  </tr>
                  <tr style="font-size: medium;">
                    <?php for ($m = 0; $m <= 36; $m++): ?>
                      <td>
                        <?php
                        if (!empty($finalMonthlyTTT[$m]['value_3'])) {
                          $uniqueNcds = array_unique($finalMonthlyTTT[$m]['value_3']);
                          echo htmlspecialchars(implode(', ', $uniqueNcds));
                        } else {
                          echo '<span style="color:#ccc;">-</span>';
                        }
                        ?>
                      </td>
                    <?php endfor; ?>
                  </tr>
                <?php endwhile; ?>
              </table>

            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</body>

</html>