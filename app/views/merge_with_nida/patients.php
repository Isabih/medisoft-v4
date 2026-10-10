<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(1 | 0);
session_start();

require_once __DIR__ .'/../../../link2.php';

$database = new Database();
$db = $database->connect();

/* ===========================================
   HANDLE UPDATE FROM NIDA (POST)
=========================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['patient_id'])) {

  $patient_id = $_POST['patient_id'];

  // Get patient NIDA
  $stmt = $db->prepare("SELECT nida FROM patients WHERE patient_id = ?");
  $stmt->execute([$patient_id]);
  $patient = $stmt->fetch(PDO::FETCH_ASSOC);

  if (!$patient || empty($patient['nida'])) {
    $_SESSION['error'] = "NIDA number not found.";
    header("Location: missing_names.php");
    exit;
  }

  $nida = $patient['nida'];

  /* ======================================================
      🔵 SIMULATED NIDA RESPONSE (Replace with real API)
    ====================================================== */

  $family_name = "NIDA_FAMILY_" . substr($nida, -3);
  $given_name  = "NIDA_GIVEN_" . substr($nida, -3);

  /* ======================================================
       UPDATE PATIENT
    ====================================================== */

  $update = $db->prepare("  UPDATE patients 
        SET family_name = ?, given_name = ?
        WHERE patient_id = ?
    ");
  $update->execute([$family_name, $given_name, $patient_id]);

  $_SESSION['success'] = "Patient updated successfully from NIDA.";
  header("Location: missing_names.php");
  exit;
}

/* ===========================================
   FETCH PATIENTS MISSING NAMES
=========================================== */

$sql = "SELECT 
            p.patient_id,
            p.beneficiary,
            p.family_name,
            p.given_name,
            p.nida,
            p.famille,
            p.age,
            p.insurance_code,
            i.insurance AS insurance_name
        FROM patients p
        LEFT JOIN insurance_patients ip ON ip.id = p.insurance_id
        LEFT JOIN insurances i ON i.id = ip.id
        WHERE 
            (p.family_name IS NULL OR p.family_name = '')
            OR
            (p.given_name IS NULL OR p.given_name = '')
        ORDER BY p.patient_id DESC";

$stmt = $db->prepare($sql);
$stmt->execute();
$patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>

<head>
  <title>Patients Missing Names</title>
	<link rel="stylesheet" href="../../../bootstrap/css/bootstrap.min.css">
</head>

<body>

  <div class="container mt-4">

    <h4 class="mb-3 text-danger">
      Patients Missing Names (<?= count($patients) ?>)
    </h4>

    <?php if (isset($_SESSION['success'])): ?>
      <div class="alert alert-success">
        <?= $_SESSION['success'];
        unset($_SESSION['success']); ?>
      </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
      <div class="alert alert-danger">
        <?= $_SESSION['error'];
        unset($_SESSION['error']); ?>
      </div>
    <?php endif; ?>

    <table class="table table-bordered table-striped table-sm">
      <thead class="table-dark">
        <tr>
          <th>#</th>
          <th>Patient ID</th>
          <th>Beneficiary</th>
          <th>Family Name</th>
          <th>Given Name</th>
          <th>NIDA</th>
          <th>Famille</th>
          <th>Insurance Code</th>
          <th>Insurance</th>
          <th>Age</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($patients)): ?>
          <?php foreach ($patients as $index => $patient): ?>
            <tr>
              <td><?= $index + 1 ?></td>
              <td><?= $patient['patient_id'] ?></td>
              <td><?= $patient['beneficiary'] ?></td>
              <td class="text-danger"><?= $patient['family_name'] ?: 'Missing' ?></td>
              <td class="text-danger"><?= $patient['given_name'] ?: 'Missing' ?></td>
              <td><?= $patient['nida'] ?></td>
              <td><?= $patient['famille'] ?></td>
              <td><?= $patient['insurance_code'] ?></td>
              <td><?= $patient['insurance_name'] ?></td>
              <td><?= $patient['age'] ?></td>
              <td>
                <?php if (!empty($patient['nida'])): ?>
                  <button
                    class="btn btn-sm btn-primary updateNidaBtn"
                    data-id="<?= $patient['patient_id'] ?>"
                    data-nida="<?= $patient['nida'] ?>"
                    data-bs-toggle="modal"
                    data-bs-target="#nidaModal">
                    Update from NIDA
                  </button>
                <?php else: ?>
                  <span class="badge bg-secondary">No NIDA</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="11" class="text-center text-success">
              All patients have valid names 🎉
            </td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>

  </div>

  <!-- NIDA Modal -->
  <div class="modal fade" id="nidaModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">

        <form method="POST">

          <div class="modal-header">
            <h5 class="modal-title">Update Patient From NIDA</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>

          <div class="modal-body">
            <input type="hidden" name="patient_id" id="patient_id">

            <div class="mb-3">
              <label>NIDA Number</label>
              <input type="text" id="nida_number" class="form-control" readonly>
            </div>

            <div class="alert alert-warning">
              This will overwrite family and given names from NIDA.
            </div>
          </div>

          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
              Cancel
            </button>
            <button type="submit" class="btn btn-success">
              Confirm Update
            </button>
          </div>

        </form>

      </div>
    </div>
  </div>

  <script src="../../public/bootstrap/js/bootstrap.bundle.min.js"></script>

  <script>
    document.querySelectorAll('.updateNidaBtn').forEach(button => {
      button.addEventListener('click', function() {
        document.getElementById('patient_id').value = this.dataset.id;
        document.getElementById('nida_number').value = this.dataset.nida;
      });
    });
  </script>

</body>

</html>