  <div class="container-fluid my-4">
    <div class="card shadow-sm">
      <div class="card-header bg-info text-dark">
        <h5 class="mb-0">Preventive Measures</h5>
      </div>

      <div class="card-body">
        <form class="row g-3">

          <!-- Provision of Iron + Folic Acid -->
          <div class="col-md-6">
            <label class="form-label">Provision of (Iron + Folic Acid)</label>
            <select class="form-control" required>
              <option value="">Choose...</option>
              <option>Yes</option>
              <option>No</option>
            </select>
          </div>

          <!-- Calcium -->
          <div class="col-md-6">
            <label class="form-label">Calcium</label>
            <select class="form-control" required>
              <option value="">Choose...</option>
              <option>Yes</option>
              <option>No</option>
            </select>
          </div>

          <!-- Provision of Mebendazole -->
          <div class="col-md-6">
            <label class="form-label">Provision of Mebendazole</label>
            <select class="form-control" required>
              <option value="">Choose...</option>
              <option>Yes</option>
              <option>No</option>
            </select>
          </div>

          <!-- Provision of Mosquito Net -->
          <div class="col-md-6">
            <label class="form-label">Provision of Mosquito Net</label>
            <select class="form-control" required>
              <option value="">Choose...</option>
              <option>Yes</option>
              <option>No</option>
            </select>
          </div>

          <!-- Provision of MMS -->
          <div class="col-md-6">
            <label class="form-label">Provision of MMS</label>
            <select class="form-control" required>
              <option value="">Choose...</option>
              <option>Yes</option>
              <option>No</option>
            </select>
          </div>

          <!-- Treatment of Urinary Infection -->
          <div class="col-md-6">
            <label class="form-label">Treatment of Urinary Infection</label>
            <select class="form-control" required>
              <option value="">Choose...</option>
              <option>Yes</option>
              <option>No</option>
            </select>
          </div>

          <!-- Submit -->
          <div class="col-12 text-end mt-4">
            <button type="submit" class="btn btn-info text-white px-4">Save</button>
          </div>

        </form>
      </div>
    </div>
  </div>
  <script>
    // Toggle sections based on selection
    function toggleSection(selectId, sectionId) {
      const value = document.getElementById(selectId).value;
      document.getElementById(sectionId).style.display = value === "Yes" ? "block" : "none";
    }
    // Show/hide partner name field based on dropdown
    function togglePartnerName() {
      const select = document.getElementById('accompanied');
      const field = document.getElementById('partnerNameField');
      field.style.display = (select.value === 'Yes') ? 'block' : 'none';
    }
    // Toggle health concern field
    function toggleHealthConcern() {
      const visitType = document.getElementById("visitType").value;
      document.getElementById("healthConcernDetails").style.display =
        visitType === "Visit due to Health Concern (Non-standard)" ? "block" : "none";
    }
  </script>