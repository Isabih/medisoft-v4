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
      createHeaderDash('home', 'Diabete', 'Follow up');
      ?>
      <!-- header section end -->
      <!-- form content -->
      <div class="row">
        <div class="col-md-12">
          <div class="card">
            <div class="card-body" style="overflow-x:scroll; height: 640px;">
              <h5 class="card-title">Diabetes Report</h5>
              <p class="card-text">This report provides a detailed overview of diabetes management and treatment
                for the selected client over a period of 36 months.</p>
              <?php
              // diabetes-table.php
              include '../../link.php';

              function renderTTTCell($data, $m)
              {
                if (!empty($data[$m]['value_2'])) {
                  $unique = array_unique($data[$m]['value_2']);
                  return htmlspecialchars(implode(', ', $unique));
                }
                return '<span style="color:#ccc;">-</span>';
              }

              function renderBP($link, $data, $patientId)
              {
                // Fetch pressure values (only when vitael_id=19 = diagnosis == 1)
                $res_pressure = mysqli_query($link, "SELECT m19.mois, m19.value as diagnosis_value, m11.value as systolic, m12.value as diastolic
                FROM ncds m19
                LEFT JOIN ncds m11 ON m19.client_id = m11.client_id AND m11.vitael_id = 11 AND m19.date = m11.date
                LEFT JOIN ncds m12 ON m19.client_id = m12.client_id AND m12.vitael_id = 12 AND m19.date = m12.date
                WHERE m19.vitael_id = 19 AND m19.value = 2 AND m19.client_id = '$patientId'

                    ");
                while ($row = mysqli_fetch_assoc($res_pressure)) {
                  $m = (int)$row['mois'];
                  $monthlyPressure[$m] = [
                    'diagnosis_value' => (int)$row['diagnosis_value'],
                    'systolic' => (int)$row['systolic'],
                    'diastolic' => (int)$row['diastolic']
                  ];
                }
                if (
                  isset($data['diagnosis_value'], $data['systolic'], $data['diastolic']) &&
                  $data['diagnosis_value'] === 2 &&
                  is_numeric($data['systolic']) && is_numeric($data['diastolic'])
                ) {
                  return htmlspecialchars($data['systolic'] . '/' . $data['diastolic']);
                }
                return '<span style="color:#ccc;">-</span>';
              }


              // ✅ Helper function to safely get lab values by exam name or ID
              function getLabValue(array $labs, array $keys): string
              {
                foreach ($keys as $key) {
                  if (isset($labs[$key])) {
                    error_log("🧪 Found lab result for key '$key': " . print_r($labs[$key], true));
                    return htmlspecialchars($labs[$key]);
                  } else {
                    error_log("❌ Missing lab result for key '$key'");
                  }
                }
                error_log("⚠️ No matching lab keys found. Returning '-'");
                return '-';
              }
              ?>
              <table style="width:99%" border="1" class="table table-bordered table-sm bg-white">
                <tr>
                  <th colspan="37" style="text-align:center;">DIABETES</th>
                </tr>

                <!-- Header row -->
                <tr style="font-size: small;">
                  <td>No</td>
                  <td>Code</td>
                  <td>Name</td>
                  <td>Date</td>
                  <?php for ($m = 0; $m <= 36; $m++): ?>
                    <?php
                    $colspan = 1;
                    $label = "Month $m";
                    $style = 'text-align: center; font-weight: bold;';
                    $bg = '';

                    if ($m === 0) {
                      $bg = '#e0e0e0';
                    } elseif ($m % 12 === 0) {
                      $colspan = 5;
                      $bg = '#f0f0f0';
                    } elseif ($m % 6 === 0) {
                      $colspan = 3;
                      $bg = '#f0f0f0';
                    } elseif ($m % 3 === 0) {
                      $colspan = 2;
                      $bg = '#f0f0f0';
                    }

                    echo "<td colspan=\"$colspan\" style=\"$style background-color: $bg;\">$label</td>";
                    ?>
                  <?php endfor; ?>
                </tr>

                <!-- Sub-header (BG / TTT, HbA1C, etc.) -->
                <tr style="font-size: small;">
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <?php for ($m = 0; $m <= 36; $m++): ?>
                    <?php
                    if ($m === 0) {
                      echo "<td>BG <br>/ TTT</td>";
                    } elseif ($m % 12 === 0) {
                      echo "<td>BG <br>/ TTT</td><td>HbA1C</td><td>Creatinine</td><td>Proteinurie</td><td>Fond d'Oeil</td>";
                    } elseif ($m % 6 === 0) {
                      echo "<td>HbA1C</td><td>BG <br>/ TTT</td><td>Proteinurie</td>";
                    } elseif ($m % 3 === 0) {
                      echo "<td>HbA1C</td><td>BG <br>/ TTT</td>";
                    } else {
                      echo "<td>BG <br>/ TTT</td>";
                    }
                    ?>
                  <?php endfor; ?>
                </tr>
                <?php
                $i = 0;
                $stmt_patients = mysqli_query($link, "SELECT DISTINCT p.patient_id, p.beneficiary
                  FROM ncds n
                  LEFT JOIN patients p ON n.client_id = p.patient_id
                  WHERE n.vitael_id = 19 AND n.value = 2
                  ");

                while ($patientRow = mysqli_fetch_assoc($stmt_patients)) :
                  $i++;
                  $patientId = $patientRow['patient_id'];
                  $beneficiary = htmlspecialchars($patientRow['beneficiary']);

                  // Get latest diagnosis date
                  $res_date = mysqli_query($link, "SELECT MAX(date) AS date 
                    FROM ncds 
                    WHERE client_id = '$patientId' AND vitael_id = 19 AND value = 2
                    ");
                  $dateRow = mysqli_fetch_assoc($res_date);
                  $date = htmlspecialchars($dateRow['date'] ?? '-');

                  // Initialize data arrays
                  $monthlyVitalsByMois = array_fill(0, 37, '');
                  $monthlyPressure = array_fill(0, 37, []);
                  $finalMonthlyTTT = [];

                  // Fetch pressure values (only when vitael_id=19 = diagnosis == 1)
                  $res_pressure = mysqli_query($link, "SELECT m19.mois, m19.value as diagnosis_value, m11.value as systolic, m12.value as diastolic
                  FROM ncds m19
                  LEFT JOIN ncds m11 ON m19.client_id = m11.client_id AND m11.vitael_id = 11 AND m19.date = m11.date
                  LEFT JOIN ncds m12 ON m19.client_id = m12.client_id AND m12.vitael_id = 12 AND m19.date = m12.date
                  WHERE m19.vitael_id = 19 AND m19.value = 2 AND m19.client_id = '$patientId'

                    ");
                  while ($row = mysqli_fetch_assoc($res_pressure)) {
                    $m = (int)$row['mois'];
                    $monthlyPressure[$m] = [
                      'diagnosis_value' => (int)$row['diagnosis_value'],
                      'systolic' => (int)$row['systolic'],
                      'diastolic' => (int)$row['diastolic']
                    ];
                  }

                  if (!empty($patientId)) {
                      $stmt = mysqli_prepare($link, "SELECT m19.mois, m19.value, CAST(m26.ttt AS UNSIGNED), p.ncds
                        FROM ncds m19
                        LEFT JOIN ncds m26 ON m19.client_id = m26.client_id AND m26.vitael_id = 26
                        LEFT JOIN products p ON CAST(m26.ttt AS UNSIGNED) = p.prod_id
                        WHERE m19.client_id = ?
                          AND m19.vitael_id = 19
                          AND m19.value = 2
                          AND m19.mois BETWEEN 0 AND 36
                        ORDER BY m19.mois
                    ");
                    mysqli_stmt_bind_param($stmt, 's', $patientId);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_bind_result($stmt, $mois, $value, $prodId, $ncds);

                    while (mysqli_stmt_fetch($stmt)) {
                      $m = (int)$mois;
                      if ($ncds) {
                        $finalMonthlyTTT[$m]['value_2'][] = $ncds;
                      }
                    }
                    mysqli_stmt_close($stmt);
                  }
                ?>
                  <tr>
                    <td rowspan="2" align="center"><?= $i; ?></td>
                    <td rowspan="2" align="center"><?= $patientId; ?></td>
                    <td rowspan="2" align="center" style="word-wrap:normal;"><?= $beneficiary ?></td>
                    <td rowspan="2" align="center"><?= $date ?></td>
                    <?php for ($m = 0; $m <= 36; $m++): ?>
                      <?php
                      $pressure = $monthlyPressure[$m] ?? [];

                      // ✅ Get lab results specifically for 'diabetes' diagnosis
                      $allLabs = $monthlyLabResults[$m] ?? [];
                      $labs = isset($allLabs['diabetes']) && is_array($allLabs['diabetes'])
                        ? $allLabs['diabetes']
                        : $allLabs;

                      $hba1c       = getLabValue($labs, ['hemoglobin', 151]);
                      $creatinine  = getLabValue($labs, ['creatinine', 141]);
                      $proteinurie = getLabValue($labs, ['proteinuries', 167]);
                      $fondOeil    = getLabValue($labs, ["fond d oeil", 168]);

                      $bp = renderBP($link, $pressure, $patientId);

                      if ($m === 0) {
                        echo "<td>$bp</td>";
                      } elseif ($m % 12 === 0) {
                        echo "<td>$bp</td><td>$hba1c</td><td>$creatinine</td><td>$proteinurie</td><td>$fondOeil</td>";
                      } elseif ($m % 6 === 0) {
                        echo "<td>$hba1c</td><td>$bp</td><td>$proteinurie</td>";
                      } elseif ($m % 3 === 0) {
                        echo "<td>$hba1c</td><td>$bp</td>";
                      } else {
                        echo "<td>$bp</td>";
                      }
                      ?>
                    <?php endfor; ?>
                  </tr>
                  <!-- Final row: TTT -->
                  <tr style="font-size: medium;">
                    <?php for ($m = 0; $m <= 36; $m++): ?>
                      <?php
                      if ($m === 0) {
                        echo "<td>" . renderTTTCell($finalMonthlyTTT, $m) . "</td>";
                      } elseif ($m % 12 === 0) {
                        echo "<td></td><td>" . renderTTTCell($finalMonthlyTTT, $m) . "</td><td></td><td></td><td></td>";
                      } elseif ($m % 6 === 0) {
                        echo "<td></td><td>" . renderTTTCell($finalMonthlyTTT, $m) . "</td><td></td>";
                      } elseif ($m % 3 === 0) {
                        echo "<td></td><td>" . renderTTTCell($finalMonthlyTTT, $m) . "</td>";
                      } else {
                        echo "<td>" . renderTTTCell($finalMonthlyTTT, $m) . "</td>";
                      }
                      ?>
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