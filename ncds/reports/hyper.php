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
      createHeaderDash('home', 'Hypertension', 'Follow up');
      include '../../link.php';

      ?>
            <!-- header section end -->


            <!-- form content -->
            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-body" style="overflow-x:scroll ;height: 640px;">
                            <h5 class="card-title">Hypertension Report</h5>
                            <p class="card-text">
                                This report provides a detailed overview of hypertension management and treatment
                                for the selected client over a period of 36 months.
                            </p>

                            <?php
              include '../../link.php';

              // ===== PERIOD (FROM / TO) =====
              $today = date('Y-m-d');

              $p1 = isset($_GET['from']) && $_GET['from'] !== ''
                ? $_GET['from']
                : $today;

              $p2 = isset($_GET['to']) && $_GET['to'] !== ''
                ? $_GET['to']
                : $today;
              ?>

                            <!-- PERIOD FILTER -->
                            <form method="get" class="row g-3 mb-3">
                                <div class="col-md-3">
                                    <label class="form-label">From</label>
                                    <input type="date" name="from" class="form-control"
                                        value="<?= htmlspecialchars($p1) ?>">
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label">To</label>
                                    <input type="date" name="to" class="form-control"
                                        value="<?= htmlspecialchars($p2) ?>">
                                </div>

                                <div class="col-md-3 align-self-end">
                                    <button class="btn btn-primary">Filter</button>
                                    <a href="<?= strtok($_SERVER["REQUEST_URI"], '?') ?>"
                                        class="btn btn-secondary">Reset</a>
                                </div>
                            </form>
                            <!-- PERIOD FILTER END -->

                            <?php
              function renderHTATTTCell($data, $m)
              {
                if (!empty($data[$m]['value_4'])) {
                  $unique = array_unique($data[$m]['value_4']);
                  return htmlspecialchars(implode(', ', $unique));
                }
                return '<span style="color:#ccc;">-</span>';
              }

              function renderHTABP($data)
              {
                if (
                  isset($data['diagnosis_value'], $data['systolic'], $data['diastolic']) &&
                  $data['diagnosis_value'] === 4 &&
                  is_numeric($data['systolic']) && is_numeric($data['diastolic'])
                ) {
                  return htmlspecialchars($data['systolic'] . '/' . $data['diastolic']);
                }
                return '<span style="color:#ccc;">-</span>';
              }

              function getLabValue(array $labs, array $keys): string
              {
                foreach ($keys as $key) {
                  if (isset($labs[$key])) {
                    return htmlspecialchars($labs[$key]);
                  }
                }
                return '-';
              }
              ?>

                            <table style="width:99%" border="1" class="table table-bordered table-sm bg-white">
                                <tr>
                                    <th colspan="37" style="text-align:center;">HYPERTENSION</th>
                                </tr>

                                <!-- Header -->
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
                      $colspan = 4;
                      $bg = '#f0f0f0';
                    } elseif ($m % 6 === 0) {
                      $colspan = 2;
                      $bg = '#f0f0f0';
                    }

                    echo "<td colspan=\"$colspan\" style=\"$style background-color: $bg;\">$label</td>";
                    ?>
                                    <?php endfor; ?>
                                </tr>

                                <!-- Sub header -->
                                <tr style="font-size: small;">
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <?php for ($m = 0; $m <= 36; $m++): ?>
                                    <?php
                    if ($m === 0) {
                      echo "<td>TA / TTT</td>";
                    } elseif ($m % 12 === 0) {
                      echo "<td>TA / TTT</td><td>Creatinine</td><td>Proteinurie</td><td>Fond d'Oeil</td>";
                    } elseif ($m % 6 === 0) {
                      echo "<td>TA / TTT</td><td>Proteinurie</td>";
                    } else {
                      echo "<td>TA / TTT</td>";
                    }
                    ?>
                                    <?php endfor; ?>
                                </tr>

                                <?php
                $i = 0;

                // ===== PATIENTS FILTERED BY PERIOD =====
                $sql_patients = "
      SELECT DISTINCT p.patient_id, p.beneficiary
      FROM ncds n
      LEFT JOIN patients p ON n.client_id = p.patient_id
      WHERE n.vitael_id = 19 AND n.value = 4
    ";

                if ($p1 && $p2) {
                  $sql_patients .= " AND n.date BETWEEN '$p1' AND '$p2' ";
                }

                $stmt_patients = mysqli_query($link, $sql_patients);

                while ($patientRow = mysqli_fetch_assoc($stmt_patients)) :
                  $i++;
                  $patientId = $patientRow['patient_id'];
                  $beneficiary = htmlspecialchars($patientRow['beneficiary']);

                  // ===== DIAGNOSIS DATE =====
                  $sql_date = "
        SELECT MAX(date) AS date
        FROM ncds
        WHERE client_id = '$patientId'
          AND vitael_id = 19
          AND value = 4
      ";

                  if ($p1 && $p2) {
                    $sql_date .= " AND date BETWEEN '$p1' AND '$p2' ";
                  }

                  $res_date = mysqli_query($link, $sql_date);
                  $dateRow = mysqli_fetch_assoc($res_date);
                  $date = htmlspecialchars($dateRow['date'] ?? '-');

                  $monthlyPressure = array_fill(0, 37, []);
                  $finalMonthlyTTT = [];

                  // ===== BP =====
                  $sql_pressure = "
        SELECT m19.mois, m19.value AS diagnosis_value,
               m11.value AS systolic, m12.value AS diastolic
        FROM ncds m19
        LEFT JOIN ncds m11 ON m19.client_id = m11.client_id
          AND m11.vitael_id = 11 AND m11.mois = m19.mois
        LEFT JOIN ncds m12 ON m19.client_id = m12.client_id
          AND m12.vitael_id = 12 AND m12.mois = m19.mois
        WHERE m19.vitael_id = 19
          AND m19.value = 4
          AND m19.client_id = '$patientId'
      ";

                  if ($p1 && $p2) {
                    $sql_pressure .= " AND m19.date BETWEEN '$p1' AND '$p2' ";
                  }

                  $res_pressure = mysqli_query($link, $sql_pressure);

                  while ($row = mysqli_fetch_assoc($res_pressure)) {
                    $m = (int)$row['mois'];
                    $monthlyPressure[$m] = $row;
                  }

                  // ===== TTT =====
                  $sql_ttt = "
        SELECT m19.mois, p.ncds
        FROM ncds m19
        LEFT JOIN ncds m26 ON m19.client_id = m26.client_id
          AND m26.vitael_id = 26 AND m26.mois = m19.mois
        LEFT JOIN products p ON CAST(m26.ttt AS UNSIGNED) = p.prod_id
        WHERE m19.client_id = '$patientId'
          AND m19.vitael_id = 19
          AND m19.value = 4
          AND m19.mois BETWEEN 0 AND 36
      ";

                  if ($p1 && $p2) {
                    $sql_ttt .= " AND m19.date BETWEEN '$p1' AND '$p2' ";
                  }

                  $res_ttt = mysqli_query($link, $sql_ttt);

                  while ($row = mysqli_fetch_assoc($res_ttt)) {
                    $m = (int)$row['mois'];
                    if ($row['ncds']) {
                      $finalMonthlyTTT[$m]['value_4'][] = $row['ncds'];
                    }
                  }
                ?>

                                <tr>
                                    <td rowspan="2"><?= $i ?></td>
                                    <td rowspan="2"><?= $patientId ?></td>
                                    <td rowspan="2"><?= $beneficiary ?></td>
                                    <td rowspan="2"><?= $date ?></td>

                                    <?php for ($m = 0; $m <= 36; $m++): ?>
                                    <?php
                      $bp = renderHTABP($monthlyPressure[$m] ?? []);
                      if ($m === 0) echo "<td>$bp</td>";
                      elseif ($m % 12 === 0) echo "<td>$bp</td><td>-</td><td>-</td><td>-</td>";
                      elseif ($m % 6 === 0) echo "<td>$bp</td><td>-</td>";
                      else echo "<td>$bp</td>";
                      ?>
                                    <?php endfor; ?>
                                </tr>

                                <tr>
                                    <?php for ($m = 0; $m <= 36; $m++): ?>
                                    <?php
                      if ($m === 0) echo "<td>" . renderHTATTTCell($finalMonthlyTTT, $m) . "</td>";
                      elseif ($m % 12 === 0) echo "<td></td><td>" . renderHTATTTCell($finalMonthlyTTT, $m) . "</td><td></td><td></td>";
                      elseif ($m % 6 === 0) echo "<td></td><td>" . renderHTATTTCell($finalMonthlyTTT, $m) . "</td>";
                      else echo "<td>" . renderHTATTTCell($finalMonthlyTTT, $m) . "</td>";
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