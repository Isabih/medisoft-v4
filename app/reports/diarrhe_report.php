<?php
require_once "../../link2.php";
$db = (new Database())->connect();

$sql = "
    SELECT 
        l.client_id,
        l.exam_id,
        l.pos_neg_result,
        l.exam,
        d.diag_id
    FROM lab_results l
    LEFT JOIN diag_client d 
        ON d.client_id = l.client_id AND d.date = l.date AND d.deleted = 0
    ORDER BY l.date DESC, l.client_id
";

$stmt = $db->prepare($sql);
$stmt->execute();
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>

<head>
  <title>Lab Report</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

  <div class="container mt-5">
    <h3 class="mb-4">Lab Results Report</h3>

    <div class="mb-3">
      <a href="lab_report_pdf.php" class="btn btn-danger btn-sm">Download PDF</a>
      <a href="lab_report_excel.php" class="btn btn-success btn-sm">Download Excel</a>
    </div>

    <div class="card shadow">
      <div class="card-body">
        <table class="table table-bordered table-striped">
          <thead class="table-dark">
            <tr>
              <th>Client ID</th>
              <th>Exam ID</th>
              <th>Result</th>
              <th>Exam</th>
              <th>Diagnostic</th>
            </tr>
          </thead>

          <tbody>
            <?php foreach ($data as $row): ?>
              <tr>
                <td><?= htmlspecialchars($row['client_id']) ?></td>
                <td><?= htmlspecialchars($row['exam_id']) ?></td>
                <td><?= htmlspecialchars($row['pos_neg_result']) ?></td>
                <td><?= htmlspecialchars($row['exam']) ?></td>
                <td><?= htmlspecialchars($row['diag_id']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>

        </table>
      </div>
    </div>
  </div>

</body>

</html>