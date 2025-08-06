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
        <div class="col-md-12">
          <h4 class="mb-4">&nbsp;</h4>
          <table id="ncdsTable" class="table table-bordered table-striped">
            <thead class="thead-dark">
              <tr>
                <th>Client ID</th>
                <th>Systolic BP</th>
                <th>Diastolic BP</th>
                <th>Date</th>
              </tr>
            </thead>
            <tfoot>
              <tr>
                <th>Client ID</th>
                <th>Systolic BP</th>
                <th>Diastolic BP</th>
                <th>Date</th>
              </tr>
            </tfoot>
            <tbody>
              <?php
              require_once __DIR__ . '/../../link2.php'; // your DB connection file
              $pdo = (new Database())->connect();

              $query = "SELECT systolic.client_id,
                             systolic.value AS systolic_bp,
                             diastolic.value AS diastolic_bp,
                             systolic.date
                      FROM ncds AS systolic
                      JOIN ncds AS diastolic ON systolic.client_id = diastolic.client_id AND systolic.date = diastolic.date
                      WHERE systolic.vitael_id = 11 AND diastolic.vitael_id = 12
                      ORDER BY systolic.date DESC";
              $stmt = $pdo->prepare($query);
              $stmt->execute();
              while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                echo "<tr>
                  <td>{$row['client_id']}</td>
                  <td>{$row['systolic_bp']}</td>
                  <td>{$row['diastolic_bp']}</td>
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