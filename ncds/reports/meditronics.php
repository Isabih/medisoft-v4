<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>NCDs Table</title>
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <script src="https://code.jquery.com/jquery-3.5.1.js"></script>
  <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css">
</head>

<body>
  <div class="container mt-4">
    <h4 class="mb-4">NCDs - Blood Pressure Records</h4>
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
                ORDER BY systolic.date DESC
            ";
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