<?php
/* Admin only (6 Nov 2026): this page had no sign-in check of its own (only resets/execute.php did) and is now linked
   from Settings. Same gate as every settings/ page; it must run before anything is printed. */
require_once __DIR__ . '/admin_guard.php';
medisoft_require_admin();
// if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] == 1) {
//   die("<h3 style='color:red; text-align:center;'>Access Denied 000</h3>");
// }

// numbering tables for reset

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
  'users',
  'anc_consultation',
  'anc_current_pregnancy',
  'anc_followup',
  'anc_general_info',
  'anc_lab_panel',
  'anc_prevention_education',
  'anc_previous_pregnancy',
  'anc_ultrasound',
  'anc_vitals',
  'anc_obstetrical_history',
  'anc_vaccinations',
  'anc_patient_details',
  'encounter_main',
  'encounter_patients',
  'vital_sign'
];

$rhie_status_tables = [
  'clientts',
  'encounter_main',
  'orders',
  'encounter_patients',
  'vital_sign',
];
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
  <meta charset="utf-8">
  <title>Dashboard - Home</title>
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <script src="../bootstrap/js/jquery.min.js"></script>
  <script src="../bootstrap/js/bootstrap.min.js"></script>
  <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link href="../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
  <link href="../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
  <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="../css/sidenav-home.css">
  <link rel="stylesheet" href="../css/sidemenu.css">

  <style>
    body {
      margin: 0;
      padding: 0;
      background-image: url('../img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Arial', sans-serif;
    }
  </style>
<?php require_once __DIR__ . '/../lang/i18n_tag.php'; ?>
</head>

<body>
  <?php include "sections/sidenav.html"; ?>
  <div class="container-fluid">
    <div class="bg-light rounded p-4 ml-4">
      <!-- header section -->
      <?php
      require "sections/reports-header.php";
      createHeaderDash('home', 'Dashboard', 'Underconstraction');
      ?>
      <!-- header section end -->

      <!-- form content -->
      <div class="row shadow rounded px-4">

        <div class="card border-primary shadow rounded">
          <div class="card-header bg-primary text-white">
            <h3>
              Admin Table Reset Panel
              <?php if ($_GET['success']):; ?>
                <span class="bg-light text-success rounded p-1">Successfully reset <strong><?= $_GET['table'] ?></strong>.</span>
              <?php endif; ?>
            </h3>
          </div>
          <div class="card-body">
            <div class="row">
              <?php foreach ($tables as $table): ?>
                <div class="col-md-3 mb-3">
                  <form method="post" action="resets/execute.php">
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
        <div class="card border-primary shadow rounded my-4">
          <div class="card-header bg-primary text-white">
            <h3>
              Here is only to reset HIE Status
              <?php if ($_GET['update']):; ?>
                <span class="bg-light text-success rounded p-1">Successfully reset <strong><?= $_GET['rhie_status'] ?></strong>.</span>
              <?php endif; ?>
            </h3>
          </div>
          <div class="card-body">
            <div class="row">
              <?php foreach ($rhie_status_tables as $table): ?>
                <div class="col-md-3 mb-3">
                  <form method="post" action="resets/rhie_status.php">
                    <input type="hidden" name="rhie_status" value="<?= htmlspecialchars($table) ?>">
                    <button type="submit" class="btn btn-warning w-100" onclick="return confirm('Update rhie_status to 2 for all records in <?= $table ?>?')">
                      Update <?= $table ?>
                    </button>
                  </form>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</body>

</html>