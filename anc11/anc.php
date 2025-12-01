<?php
// URL example:
// http://localhost/hie/medisoft/cpn/cpn.php?service=2&client_id=3308&date=2025-10-27
require_once __DIR__.'/common/db.php';
require_once __DIR__.'/common/guard.php'; // gives $clientId and $patient
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>ANC / CPN</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="/assets/bootstrap.min.css" rel="stylesheet">
  <link href="assets/anc.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-3">
  <div class="d-flex align-items-center justify-content-between mb-3">
    <div>
      <h4 class="mb-0">Antenatal Care (ANC / CPN)</h4>
      <small class="text-muted">Patient: <strong>
        <?= htmlspecialchars(($patient['family_name']??'').' '.($patient['given_name']??'')) ?>
      </strong> — ID: <?= (int)$clientId ?></small>
    </div>
    <a class="btn btn-outline-secondary btn-sm" href="/hie/medisoft/cpn/cpn.php?service=2&client_id=<?= (int)$clientId ?>">
      Back to CPN
    </a>
  </div>

  <ul class="nav nav-tabs" id="ancTabs" role="tablist">
    <li class="nav-item" role="presentation"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-patient" type="button">1. Patient Details</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-consultation" type="button">2. Consultation</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-investigation" type="button">3. Investigations</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-diagnosis" type="button">4. Final Diagnosis</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-treatment" type="button">5. Treatment</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-consumables" type="button">6. Consumables</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-followup" type="button">7. Follow-up</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-vaccination" type="button">8. Vaccination</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-discharge" type="button">9. Discharge</button></li>
  </ul>

  <div class="tab-content bg-white p-3 border border-top-0 rounded-bottom" id="ancTabsContent">
    <div class="tab-pane fade show active" id="tab-patient"><?php include __DIR__.'/sections/patient_details.php'; ?></div>
    <div class="tab-pane fade" id="tab-consultation"><?php include __DIR__.'/sections/consultation_header.php'; include __DIR__.'/sections/general_info.php'; /* add previous_pregnancy.php, obstetrical_history.php, current_pregnancy.php */ ?></div>
    <div class="tab-pane fade" id="tab-investigation"><?php include __DIR__.'/sections/investigations.php'; include __DIR__.'/sections/rapid_tests.php'; /* partner too (same UI, who=Partner) */ ?></div>
    <div class="tab-pane fade" id="tab-diagnosis"><?php include __DIR__.'/sections/final_diagnosis.php'; ?></div>
    <div class="tab-pane fade" id="tab-treatment"><?php include __DIR__.'/sections/meds.php'; ?></div>
    <div class="tab-pane fade" id="tab-consumables"><?php include __DIR__.'/sections/consumables.php'; ?></div>
    <div class="tab-pane fade" id="tab-followup"><?php include __DIR__.'/sections/followup.php'; include __DIR__.'/sections/ultrasound.php'; include __DIR__.'/sections/vitals.php'; include __DIR__.'/sections/lab_panel.php'; include __DIR__.'/sections/prevention_education.php'; ?></div>
    <div class="tab-pane fade" id="tab-vaccination"><?php include __DIR__.'/sections/vaccinations.php'; ?></div>
    <div class="tab-pane fade" id="tab-discharge"><?php include __DIR__.'/sections/discharge.php'; ?></div>
  </div>
</div>

<script src="/assets/bootstrap.bundle.min.js"></script>
<script>
  window.ANC = {
    clientId: <?= (int)$clientId ?>,
    base: '/hie/medisoft/anc/api'
  };
</script>
<script src="assets/anc.js"></script>
</body>
</html>
