<?php
session_start();
// if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] == 1) {
//   die("<h3 style='color:red; text-align:center;'>Access Denied 000</h3>");
// }

$tables = [
  'clientts',
  'diag_client',
  'diag_client_s',
  'encounter_patients',
  'encounter_main',
  'evaluations',
  'evaluations_old',
  'evaluations_red',
  'evaluations_yellow',
  'hospitals',
  'lab_results',
  'ncds',
  'orders',
  'patients',
  'posologies',
  'receipts',
  'recyclebin',
  'upid_patients',
  'appointement',
  'users'
];
?>

<!DOCTYPE html>
<html>

<head>
  <title>Admin SQL Panel</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
  <div class="container mt-5">
    <div class="card border-primary shadow">
      <div class="card-header bg-primary text-white">
        <h3>
          Admin Table Reset Panel
          <?php if($_GET['success']):;?>
          <span class="bg-light text-success rounded p-1">Successfully reset <strong><?= $_GET['table'] ?></strong>.</span>
          <?php endif; ?>
        </h3>
      </div>
      <div class="card-body">
        <div class="row">
          <?php foreach ($tables as $table): ?>
            <div class="col-md-3 mb-3">
              <form method="post" action="execute.php">
                <input type="hidden" name="table" value="<?= htmlspecialchars($table) ?>">
                <button type="submit" class="btn btn-danger w-100" onclick="return confirm('Delete all from <?= $table ?>?')">
                  Reset <?= $table ?>
                </button>
              </form>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</body>

</html>