<?php
// cpns_form.php
session_start();
include '../link.php'; // Your mysqli connection

// Retrieve client_id from GET or session (ensure it’s present)
$client_id = isset($_GET['client_id']) ? (int)$_GET['client_id'] : 0;
if (!$client_id) {
    echo "<div class='alert alert-danger'>Client ID is missing. Cannot submit CPN data.</div>";
    return;
}

// Handle form submission
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize & validate inputs
    $marital_status         = isset($_POST['marital_status']) ? (int)$_POST['marital_status'] : null;
    $parity                 = isset($_POST['parity']) ? (int)$_POST['parity'] : null;
    $n_children_alive       = isset($_POST['n_children_alive']) ? (int)$_POST['n_children_alive'] : null;
    $n_stillbirth           = isset($_POST['n_stillbirth']) ? (int)$_POST['n_stillbirth'] : null;
    $n_abortion             = isset($_POST['n_abortion']) ? (int)$_POST['n_abortion'] : null;
    $n_caesarian            = isset($_POST['n_caesarian']) ? (int)$_POST['n_caesarian'] : null;
    $last_born_birthdate    = !empty($_POST['last_born_birthdate']) ? $_POST['last_born_birthdate'] : null;
    $last_born_a_d          = isset($_POST['last_born_a_d']) ? 1 : 0;
    $lmp                    = !empty($_POST['lmp']) ? $_POST['lmp'] : null;
    $edd                    = !empty($_POST['edd']) ? $_POST['edd'] : null;
    $age_gest               = isset($_POST['age_gest']) ? (int)$_POST['age_gest'] : null;
    $accompany              = isset($_POST['accompany']) ? 1 : 0;
    $accompany_by           = !empty($_POST['accompany_by']) ? trim($_POST['accompany_by']) : null;
    $muac                   = !empty($_POST['muac']) ? trim($_POST['muac']) : null;
    $ultrasound             = !empty($_POST['ultrasound']) ? trim($_POST['ultrasound']) : '';
    $pofa                   = !empty($_POST['pofa']) ? trim($_POST['pofa']) : '';
    $alv                    = isset($_POST['alv']) ? (int)$_POST['alv'] : null;
    $ppfp_counselling       = isset($_POST['ppfp_counselling']) ? 1 : 0;
    $ppfp_counselling_method= !empty($_POST['ppfp_counselling_method']) ? trim($_POST['ppfp_counselling_method']) : null;
    $date_vac               = !empty($_POST['date_vac']) ? $_POST['date_vac'] : null;
    $itbn                   = isset($_POST['itbn']) ? 1 : 0;
    $itbn_date              = !empty($_POST['itbn_date']) ? $_POST['itbn_date'] : null;
    $arv                    = isset($_POST['arv']) ? 1 : 0;
    $pmtct                  = isset($_POST['pmtct']) ? 1 : 0;
    $observation            = !empty($_POST['observation']) ? trim($_POST['observation']) : '';

    // Basic validation (you can expand as needed)
    if (is_null($marital_status)) {
        $errors[] = "Marital status is required.";
    }
    if (empty($lmp)) {
        $errors[] = "Last Menstrual Period (LMP) is required.";
    }
    if (empty($edd)) {
        $errors[] = "Estimated Date of Delivery (EDD) could not be calculated.";
    }
    // ... add any further validation as necessary

    if (empty($errors)) {
        // Insert into cpns table
        $stmt = mysqli_prepare($link, "
            INSERT INTO cpns (
                client_id, marital_status, parity, n_children_alive, n_stillbirth, 
                n_abortion, n_caesarian, last_born_birthdate, last_born_a_d, lmp, 
                edd, age_gest, accompany, accompany_by, muac, 
                ultrasound, pofa, alv, ppfp_counselling, ppfp_counselling_method, 
                date_vac, itbn, itbn_date, arv, pmtct, 
                observation, created_at
            ) VALUES (
                ?, ?, ?, ?, ?, 
                ?, ?, ?, ?, ?, 
                ?, ?, ?, ?, ?, 
                ?, ?, ?, ?, ?, 
                ?, ?, ?, ?, ?, 
                ?, CURDATE()
            )
        ");
        mysqli_stmt_bind_param(
            $stmt, 
            'iiiiiiisissiiissiiississs', 
            $client_id, $marital_status, $parity, $n_children_alive, $n_stillbirth,
            $n_abortion, $n_caesarian, $last_born_birthdate, $last_born_a_d, $lmp,
            $edd, $age_gest, $accompany, $accompany_by, $muac,
            $ultrasound, $pofa, $alv, $ppfp_counselling, $ppfp_counselling_method,
            $date_vac, $itbn, $itbn_date, $arv, $pmtct,
            $observation
        );
        if (mysqli_stmt_execute($stmt)) {
            $success = "CPN data saved successfully.";
        } else {
            $errors[] = "Database error: " . mysqli_error($link);
        }
        mysqli_stmt_close($stmt);
    }
}
?>

<div class="container mt-4 mb-5">
  <div class="row justify-content-center">
    <div class="col-lg-8">
      <!-- Display success or error messages -->
      <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?= $success ?></div>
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

      <div class="card shadow-sm">
        <div class="card-header bg-primary text-white">
          <h5 class="mb-0">CPN Registration Form</h5>
        </div>
        <div class="card-body">
          <form method="POST" novalidate>
            
            <!-- Hidden client_id -->
            <input type="hidden" name="client_id" value="<?= htmlspecialchars($client_id) ?>">

            <div class="row g-3">
              <!-- Marital Status -->
              <div class="col-md-6">
                <label for="marital_status" class="form-label">Marital Status</label>
                <select id="marital_status" name="marital_status" class="form-select" required>
                  <option value="" disabled selected>Select...</option>
                  <option value="0">Single</option>
                  <option value="1">Married</option>
                  <option value="2">Divorced</option>
                  <option value="3">Widowed</option>
                </select>
              </div>
              <!-- Parity -->
              <div class="col-md-6">
                <label for="parity" class="form-label">Parity (Number of births)</label>
                <input type="number" id="parity" name="parity" class="form-control" min="0" max="20" placeholder="e.g. 2" required>
              </div>
              
              <!-- Number of Living Children -->
              <div class="col-md-4">
                <label for="n_children_alive" class="form-label">Children Alive</label>
                <input type="number" id="n_children_alive" name="n_children_alive" class="form-control" min="0" max="20" required>
              </div>
              <!-- Number of Stillbirths -->
              <div class="col-md-4">
                <label for="n_stillbirth" class="form-label">Stillbirths</label>
                <input type="number" id="n_stillbirth" name="n_stillbirth" class="form-control" min="0" max="10" required>
              </div>
              <!-- Number of Abortions -->
              <div class="col-md-4">
                <label for="n_abortion" class="form-label">Abortions</label>
                <input type="number" id="n_abortion" name="n_abortion" class="form-control" min="0" max="10" required>
              </div>
              
              <!-- Number of Caesarians -->
              <div class="col-md-6">
                <label for="n_caesarian" class="form-label">Caesarian Births</label>
                <input type="number" id="n_caesarian" name="n_caesarian" class="form-control" min="0" max="10" required>
              </div>
              <!-- Last Born Birthdate -->
              <div class="col-md-6">
                <label for="last_born_birthdate" class="form-label">Last Born Birthdate</label>
                <input type="date" id="last_born_birthdate" name="last_born_birthdate" class="form-control">
              </div>
              
              <!-- Alive or Deceased -->
              <div class="col-12">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" id="last_born_a_d" name="last_born_a_d">
                  <label class="form-check-label" for="last_born_a_d">
                    Last Born Alive
                  </label>
                </div>
              </div>
              
              <!-- Last Menstrual Period & EDD -->
              <div class="col-md-6">
                <label for="lmp" class="form-label">Last Menstrual Period (LMP)</label>
                <input type="date" id="lmp" name="lmp" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label for="edd" class="form-label">Estimated Date of Delivery (EDD)</label>
                <input type="date" id="edd" name="edd" class="form-control" readonly>
              </div>
              
              <!-- Gestational Age -->
              <div class="col-md-6">
                <label for="age_gest" class="form-label">Gestational Age (weeks)</label>
                <input type="number" id="age_gest" name="age_gest" class="form-control" min="1" max="42" placeholder="e.g. 12" required>
              </div>
              
              <!-- Accompany -->
              <div class="col-md-6">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" id="accompany" name="accompany">
                  <label class="form-check-label" for="accompany">
                    Accompanying Person Present
                  </label>
                </div>
              </div>
              <div class="col-md-6">
                <label for="accompany_by" class="form-label">Accompany By</label>
                <input type="text" id="accompany_by" name="accompany_by" class="form-control" placeholder="e.g. Partner, Friend">
              </div>
              
              <!-- MUAC -->
              <div class="col-md-6">
                <label for="muac" class="form-label">MUAC (cm)</label>
                <input type="text" id="muac" name="muac" class="form-control" placeholder="e.g. 25.5 cm">
              </div>
              
              <!-- Ultrasound & POFA -->
              <div class="col-md-6">
                <label for="ultrasound" class="form-label">Ultrasound Result</label>
                <textarea id="ultrasound" name="ultrasound" class="form-control" rows="2" placeholder="e.g. Normal"></textarea>
              </div>
              <div class="col-md-6">
                <label for="pofa" class="form-label">POFA</label>
                <textarea id="pofa" name="pofa" class="form-control" rows="2" placeholder="e.g. Given"></textarea>
              </div>
              
              <!-- ALV -->
              <div class="col-md-6">
                <label for="alv" class="form-label">ALV Score</label>
                <input type="number" id="alv" name="alv" class="form-control" min="1" max="5" placeholder="1–5">
              </div>
              
              <!-- PPFP Counselling & Method -->
              <div class="col-md-6">
                <div class="form-check mb-1">
                  <input class="form-check-input" type="checkbox" id="ppfp_counselling" name="ppfp_counselling">
                  <label class="form-check-label" for="ppfp_counselling">PPFP Counselling Provided</label>
                </div>
                <label for="ppfp_counselling_method" class="form-label">Method</label>
                <select id="ppfp_counselling_method" name="ppfp_counselling_method" class="form-select">
                  <option value="" disabled selected>Select method</option>
                  <option value="Condoms">Condoms</option>
                  <option value="Pill">Pill</option>
                  <option value="IUD">IUD</option>
                  <option value="Implant">Implant</option>
                  <option value="Sterilization">Sterilization</option>
                </select>
              </div>
              
              <!-- Vaccination Date -->
              <div class="col-md-6">
                <label for="date_vac" class="form-label">Vaccination Date</label>
                <input type="date" id="date_vac" name="date_vac" class="form-control">
              </div>
              
              <!-- ITBN & ITBN Date -->
              <div class="col-md-6">
                <div class="form-check mb-1">
                  <input class="form-check-input" type="checkbox" id="itbn" name="itbn">
                  <label class="form-check-label" for="itbn">ITBN Given</label>
                </div>
                <label for="itbn_date" class="form-label">ITBN Date</label>
                <input type="date" id="itbn_date" name="itbn_date" class="form-control">
              </div>
              
              <!-- ARV & PMTCT -->
              <div class="col-md-6">
                <div class="form-check mb-1">
                  <input class="form-check-input" type="checkbox" id="arv" name="arv">
                  <label class="form-check-label" for="arv">ARV Given</label>
                </div>
                <div class="form-check mb-1">
                  <input class="form-check-input" type="checkbox" id="pmtct" name="pmtct">
                  <label class="form-check-label" for="pmtct">PMTCT Provided</label>
                </div>
              </div>
              
              <!-- Observation -->
              <div class="col-12">
                <label for="observation" class="form-label">Observations</label>
                <textarea id="observation" name="observation" class="form-control" rows="3" placeholder="Any additional notes..."></textarea>
              </div>
              
              <!-- Submit Button -->
              <div class="col-12 text-end">
                <button type="submit" class="btn btn-success">Save CPN Data</button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- JavaScript to calculate EDD from LMP -->
<script>
  document.getElementById('lmp').addEventListener('change', function() {
    const lmpDate = new Date(this.value);
    if (!isNaN(lmpDate)) {
      // EDD = LMP + 280 days
      const eddDate = new Date(lmpDate);
      eddDate.setDate(eddDate.getDate() + 280);
      document.getElementById('edd').value = eddDate.toISOString().split('T')[0];
      
      // Optionally calculate gestational age (weeks) from LMP to today
      const today = new Date();
      const diffDays = Math.floor((today - lmpDate) / (1000 * 60 * 60 * 24));
      const gestWeeks = Math.floor(diffDays / 7);
      if (gestWeeks > 0 && gestWeeks <= 42) {
        document.getElementById('age_gest').value = gestWeeks;
      }
    }
  });
</script>
