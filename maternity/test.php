<div class="container-fluid mt-4">
  <div class="card shadow-sm">
    <div class="card-header bg-secondary text-white">
      <iconify-icon icon="mdi:mother-nurse" class="me-2"></iconify-icon> Mother Info Card
    </div>
    <div class="card-body">
      <form method="post">

        <!-- Maternal Outcome -->
        <div class="row mb-3">
          <div class="col-md-4">
            <label class="form-label"><iconify-icon icon="mdi:heart-pulse"></iconify-icon> Maternal Outcome</label>
            <select class="form-select" name="maternal" required>
              <option value="" disabled selected>-- Select maternal outcome --</option>
              <option value="1">Stable</option>
              <option value="2">Referred</option>
              <option value="3a">Died during labor/delivery/within 24h</option>
              <option value="3b">Died after 24h</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label"><iconify-icon icon="mdi:alert-circle"></iconify-icon> Cause of Maternal Death</label>
            <input type="text" class="form-control" name="cause" required>
          </div>
          <div class="col-md-4">
            <label class="form-label"><iconify-icon icon="mdi:calendar-check"></iconify-icon> Date Sortie</label>
            <input type="date" class="form-control" name="date_sortie" required>
          </div>
        </div>

        <!-- Newborn Info -->
        <div class="row mb-3">
          <div class="col-md-4">
            <label class="form-label"><iconify-icon icon="mdi:baby-face-outline"></iconify-icon> Newborn Name</label>
            <input type="text" class="form-control" name="newborn_name" required>
          </div>
          <div class="col-md-4">
            <label class="form-label"><iconify-icon icon="mdi:gender-male-female"></iconify-icon> Sex</label><br>
            <div class="form-check form-check-inline">
              <input class="form-check-input" type="radio" name="sex" value="M" required>
              <label class="form-check-label">M</label>
            </div>
            <div class="form-check form-check-inline">
              <input class="form-check-input" type="radio" name="sex" value="F" required>
              <label class="form-check-label">F</label>
            </div>
          </div>
          <div class="col-md-4">
            <label class="form-label"><iconify-icon icon="mdi:heart-broken-outline"></iconify-icon> Newborn Status</label><br>
            <div class="form-check form-check-inline">
              <input class="form-check-input" type="radio" name="status" value="V" required>
              <label class="form-check-label">V</label>
            </div>
            <div class="form-check form-check-inline">
              <input class="form-check-input" type="radio" name="status" value="MF" required>
              <label class="form-check-label">MF</label>
            </div>
            <div class="form-check form-check-inline">
              <input class="form-check-input" type="radio" name="status" value="MM" required>
              <label class="form-check-label">MM</label>
            </div>
          </div>
        </div>

        <!-- APGAR Scores -->
        <div class="row mb-3">
          <?php for ($i = 1; $i <= 10; $i++) $options .= "<option value=\"$i\">$i</option>"; ?>
          <div class="col-md-4">
            <label>APGAR 1M</label>
            <select class="form-select" name="APGAR-1" required>
              <option value="" disabled selected>-- Select --</option>
              <?= $options ?>
            </select>
          </div>
          <div class="col-md-4">
            <label>APGAR 5M</label>
            <select class="form-select" name="APGAR-5" required>
              <option value="" disabled selected>-- Select --</option>
              <?= $options ?>
            </select>
          </div>
          <div class="col-md-4">
            <label>APGAR 10M</label>
            <select class="form-select" name="APGAR-10" required>
              <option value="" disabled selected>-- Select --</option>
              <?= $options ?>
            </select>
          </div>
        </div>

        <!-- Additional newborn fields -->
        <div class="row mb-3">
          <div class="col-md-4">
            <label>Outcome of Alive Newborn</label>
            <select class="form-select" name="alive_newborn" required>
              <option value="" disabled selected>-- Select --</option>
              <option value="1">1</option>
              <option value="2">2</option>
              <option value="3">3</option>
            </select>
          </div>
          <div class="col-md-4">
            <label>Skin to Skin</label>
            <select class="form-select" name="skin" required>
              <option value="" disabled selected>-- Select --</option>
              <option value="1a">1a</option>
              <option value="1b">1b</option>
              <option value="1c">1c</option>
              <option value="2">2</option>
            </select>
          </div>
          <div class="col-md-4">
            <label>Head Circumference (cm)</label>
            <input type="text" class="form-control" name="head" required>
          </div>
        </div>

        <div class="row mb-3">
          <div class="col-md-4">
            <label>Height (cm)</label>
            <input type="text" class="form-control" name="height" required>
          </div>
          <div class="col-md-4">
            <label>Weight (kg)</label>
            <input type="text" class="form-control" name="weight" required>
          </div>
          <div class="col-md-4">
            <label>Date de Sortie</label>
            <input type="date" class="form-control" name="sortie" required>
          </div>
        </div>

        <!-- HIV, RPR, TRACNET -->
        <div class="row mb-3">
          <div class="col-md-4">
            <label>RPR Result</label>
            <select class="form-select" name="rpr_result" required>
              <option value="" disabled selected>-- Select --</option>
              <option value="P">P</option>
              <option value="N">N</option>
              <option value="ND">Not Done</option>
            </select>
          </div>
          <div class="col-md-4">
            <label>HIV Status at Admission</label>
            <select class="form-select" name="hiv_admission" required>
              <option value="" disabled selected>-- Select --</option>
              <option>Positive</option>
              <option>Negative</option>
              <option>Not Done</option>
            </select>
          </div>
          <div class="col-md-4">
            <label>HIV Test During Labor</label>
            <select class="form-select" name="hiv_labor" required>
              <option value="" disabled selected>-- Select --</option>
              <option>Positive</option>
              <option>Negative</option>
              <option>Not Done</option>
            </select>
          </div>
        </div>

        <!-- TRACNET -->
        <div class="row mb-3">
          <div class="col-md-4">
            <label>Mother's TRACNET</label>
            <input type="text" class="form-control" name="tracnet">
          </div>
        </div>

        <div class="text-end">
          <button type="submit" class="btn btn-primary">
            <iconify-icon icon="mdi:content-save-outline" class="me-1"></iconify-icon> Save
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
