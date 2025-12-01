<div class="card mb-4 shadow-sm">
  <div class="card-header d-flex align-items-center justify-content-between">
    <span class="fw-bold small">Vaccination Records</span>

  </div>

  <div class="card-body p-3">
    <table class="table table-bordered table-striped" id="vaccinationTable">
      <thead class="table-light">
        <tr>
          <th>No</th>
          <th>Date Taken</th>
          <th>Vaccine</th>
          <th>Dosage</th>
          <th>Healthcare Practitioner</th>
        </tr>
      </thead>
      <tbody>
        <!-- Rows added dynamically here -->
      </tbody>
    </table>
    <div>
      <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-dismiss="modal" data-bs-target="#vaccinationModal">
        + Add Row
      </button>
    </div>
  </div>
</div>


<!-- Modal -->
<div class="modal fade" id="vaccinationModal" tabindex="-1" aria-labelledby="vaccinationModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="vaccinationModalLabel">Add Vaccination Record</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="vaccinationForm">

          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Date Taken</label>
              <input type="date" id="vaccine_date" class="form-control" required>
            </div>

            <div class="col-md-6">
              <label class="form-label">Healthcare Practitioner</label>
              <input type="text" id="vaccine_practitioner" class="form-control" required>
            </div>

            <div class="col-md-6">
              <label class="form-label">Vaccine</label>
              <input type="text" id="vaccine_name" class="form-control" required>
            </div>

            <div class="col-md-6">
              <label class="form-label">Practitioner Name</label>
              <input type="text" id="vaccine_practitioner_name" class="form-control" required>
            </div>

            <div class="col-md-6">
              <label class="form-label">Dosage</label>
              <select id="vaccine_dosage" class="form-control" required>
                <option value="">Select dosage</option>
                <option value="TD1">TD1</option>
                <option value="TD2">TD2</option>
                <option value="TD3">TD3</option>
                <option value="TD4">TD4</option>
                <option value="Completed">Completed</option>
              </select>
            </div>

            <div class="col-md-6 d-flex align-items-center mt-4">
              <div class="form-check me-3">
                <input type="checkbox" class="form-check-input" id="vaccine_dispensed">
                <label class="form-check-label" for="vaccine_dispensed">Dispensed</label>
              </div>
              <div class="form-check">
                <input type="checkbox" class="form-check-input" id="vaccine_invoiced">
                <label class="form-check-label" for="vaccine_invoiced">Invoiced</label>
              </div>
            </div>

            <div class="col-md-6">
              <label class="form-label">Patient</label>
              <input type="text" id="vaccine_patient" class="form-control" required>
            </div>

            <div class="col-md-6">
              <label class="form-label">Company</label>
              <input type="text" id="vaccine_company" class="form-control" required>
            </div>
          </div>

          <div class="text-end mt-4">
            <button type="submit" class="btn btn-success">Save Record</button>
          </div>

        </form>
      </div>
    </div>
  </div>
</div>



<script>
  const vaccinationForm = document.getElementById('vaccinationForm');
  const vaccinationTableBody = document.querySelector('#vaccinationTable tbody');
  let vaccineRowCount = 0;

  vaccinationForm.addEventListener('submit', function(e) {
    e.preventDefault();
    vaccineRowCount++;

    const date = document.getElementById('vaccine_date').value;
    const vaccine = document.getElementById('vaccine_name').value;
    const dosage = document.getElementById('vaccine_dosage').value;
    const practitioner = document.getElementById('vaccine_practitioner').value;

    // Add new row
    const row = vaccinationTableBody.insertRow();
    row.innerHTML = `
      <td>${vaccineRowCount}</td>
      <td>${date}</td>
      <td>${vaccine}</td>
      <td>${dosage}</td>
      <td>${practitioner}</td>
    `;

    // Reset form & close modal
    vaccinationForm.reset();
    const modalInstance = bootstrap.Modal.getInstance(document.getElementById('vaccinationModal'));
    modalInstance.hide();
  });
</script>