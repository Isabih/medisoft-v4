<?php
// cpns-form.php
// session_start();
include '../link.php'; // Your mysqli connection

// Assume client_id is passed via GET
$client_id = isset($_GET['client_id']) ? (int)$_GET['client_id'] : 0;
if (!$client_id) {
    echo "<p class='text-danger'>Client ID is missing.</p>";
    exit;
}

// Handle form submission
$errors = [];
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Gather & sanitize inputs
    $marital_status       = $_POST['marital_status'] ?? null;
    $parity               = $_POST['parity'] ?? null;
    $n_children_alive     = $_POST['n_children_alive'] ?? null;
    $n_stillbirth         = $_POST['n_stillbirth'] ?? null;
    $n_abortion           = $_POST['n_abortion'] ?? null;
    $n_caesarian          = $_POST['n_caesarian'] ?? null;
    $last_born_birthdate  = $_POST['last_born_birthdate'] ?? null;
    $last_born_a_d        = $_POST['last_born_a_d'] ?? null;
    $lmp                  = $_POST['lmp'] ?? null;
    $edd                  = $_POST['edd'] ?? null;
    $age_gest             = $_POST['age_gest'] ?? null;
    $accompany            = $_POST['accompany'] ?? 0;
    $accompany_by         = trim($_POST['accompany_by'] ?? '');
    $muac                 = trim($_POST['muac'] ?? '');
    $ultrasound           = trim($_POST['ultrasound'] ?? '');
    $pofa                 = trim($_POST['pofa'] ?? '');
    $alv                  = $_POST['alv'] ?? null;
    $ppfp_counselling     = isset($_POST['ppfp_counselling']) ? 1 : 0;
    $ppfp_counselling_method = $_POST['ppfp_counselling_method'] ?? null;
    $date_vac             = $_POST['date_vac'] ?? null;
    $itbn                 = isset($_POST['itbn']) ? 1 : 0;
    $itbn_date            = $_POST['itbn_date'] ?? null;
    $arv                  = isset($_POST['arv']) ? 1 : 0;
    $pmtct                = isset($_POST['pmtct']) ? 1 : 0;
    $observation          = trim($_POST['observation'] ?? '');

    // Basic validation
    if (!is_numeric($marital_status)) {
        $errors[] = "Marital status is required.";
    }
    if (!is_numeric($parity)) {
        $errors[] = "Parity is required.";
    }
    if (!is_numeric($n_children_alive)) {
        $errors[] = "Number of children alive is required.";
    }
    if (!is_numeric($n_stillbirth)) {
        $errors[] = "Number of stillbirths is required.";
    }
    if (!is_numeric($n_abortion)) {
        $errors[] = "Number of abortions is required.";
    }
    if (!is_numeric($n_caesarian)) {
        $errors[] = "Number of caesarians is required.";
    }
    if ($last_born_birthdate && !preg_match('/\d{4}-\d{2}-\d{2}/', $last_born_birthdate)) {
        $errors[] = "Last born birthdate format is invalid.";
    }
    if (!in_array($last_born_a_d, ['0', '1'], true)) {
        $errors[] = "Last born alive/dead must be yes or no.";
    }
    if (!$lmp || !preg_match('/\d{4}-\d{2}-\d{2}/', $lmp)) {
        $errors[] = "Last menstrual period (LMP) is required.";
    }
    if (!$edd || !preg_match('/\d{4}-\d{2}-\d{2}/', $edd)) {
        $errors[] = "Estimated due date (EDD) is required.";
    }
    if (!is_numeric($age_gest)) {
        $errors[] = "Gestational age is required.";
    }
    if (!in_array($accompany, ['0', '1'], true)) {
        $errors[] = "Accompany must be yes or no.";
    }
    if ($accompany && empty($accompany_by)) {
        $errors[] = "Please specify who is accompanying.";
    }
    if (empty($muac)) {
        $errors[] = "MUAC is required.";
    }
    if (empty($ultrasound)) {
        $errors[] = "Ultrasound finding is required.";
    }
    if (empty($pofa)) {
        $errors[] = "POFA is required.";
    }
    if (!is_numeric($alv)) {
        $errors[] = "ALV is required.";
    }
    if ($ppfp_counselling && !$ppfp_counselling_method) {
        $errors[] = "Please select a postpartum family planning method.";
    }
    if ($itbn && !$itbn_date) {
        $errors[] = "Please provide ITBN date.";
    }
    // itbn_date format check
    if ($itbn_date && !preg_match('/\d{4}-\d{2}-\d{2}/', $itbn_date)) {
        $errors[] = "ITBN date format is invalid.";
    }
    // date_vac format check
    if ($date_vac && !preg_match('/\d{4}-\d{2}-\d{2}/', $date_vac)) {
        $errors[] = "Vaccination date format is invalid.";
    }

    // If no errors, insert into cpns
    if (empty($errors)) {
        $stmt = mysqli_prepare($link, "
            INSERT INTO cpns (
                client_id, marital_status, parity, n_children_alive,
                n_stillbirth, n_abortion, n_caesarian, last_born_birthdate,
                last_born_a_d, lmp, edd, age_gest, accompany, accompany_by,
                muac, ultrasound, pofa, alv, ppfp_counselling,
                ppfp_counselling_method, date_vac, itbn, itbn_date,
                arv, pmtct, observation, created_at
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW()
            )
        ");
        mysqli_stmt_bind_param(
            $stmt,
            'iiiiiiisississssisssisss',
            $client_id,
            $marital_status,
            $parity,
            $n_children_alive,
            $n_stillbirth,
            $n_abortion,
            $n_caesarian,
            $last_born_birthdate,
            $last_born_a_d,
            $lmp,
            $edd,
            $age_gest,
            $accompany,
            $accompany_by,
            $muac,
            $ultrasound,
            $pofa,
            $alv,
            $ppfp_counselling,
            $ppfp_counselling_method,
            $date_vac,
            $itbn,
            $itbn_date,
            $arv,
            $pmtct,
            $observation
        );
        if (mysqli_stmt_execute($stmt)) {
            $success = true;
        } else {
            $errors[] = "Database error: " . mysqli_stmt_error($stmt);
        }
        mysqli_stmt_close($stmt);
    }
}
?>
  <script>
    // Calculate EDD (LMP + 280 days) and Gestational Age (in weeks)
    function calculateEDDandGest() {
      const lmpInput = document.getElementById('lmp');
      const eddInput = document.getElementById('edd');
      const ageGestInput = document.getElementById('age_gest');
      const lmpDate = new Date(lmpInput.value);
      if (isNaN(lmpDate)) return;
      // EDD = LMP + 280 days
      const eddDate = new Date(lmpDate);
      eddDate.setDate(eddDate.getDate() + 280);
      eddInput.value = eddDate.toISOString().slice(0, 10);
      // Gestational age = weeks since LMP
      const today = new Date();
      const diffMs = today - lmpDate;
      const diffWks = Math.floor(diffMs / (1000 * 60 * 60 * 24 * 7));
      ageGestInput.value = diffWks > 0 ? diffWks : 0;
    }
  </script>
  <style>
    body {
      background-color: #f8f9fa;
      font-family: 'Arial', sans-serif;
    }
    .form-section {
      background: #fff;
      padding: 20px;
      border-radius: 8px;
      box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.1);
      margin-top: 20px;
    }
    .required:after {
      content: "*";
      color: #dc3545;
      margin-left: 2px;
    }
  </style>
<div class="container">
  <h2 class="mt-4">CPNS Data Entry</h2>

  <?php if ($success): ?>
    <div class="alert alert-success">
      Data has been successfully saved.
    </div>
  <?php endif; ?>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
      <ul class="mb-0">
        <?php foreach ($errors as $err): ?>
          <li><?= htmlspecialchars($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <div class="form-section">
    <form method="POST" action="">
      <!-- Hidden: client_id -->
      <input type="hidden" name="client_id" value="<?= $client_id ?>">

      <div class="row mb-3">
        <div class="col-md-4">
          <label class="form-label required" for="marital_status">Marital Status</label>
          <select id="marital_status" name="marital_status" class="form-select" required>
            <option value="">Select...</option>
            <option value="0">Single</option>
            <option value="1">Married</option>
            <option value="2">Widowed</option>
            <option value="3">Divorced</option>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label required" for="parity">Parity</label>
          <input type="number" id="parity" name="parity" class="form-control" min="0" max="20" required>
        </div>
        <div class="col-md-4">
          <label class="form-label required" for="n_children_alive"># Children Alive</label>
          <input type="number" id="n_children_alive" name="n_children_alive" class="form-control" min="0" max="20" required>
        </div>
      </div>

      <div class="row mb-3">
        <div class="col-md-4">
          <label class="form-label required" for="n_stillbirth"># Stillbirths</label>
          <input type="number" id="n_stillbirth" name="n_stillbirth" class="form-control" min="0" max="10" required>
        </div>
        <div class="col-md-4">
          <label class="form-label required" for="n_abortion"># Abortions</label>
          <input type="number" id="n_abortion" name="n_abortion" class="form-control" min="0" max="10" required>
        </div>
        <div class="col-md-4">
          <label class="form-label required" for="n_caesarian"># Caesarians</label>
          <input type="number" id="n_caesarian" name="n_caesarian" class="form-control" min="0" max="10" required>
        </div>
      </div>

      <div class="row mb-3">
        <div class="col-md-4">
          <label class="form-label" for="last_born_birthdate">Last Born Birthdate</label>
          <input type="date" id="last_born_birthdate" name="last_born_birthdate" class="form-control">
        </div>
        <div class="col-md-4">
          <label class="form-label required">Last Born Alive/Dead</label>
          <div>
            <div class="form-check form-check-inline">
              <input class="form-check-input" type="radio" name="last_born_a_d" id="last_born_alive" value="1" required>
              <label class="form-check-label" for="last_born_alive">Alive</label>
            </div>
            <div class="form-check form-check-inline">
              <input class="form-check-input" type="radio" name="last_born_a_d" id="last_born_dead" value="0">
              <label class="form-check-label" for="last_born_dead">Dead</label>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <label class="form-label required" for="lmp">Last Menstrual Period (LMP)</label>
          <input type="date" id="lmp" name="lmp" class="form-control" onchange="calculateEDDandGest()" required>
        </div>
      </div>

      <div class="row mb-3">
        <div class="col-md-4">
          <label class="form-label required" for="edd">Estimated Due Date (EDD)</label>
          <input type="date" id="edd" name="edd" class="form-control" readonly required>
        </div>
        <div class="col-md-4">
          <label class="form-label required" for="age_gest">Gestational Age (weeks)</label>
          <input type="number" id="age_gest" name="age_gest" class="form-control" readonly required>
        </div>
        <div class="col-md-4">
          <label class="form-label required">Accompanying Person</label>
          <div>
            <div class="form-check form-check-inline">
              <input class="form-check-input" type="radio" name="accompany" id="accompany_yes" value="1" onclick="document.getElementById('accompany_by').removeAttribute('disabled')" required>
              <label class="form-check-label" for="accompany_yes">Yes</label>
            </div>
            <div class="form-check form-check-inline">
              <input class="form-check-input" type="radio" name="accompany" id="accompany_no" value="0" onclick="document.getElementById('accompany_by').setAttribute('disabled','')">
              <label class="form-check-label" for="accompany_no">No</label>
            </div>
          </div>
        </div>
      </div>

      <div class="row mb-3">
        <div class="col-md-6">
          <label class="form-label" for="accompany_by">If Yes, Specify</label>
          <input type="text" id="accompany_by" name="accompany_by" class="form-control" disabled>
        </div>
        <div class="col-md-3">
          <label class="form-label required" for="muac">MUAC</label>
          <input type="text" id="muac" name="muac" class="form-control" placeholder="e.g., 23 cm" required>
        </div>
        <div class="col-md-3">
          <label class="form-label required" for="ultrasound">Ultrasound</label>
          <input type="text" id="ultrasound" name="ultrasound" class="form-control" placeholder="e.g., Normal" required>
        </div>
      </div>

      <div class="row mb-3">
        <div class="col-md-6">
          <label class="form-label required" for="pofa">POFA</label>
          <input type="text" id="pofa" name="pofa" class="form-control" placeholder="e.g., Given" required>
        </div>
        <div class="col-md-3">
          <label class="form-label required" for="alv">ALV</label>
          <input type="number" id="alv" name="alv" class="form-control" min="1" max="10" required>
        </div>
        <div class="col-md-3">
          <label class="form-label">PPFP Counselling</label>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="ppfp_counselling" name="ppfp_counselling" onclick="document.getElementById('ppfp_counselling_method').removeAttribute('disabled')">
            <label class="form-check-label" for="ppfp_counselling">Yes</label>
          </div>
          <select id="ppfp_counselling_method" name="ppfp_counselling_method" class="form-select mt-1" disabled>
            <option value="">Select method...</option>
            <option value="Condoms">Condoms</option>
            <option value="Pill">Pill</option>
            <option value="IUD">IUD</option>
          </select>
        </div>
      </div>

      <div class="row mb-3">
        <div class="col-md-4">
          <label class="form-label" for="date_vac">Vaccination Date</label>
          <input type="date" id="date_vac" name="date_vac" class="form-control">
        </div>
        <div class="col-md-4">
          <label class="form-label">ITBN Given</label>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="itbn" name="itbn" onclick="document.getElementById('itbn_date').removeAttribute('disabled')">
            <label class="form-check-label" for="itbn">Yes</label>
          </div>
          <input type="date" id="itbn_date" name="itbn_date" class="form-control mt-1" disabled>
        </div>
        <div class="col-md-4">
          <label class="form-label">ARV</label>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="arv" name="arv">
            <label class="form-check-label" for="arv">Yes</label>
          </div>
          <label class="form-label mt-2">PMTCT</label>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="pmtct" name="pmtct">
            <label class="form-check-label" for="pmtct">Yes</label>
          </div>
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label" for="observation">Observation</label>
        <textarea id="observation" name="observation" class="form-control" rows="3" placeholder="Any notes…"></textarea>
      </div>

      <button type="submit" class="btn btn-primary">Save CPNS Data</button>
    </form>
  </div>
</div>