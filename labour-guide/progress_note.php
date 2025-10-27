
<div class="container-fluid">

  <!-- ✅ Added button group from progress_note.php -->
  <div class="card p-4 mb-4">
    <form id="progressForm">
      <div class="row mb-3">
        <div class="col-md-6">
          <label for="practitioner" class="form-label">Healthcare Practitioner <span class="text-danger">*</span></label>
          <input type="text" id="practitioner" class="form-control" required>
        </div>
        <div class="col-md-6">
          <label for="datetime" class="form-label">Datetime <span class="text-danger">*</span></label>
          <input type="datetime-local" id="datetime" class="form-control" required>
        </div>
      </div>

      <div class="col-md-6">
        <label for="consultation" class="form-label">Type of Consultation <span class="text-danger">*</span></label>
        <input type="text" id="consultation" class="form-control" required>
      </div>

      <h5 class="mt-4 mb-3">Notes</h5>
      <div class="row mb-3">
        <div class="col-md-6">
          <label for="subjective" class="form-label">Subjective <span class="text-danger">*</span></label>
          <textarea id="subjective" class="form-control" rows="3" required></textarea>
        </div>
        <div class="col-md-6">
          <label for="assessment" class="form-label">Assessment <span class="text-danger">*</span></label>
          <textarea id="assessment" class="form-control" rows="3" required></textarea>
        </div>
      </div>

      <div class="row mb-4">
        <div class="col-md-6">
          <label for="objective" class="form-label">Objective <span class="text-danger">*</span></label>
          <textarea id="objective" class="form-control" rows="3" required></textarea>
        </div>
        <div class="col-md-6">
          <label for="plan" class="form-label">Plan <span class="text-danger">*</span></label>
          <textarea id="plan" class="form-control" rows="3" required></textarea>
        </div>
      </div>

      <button type="submit" class="btn btn-primary">Submit</button>
    </form>
  </div>

  <!-- Progress Note Table -->
  <div class="table-responsive">
    <table class="table table-bordered align-middle text-center">
      <thead class="table-light">
        <tr>
          <th scope="col">No.</th>
          <th scope="col">Datetime <span class="text-danger">*</span></th>
          <th scope="col">Practitioner Name</th>
          <th scope="col">Subjective <span class="text-danger">*</span></th>
          <th scope="col">Objective <span class="text-danger">*</span></th>
          <th scope="col"><i class="bi bi-gear-fill"></i></th>
        </tr>
      </thead>
      <tbody id="progressTableBody">
        <tr>
          <td>1</td>
          <td><strong>25-10-2025 11:50:10</strong></td>
          <td></td>
          <td></td>
          <td></td>
          <td>
            <button class="btn btn-sm btn-outline-primary edit-btn">
              <i class="bi bi-pencil-square"></i>
            </button>
          </td>
        </tr>
      </tbody>
    </table>
  </div>

</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('progressForm');
  const patientId = <?= $patient_id ?>; // pass from PHP
  const fields = form.querySelectorAll('input, textarea');
  const saveUrl = '../labour-guide/save-progress-note.php';

  // 🔁 Save data on blur (when user leaves any input/textarea)
  fields.forEach(field => {
    field.addEventListener('blur', async () => {
      await saveProgressNote();
    });
  });

  async function saveProgressNote() {
    const data = {
      patient_id: patientId,
      practitioner: document.getElementById('practitioner').value,
      date_time: document.getElementById('datetime').value,
      consultation: document.getElementById('consultation').value,
      subjective: document.getElementById('subjective').value,
      objective: document.getElementById('objective').value,
      assessment: document.getElementById('assessment').value,
      plan: document.getElementById('plan').value
    };

    try {
      const res = await fetch(saveUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
      });
      const json = await res.json();
      console.log('Auto-saved:', json.message);
    } catch (err) {
      console.error('Auto-save failed:', err);
    }
  }
});
</script>


