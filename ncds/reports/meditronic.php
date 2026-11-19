<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
  <meta charset="utf-8">
  <title>Dashboard - Home</title>
  <link rel="stylesheet" href="../../bootstrap/css/bootstrap.min.css">
  <script src="https://code.jquery.com/jquery-3.5.1.js"></script>
  <script src="../../bootstrap/js/bootstrap.min.js"></script>
  <link href="../../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link href="../../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
  <link href="../../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
  <link rel="shortcut icon" href="../../img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="../../css/sidenav-home.css">
  <link rel="stylesheet" href="../../css/sidemenu.css">
  <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css">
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
      require "../../php/reports-ncds-header.php";
      createHeaderDash('home', 'Dashboard', 'NCDs - Records');
      ?>
      <!-- header section end -->

      <!-- form content -->
      <div class="row">
        <div class="col-md-12" style="overflow-x:scroll ;">
          <h4 class="mb-4">&nbsp;</h4>
          <table id="ncdsTable" class="table table-bordered table-striped">
            <thead class="thead-dark">
              <tr>
                <th>Patients National ID</th>
                <th>AGE</th>
                <th>Gender</th>
                <th>Weight</th>
                <th>Height</th>
                <th>Diagnosis</th>
                <th>CREATOR</th>
                <th>BG Test Test Results</th>
                <th>SYSTOLIC_BLOOD_PRESSURE</th>
                <th>DIASTOLIC_BLOOD_PRESSURE</th>
                <th>Medication Prescribed</th>
                <th>Date</th>
              </tr>
            </thead>
            <tfoot>
              <tr>
                <th>Patients National ID</th>
                <th>AGE</th>
                <th>Gender</th>
                <th>Weight</th>
                <th>Height</th>
                <th>Diagnosis</th>
                <th>CREATOR</th>
                <th>BG Test Test Results</th>
                <th>SYSTOLIC_BLOOD_PRESSURE</th>
                <th>DIASTOLIC_BLOOD_PRESSURE</th>
                <th>Medication Prescribed</th>
                <th>Date</th>
              </tr>
            </tfoot>
            <tbody>
              <?php
              require_once __DIR__ . '/../../link2.php'; // your DB connection file
              $pdo = (new Database())->connect();

              $query = "SELECT *
                FROM (SELECT p.nida, p.age, p.sex, s.value AS systolic_bp, d.value AS diastolic_bp, s.date, w.value AS weight, h.value AS height, bg.value AS bg_type, u.fullname, pr.description AS prescription, ROW_NUMBER() OVER (PARTITION BY p.nida, YEAR(s.date), MONTH(s.date) ORDER BY s.date DESC ) AS rn
                  FROM patients p
                  JOIN ncds nc ON p.client_id = nc.client_id AND nc.vitael_id = 19 AND nc.value = 2
                  JOIN ncds AS s ON p.client_id = s.client_id AND s.vitael_id = 11
                  JOIN ncds AS d ON p.client_id = d.client_id AND d.vitael_id = 12
                  JOIN ncds AS bg ON p.client_id = bg.client_id AND bg.vitael_id = 13
                  JOIN ncds AS w ON p.client_id = w.client_id AND w.vitael_id = 3
                  JOIN ncds AS h ON p.client_id = h.client_id AND h.vitael_id = 2
                  JOIN orders o ON p.client_id = o.client_id AND o.type = 'med'
                  JOIN products pr ON o.item = pr.prod_id
                  JOIN users u ON o.user = u.id
                ) AS ranked
                WHERE rn = 1
                ORDER BY date DESC
              ";
              $stmt = $pdo->prepare($query);
              $stmt->execute();
              while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $sex = $row['sex'];
                //if sex is 1 then Male, if 2 then Female
                if ($sex == 1) {
                  $gender = 'M';
                } else {
                  $gender = 'F';
                }
                echo "<tr>
                  <td>{$row['nida']}</td>
                  <td>{$row['age']}</td>
                  <td>{$gender}</td>
                  <td>{$row['weight']}</td>
                  <td>{$row['height']}</td>
                  <td>Diabete</td>
                  <td>{$row['fullname']}</td>
                  <td>{$row['bg_type']}</td>
                  <td>{$row['systolic_bp']}</td>
                  <td>{$row['diastolic_bp']}</td>
                  <td>{$row['prescription']}</td>
                  <td>{$row['date']}</td>
                </tr>";
              }
              ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </div>
  <script>
    $(document).ready(function() {
      $('#ncdsTable').DataTable({
        initComplete: function() {
          this.api().columns().every(function() {
            var column = this;
            var input = $('<input class="form-control form-control-sm" placeholder="Search">')
              .appendTo($(column.footer()).empty())
              .on('keyup change', function() {
                column.search($(this).val(), false, false, true).draw();
              });
          });
        }
      });
    });
  </script>
</body>

</html>