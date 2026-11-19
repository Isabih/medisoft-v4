<?php
require_once __DIR__ . '/../link2.php';
$db = new Database();
$conn = $db->connect();

$query = "SELECT * FROM patients WHERE TIMESTAMPDIFF(YEAR, age, CURDATE()) >= 18 AND nida LIKE 'TP%' ORDER BY age ASC LIMIT 10";
$patients = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>TP-NIDA Patients (Age ≥ 18)</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
  <div class="container">
    <h3>🧾 Patients With NIDA Starting With "TP" (Age ≥ 18)</h3>
    <div class="mb-3">
      <input type="text" class="form-control" id="searchWithTP" placeholder="Search TP-NIDA patients...">
    </div>
    <table class="table table-bordered table-striped">
      <thead>
        <tr><th>ID</th><th>Name</th><th>DOB</th><th>NIDA</th><th>Actions</th></tr>
      </thead>
      <tbody id="tableWithTP">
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
  <script src="patients_with_tp.js"></script>
</body>
</html>
