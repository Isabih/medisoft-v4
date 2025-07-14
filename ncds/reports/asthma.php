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
</head>

<body>
  <?php include "sections/sidenav.html"; ?>
  <div class="container-fluid">
    <div class="container">
      <!-- header section -->
      <?php
        require __DIR__."/../../php/reports-ncds-header.php";
        createHeaderDash('home', 'Asthma', 'Follow up');
        require_once __DIR__ . '/../sections/vitals.php';
      ?>

      <!-- header section end -->

      <!-- form content -->
      <div class="row">
        <div class="col-md-12">
          <div class="card">
            <div class="card-body" style="overflow-x:scroll ;height: 640px;">
              <h5 class="card-title">Asthma Report</h5>
              <p class="card-text">This report provides a detailed overview of asthma management and treatment
                for the selected client over a period of 36 months.</p>
              <?php
              // asthma-table.php
              include '../../link.php';
              ?>

              <table style="width:99%" border="1" class="table table-bordered table-sm bg-white">
                <tr>
                  <th colspan="37" style="text-align:center;">ASTHMA<?php $como = 1; ?></th>
                </tr>
                <tr style="font-size: small;">
                  <td>No</td>
                  <td>Code</td>
                  <td>Name</td>
                  <td>Date</td>
                  <?php for ($m = 0; $m <= 36; $m++): ?>
                    <td style="text-align: center; font-weight: bold;">
                      <?php
                      $monthLabel = $m == 0 ? 'Month 0' : "Month $m";
                      echo htmlspecialchars($monthLabel);
                      ?>
                    </td>
                  <?php endfor; ?>
                </tr>
                <tr style="font-size: small;">
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <?php for ($m = 0; $m <= 36; $m++): ?>
                    <td>Asthma classification <br> /TTT</td>
                  <?php endfor; ?>
                </tr>
                <?php
                  $i = 0;
                  // Query to get distinct patient data with ncds info
                  $stmt_res = mysqli_query($link, "SELECT DISTINCT p.patient_id, p.beneficiary, n.date, n.vitael_id, n.mois, n.value 
                      FROM ncds n
                      LEFT JOIN patients p ON n.client_id = p.patient_id
                      WHERE n.vitael_id = 19 AND n.value = 1 AND n.mois BETWEEN 0 AND 36
                      ORDER BY n.mois
                  ");

                  // Loop through results and display beneficiary details
                  while ($row = mysqli_fetch_assoc($stmt_res)) :
                    $patientId   = $row['patient_id'];
                    $beneficiary = htmlspecialchars($row['beneficiary']); // fixed typo
                    $date        = htmlspecialchars($row['date']);
                    $vitaelId    = (int)$row['vitael_id'];
                    $mois        = (int)$row['mois'];
                    $value       = (int)$row['value'];
                    $i++;
                    $client_id   = $patientId; // Assuming patient_id is the client_id
                    if ($client_id) {
                      $stmt = mysqli_prepare($link, "SELECT m19.mois,m19.value,CAST(m26.ttt AS UNSIGNED),p.ncds
                      FROM ncds m19
                      LEFT JOIN ncds m26 ON m19.client_id = m26.client_id AND m26.vitael_id = 26
                      LEFT JOIN products p ON CAST(m26.ttt AS UNSIGNED) = p.prod_id
                      WHERE m19.client_id = ? AND m19.vitael_id = 19 AND m19.value = 1 AND m19.mois BETWEEN 0 AND 36 ORDER BY m19.mois ");
                      mysqli_stmt_bind_param($stmt, 's', $client_id);
                      mysqli_stmt_execute($stmt);
                      mysqli_stmt_bind_result($stmt, $mois, $value, $prodId, $ncds);

                      while (mysqli_stmt_fetch($stmt)) {
                        $m = (int)$mois;
                        if (!isset($finalMonthlyTTT[$m]['value_1'])) {
                          $finalMonthlyTTT[$m]['value_1'] = [
                            'group_66_198' => [],
                            'add_plus_3' => false
                          ];
                        }
                        if (in_array($prodId, [66, 198])) {
                          $finalMonthlyTTT[$m]['value_1']['group_66_198'][$prodId][] = $ncds;
                        } else {
                          $finalMonthlyTTT[$m]['value_1']['add_plus_3'] = true;
                        }
                      }
                      mysqli_stmt_close($stmt);
                    }
                  ?>
                  <tr style="font-size: medium;">
                    <!-- <tr> -->
                    <td rowspan="3" align="center"><?= $i; ?></td>
                    <td rowspan="3" align="center"><?= $patientId; ?></td>
                    <td rowspan="3" align="center" style="word-wrap:normal;"><?= $beneficiary ?></td>
                    <td rowspan="3" align="center"><?= $date ?></td>
                    <?php
                    for ($m = 0; $m <= 36; $m++) {
                      $value = $monthlyVitalsByMois[$m] ?? '';
                      echo "<td>" . (!empty($value) ? htmlspecialchars($value) : '&nbsp;') . "</td>";
                    }
                    ?>
                  </tr>
                  <tr>
                    <?php
                    for ($m = 0; $m <= 36; $m++) {
                      $data = $monthlyPressure[$m] ?? [];

                      if (
                        isset($data['diagnosis_value'], $data['systolic'], $data['diastolic']) &&
                        $data['diagnosis_value'] === 1 &&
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
                        $cellText = '';

                        // group_66_198 entries (prod_id => array of ncds)
                        if (!empty($finalMonthlyTTT[$m]['value_1']['group_66_198'])) {
                          foreach ($finalMonthlyTTT[$m]['value_1']['group_66_198'] as $prodId => $ncdsArr) {
                            $uniqueNcds = array_unique($ncdsArr);
                            $cellText .= implode(', ', $uniqueNcds) . ' ';
                          }
                        }

                        // Add +3 if flagged
                        if (!empty($finalMonthlyTTT[$m]['value_1']['add_plus_3'])) {
                          $cellText .= '+3';
                        }

                        echo htmlspecialchars(trim($cellText)) ?: '<span style="color:#ccc;">-</span>';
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
  </div>
</body>

</html>