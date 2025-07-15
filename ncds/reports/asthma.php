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
      include __DIR__ . '/../../link_base_url.php';

      require __DIR__ . "/../../php/reports-ncds-header.php";
      createHeaderDash('home', 'Asthma', 'Follow up');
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
              include '../../link.php';
              ?>

              <table style="width:99%" border="1" class="table table-bordered table-sm bg-white">
                <tr>
                  <th colspan="40" style="text-align:center;">ASTHMA</th>
                </tr>
                <tr style="font-size: small;">
                  <td>No</td>
                  <td>Code</td>
                  <td>Name</td>
                  <td>Date</td>
                  <?php for ($m = 0; $m <= 36; $m++): ?>
                    <td style="text-align: center; font-weight: bold;">Month <?= $m ?></td>
                  <?php endfor; ?>
                </tr>
                <tr style="font-size: small;">
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <?php for ($m = 0; $m <= 36; $m++): ?>
                    <td>Classification / TTT</td>
                  <?php endfor; ?>
                </tr>

                <?php
                $i = 0;
                $stmt_patients = mysqli_query($link, "SELECT DISTINCT p.patient_id, p.beneficiary
                FROM ncds n
                LEFT JOIN patients p ON n.client_id = p.patient_id
                WHERE n.vitael_id = 19 AND n.value = 1
                ");

                while ($patientRow = mysqli_fetch_assoc($stmt_patients)) :
                  $i++;
                  $patientId = $patientRow['patient_id'];
                  $beneficiary = htmlspecialchars($patientRow['beneficiary']);

                  // Get latest diagnosis date
                  $res_date = mysqli_query($link, "SELECT MAX(date) AS date 
                  FROM ncds 
                  WHERE client_id = '$patientId' AND vitael_id = 19 AND value = 1
                  ");
                  $dateRow = mysqli_fetch_assoc($res_date);
                  $date = htmlspecialchars($dateRow['date'] ?? '-');

                  // Initialize data arrays
                  $monthlyVitalsByMois = array_fill(0, 37, '');
                  $monthlyPressure = array_fill(0, 37, []);
                  $finalMonthlyTTT = [];

                  // Fetch classification
                  $res_class = mysqli_query($link, "SELECT mois, value 
                    FROM ncds 
                    WHERE client_id = '$patientId' AND vitael_id = 17 
                  ");
                  while ($row = mysqli_fetch_assoc($res_class)) {
                    $m = (int)$row['mois'];
                    $val = (int)$row['value'];
                    $monthlyVitalsByMois[$m] = match ($val) {
                      1 => 'Mild',
                      2 => 'Moderate',
                      3 => 'Severe',
                      default => '',
                    };
                  }

                  // Fetch pressure values (only when vitael_id=19 = diagnosis == 1)
                  $res_pressure = mysqli_query($link, "SELECT m19.mois, m19.value as diagnosis_value, m11.value as systolic, m12.value as diastolic
                    FROM ncds m19
                    LEFT JOIN ncds m11 ON m19.client_id = m11.client_id AND m11.vitael_id = 11 AND m19.mois = m11.mois
                    LEFT JOIN ncds m12 ON m19.client_id = m12.client_id AND m12.vitael_id = 12 AND m19.mois = m12.mois
                    WHERE m19.vitael_id = 19 AND m19.value = 1 AND m19.client_id = '$patientId'
                  ");
                  while ($row = mysqli_fetch_assoc($res_pressure)) {
                    $m = (int)$row['mois'];
                    $monthlyPressure[$m] = [
                      'diagnosis_value' => (int)$row['diagnosis_value'],
                      'systolic' => (int)$row['systolic'],
                      'diastolic' => (int)$row['diastolic']
                    ];
                  }

                  // Fetch TTT data
                  $stmt = mysqli_prepare(
                    $link,
                    "SELECT m19.mois,m19.value,CAST(m26.ttt AS UNSIGNED),p.ncds
                    FROM ncds m19
                    LEFT JOIN ncds m26 ON m19.client_id = m26.client_id AND m26.vitael_id = 26
                    LEFT JOIN products p ON CAST(m26.ttt AS UNSIGNED) = p.prod_id
                    WHERE m19.client_id = ? AND m19.vitael_id = 19 AND m19.value = 1 AND m19.mois BETWEEN 0 AND 36 ORDER BY m19.mois"
                  );
                  mysqli_stmt_bind_param($stmt, 's', $patientId);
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
                ?>

                  <!-- Row 1: Patient Info + Classification -->
                  <tr style="font-size: medium;">
                    <td rowspan="3" align="center"><?= $i ?></td>
                    <td rowspan="3" align="center"><?= $patientId ?></td>
                    <td rowspan="3"><?= $beneficiary ?></td>
                    <td rowspan="3"><?= $date ?></td>
                    <?php for ($m = 0; $m <= 36; $m++): ?>
                      <td><?= !empty($monthlyVitalsByMois[$m]) ? htmlspecialchars($monthlyVitalsByMois[$m]) : '&nbsp;' ?></td>
                    <?php endfor; ?>
                  </tr>

                  <!-- Row 2: Pressure -->
                  <tr>
                    <?php for ($m = 0; $m <= 36; $m++):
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
                    endfor; ?>
                  </tr>

                  <!-- Row 3: TTT -->
                  <tr style="font-size: medium;">
                    <?php for ($m = 0; $m <= 36; $m++): ?>
                      <td>
                        <?php
                        $cellText = '';

                        if (!empty($finalMonthlyTTT[$m]['value_1']['group_66_198'])) {
                          foreach ($finalMonthlyTTT[$m]['value_1']['group_66_198'] as $ncdsArr) {
                            $uniqueNcds = array_unique($ncdsArr);
                            $cellText .= implode(', ', $uniqueNcds) . ' ';
                          }
                        }

                        if (!empty($finalMonthlyTTT[$m]['value_1']['add_plus_3'])) {
                          $cellText .= '+3';
                        }

                        echo !empty(trim($cellText)) ? htmlspecialchars(trim($cellText)) : '<span style="color:#ccc;">-</span>';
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