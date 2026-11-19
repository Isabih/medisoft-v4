<?php
require_once __DIR__ . '/../link2.php';
$db = new Database();
$conn = $db->connect();

$query = "SELECT p.*
    FROM patients p
    LEFT JOIN upid_patients u ON p.patient_id = u.patient_id
    WHERE u.patient_id IS NULL LIMIT 10";
$patients = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Patients Without UPID</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
  <div class="container">
    <h3>🧾 Patients Without UPID</h3>
    <div class="mb-3">
      <input type="text" class="form-control" id="searchNoUpid" placeholder="Search patients without UPID...">
    </div>
    <table class="table table-bordered table-striped">
      <thead>
        <tr><th>ID</th><th>Name</th><th>DOB</th><th>NIDA</th><th>Actions</th></tr>
      </thead>
      <tbody id="tableNoUpid">
        <?php foreach ($patients as $p): ?>
          <tr>
            <td><?= $p['patient_id'] ?></td>
            <td><?= htmlspecialchars($p['beneficiary']) ?></td>
            <td><?= $p['age'] ?? '' ?></td>
            <td><?= $p['nida'] ?></td>
            <td>
              <button class="btn btn-sm btn-primary" onclick='editPatient(<?= json_encode($p) ?>)'>Edit</button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php include 'patient_modal.php'; ?>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="patients_without_upid.js"></script>
</body>
</html>
