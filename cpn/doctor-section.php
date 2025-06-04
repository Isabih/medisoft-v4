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