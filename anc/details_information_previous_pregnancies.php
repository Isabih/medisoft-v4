<div class="container-fluid my-4">
  <div class="card shadow-sm">
    <div class="card-header bg-info text-dark">
      <h5 class="mb-0">Detailed Information on Previous Pregnancies</h5>
    </div>

    <div class="card-body">
      <form class="row g-3">

        <!-- History of Premature Delivery -->
        <div class="col-md-6">
          <label class="form-label">History of premature delivery (< 37 weeks)</label>
              <select class="form-control" required>
                <option value="">Choose...</option>
                <option>Yes</option>
                <option>No</option>
                <option>Unknown</option>
              </select>
        </div>

        <!-- History of Macrosomia -->
        <div class="col-md-6">
          <label class="form-label">History of macrosomia (≥ 4 kg)</label>
          <select class="form-control" required>
            <option value="">Choose...</option>
            <option>Yes</option>
            <option>No</option>
            <option>Unknown</option>
          </select>
        </div>

        <!-- History of Congenital Malformation -->
        <div class="col-md-6">
          <label class="form-label">History of congenital fetal malformation</label>
          <select class="form-control" required>
            <option value="">Choose...</option>
            <option>Yes</option>
            <option>No</option>
            <option>Unknown</option>
          </select>
        </div>

        <!-- Hypertension Disorders -->
        <div class="col-md-6">
          <label class="form-label">History of hypertension disorders (e.g., pre-eclampsia)</label>
          <select class="form-control" required>
            <option value="">Choose...</option>
            <option>Yes</option>
            <option>No</option>
            <option>Unknown</option>
          </select>
        </div>

        <!-- Previous Cesarean Section -->
        <div class="col-md-6">
          <label class="form-label">Previous cesarean section</label>
          <select class="form-control" required>
            <option value="">Choose...</option>
            <option>Yes</option>
            <option>No</option>
            <option>Unknown</option>
          </select>
        </div>

        <!-- Multiple Pregnancy -->
        <div class="col-md-6">
          <label class="form-label">Any history of multiple pregnancy (twins or more)?</label>
          <select class="form-control" required>
            <option value="">Choose...</option>
            <option>Yes</option>
            <option>No</option>
            <option>Unknown</option>
          </select>
        </div>

        <!-- Stillbirth or Neonatal Death -->
        <div class="col-md-6">
          <label class="form-label">History of stillbirth or neonatal death</label>
          <select class="form-control" required>
            <option value="">Choose...</option>
            <option>Yes</option>
            <option>No</option>
            <option>Unknown</option>
          </select>
        </div>

        <!-- Antepartum/Postpartum Bleeding -->
        <div class="col-md-6">
          <label class="form-label">History of antepartum or postpartum bleeding</label>
          <select class="form-control" required>
            <option value="">Choose...</option>
            <option>Yes</option>
            <option>No</option>
            <option>Unknown</option>
          </select>
        </div>

        <!-- Recurrent Pregnancy Loss -->
        <div class="col-md-6">
          <label class="form-label">Recurrent pregnancy loss (≥ 3 miscarriages)</label>
          <select class="form-control" required>
            <option value="">Choose...</option>
            <option>Yes</option>
            <option>No</option>
            <option>Unknown</option>
          </select>
        </div>

        <!-- Family Planning Use -->
        <div class="col-md-6">
          <label for="fpUse" class="form-label">Use of family planning before this pregnancy?</label>
          <select id="fpUse" class="form-control" onchange="toggleSection('fpUse','fpMethods')" required>
            <option value="">Choose...</option>
            <option>Yes</option>
            <option>No</option>
            <option>Unknown</option>
          </select>
        </div>

        <!-- Specify Family Planning Method -->
        <div class="col-md-6" id="fpMethods" style="display:none;">
          <label class="form-label">Specify Family Planning Method</label>
          <select class="form-control">
            <option value="">Select method...</option>
            <option>Oral contraceptives</option>
            <option>Injectables</option>
            <option>Implants</option>
            <option>IUD</option>
            <option>Condoms</option>
            <option>Tubal ligation</option>
            <option>Other</option>
          </select>
        </div>

        <!-- Low birth weight history -->
        <div class="col-md-6">
          <label class="form-label">History of term newborn < 2.5 kg</label>
              <select class="form-control" required>
                <option value="">Choose...</option>
                <option>Yes</option>
                <option>No</option>
                <option>Unknown</option>
              </select>
        </div>

        <!-- Submit -->
        <div class="col-12 text-end mt-3">
          <button type="submit" class="btn btn-info text-white px-4">Save</button>
        </div>

      </form>
    </div>
  </div>
</div>

<script>
  // Show family planning method only if "Yes" selected
  function toggleSection(triggerId, targetId) {
    const trigger = document.getElementById(triggerId);
    const target = document.getElementById(targetId);
    if (!trigger || !target) return;
    target.style.display = trigger.value === "Yes" ? "block" : "none";
  }
</script>