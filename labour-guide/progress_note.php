<?php
session_start();

$client_id = isset($_GET['client_id']) ? intval($_GET['client_id']) : 0;
$user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 1;
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Progress Note</title>

</head>

<body>
  <div class="container-fluid py-4">
    <div id="messageArea" class="mb-3"></div>

    <div class="card p-4 mb-4">
      <form id="progressForm" novalidate>
        <!-- keep a hidden canonical client id that JS will read -->
        <input type="hidden" id="client_id" value="<?php echo htmlspecialchars($client_id, ENT_QUOTES); ?>">
        <input type="hidden" id="user_id" value="<?php echo htmlspecialchars($user_id, ENT_QUOTES); ?>">

        <div class="row mb-3">
          <div class="col-md-6">
            <!-- show client id read-only so user can see it but it won't conflict with the hidden id -->
            <div class="mb-2">
              <!-- <label for="client_display" class="form-label">Client ID</label> -->
              <input type="hidden" id="client_display" class="form-control" value="<?php echo htmlspecialchars($client_id, ENT_QUOTES); ?>" readonly>
            </div>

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

        <div class="d-flex gap-2">
          <button type="submit" class="btn btn-primary" id="submitBtn">Submit</button>
        </div>
      </form>
    </div>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Progress Note Table -->
    <div class="table-responsive">
      <table class="table table-bordered align-middle text-center">
        <thead class="table-light">
          <tr>
            <th scope="col">No.</th>
            <th scope="col">Datetime</th>
            <th scope="col">Practitioner Name</th>
            <th scope="col">Subjective</th>
            <th scope="col">Objective</th>
            <th scope="col">Assessment</th>
            <th scope="col">Plan</th>
            <th scope="col"><button class="btn btn-sm btn-outline-primary edit-btn"
                data-id="<?php echo $row['id']; ?>"
                data-subjective="<?php echo htmlspecialchars($row['subjective']); ?>"
                data-objective="<?php echo htmlspecialchars($row['objective']); ?>"
                data-assessment="<?php echo htmlspecialchars($row['assessment']); ?>"
                data-plan="<?php echo htmlspecialchars($row['plan']); ?>">
                <i class="bi bi-pencil-fill"></i>
              </button></th>
          </tr>
        </thead>
        <tbody id="progressTableBody">
          <!-- rows inserted by JS -->
        </tbody>
      </table>
    </div>
  </div>


<script>
(() => {
  const API_URL = 'http://localhost/hie/medisoft/labour-guide/progress_api.php';
  const clientId = parseInt(document.getElementById('client_id').value || '0', 10);
  const userId = parseInt(document.getElementById('user_id').value || '0', 10);

  const form = document.getElementById('progressForm');
  const submitBtn = document.getElementById('submitBtn');
  const tableBody = document.getElementById('progressTableBody');
  const messageArea = document.getElementById('messageArea');

  let editId = null; // track the note being edited

  function showToast(type, message, timeout = 6000) {
    const wrapper = document.createElement('div');
    wrapper.innerHTML = `
      <div class="alert alert-${type} alert-dismissible fade show" role="alert">
        ${escapeHtml(message)}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>`;
    messageArea.appendChild(wrapper);
    if (timeout) setTimeout(() => wrapper.remove(), timeout);
  }

  if (!clientId) {
    tableBody.innerHTML = `<tr><td colspan="8" class="text-info text-center"><b>No record — missing client_id</b></td></tr>`;
    Array.from(form.elements).forEach(el => el.disabled = true);
    showToast('warning', 'No client selected.');
    return;
  }

  loadProgressNotes();

  form.addEventListener('submit', async (e) => {
    e.preventDefault();

    const practitioner = document.getElementById('practitioner').value.trim();
    const datetime = document.getElementById('datetime').value;
    const consultation = document.getElementById('consultation').value.trim();
    const subjective = document.getElementById('subjective').value.trim();
    const assessment = document.getElementById('assessment').value.trim();
    const objective = document.getElementById('objective').value.trim();
    const plan = document.getElementById('plan').value.trim();

    if (!practitioner || !datetime || !consultation || !subjective || !assessment || !objective || !plan) {
      showToast('danger', 'Please fill all required fields.');
      return;
    }

    const body = {
      client_id: clientId,
      practitioner,
      consultation,
      date_time: datetime,
      subjective,
      objective,
      assessment,
      plan,
      user_id: userId
    };

    if (editId) body.id = editId; // update instead of insert

    submitBtn.disabled = true;
    submitBtn.textContent = editId ? 'Updating...' : 'Saving...';

    try {
      const res = await fetch(API_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body)
      });

      const json = await res.json();

      if (res.ok && json.status === 'success') {
        form.reset();
        editId = null;
        submitBtn.textContent = 'Submit';
        await loadProgressNotes();
        showToast('success', json.message || 'Saved successfully.');
      } else {
        showToast('danger', json.message || 'Error saving.');
      }
    } catch (err) {
      console.error(err);
      showToast('danger', 'Network error.');
    } finally {
      submitBtn.disabled = false;
      submitBtn.textContent = 'Submit';
    }
  });

  async function loadProgressNotes() {
    tableBody.innerHTML = `<tr><td colspan="8">Loading...</td></tr>`;
    try {
      const res = await fetch(`${API_URL}?client_id=${encodeURIComponent(clientId)}`);
      const json = await res.json();

      if (!res.ok || json.status === 'error') {
        tableBody.innerHTML = `<tr><td colspan="8" class="text-danger">Failed to load notes</td></tr>`;
        return;
      }

      const notes = Array.isArray(json.data) ? json.data : [];
      if (!notes.length) {
        tableBody.innerHTML = `<tr><td colspan="8">No progress notes found.</td></tr>`;
        return;
      }

      tableBody.innerHTML = '';
      notes.forEach((note, idx) => {
        const dt = note.date_time || note.datetime || note.created_at || '';
        const pract = note.practitionel || note.practitioner || '';
        const subj = note.subjective || '';
        const obj = note.objective || '';
        const assess = note.assessement || note.assessment || '';
        const plan = note.plan || '';
        const id = note.id || note.note_id || '';

        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td>${idx + 1}</td>
          <td>${escapeHtml(dt)}</td>
          <td>${escapeHtml(pract)}</td>
          <td class="text-start">${escapeHtml(subj)}</td>
          <td class="text-start">${escapeHtml(obj)}</td>
          <td class="text-start">${escapeHtml(assess)}</td>
          <td class="text-start">${escapeHtml(plan)}</td>
          <td>
            <button class="btn btn-sm btn-outline-primary edit-btn" data-id="${id}" title="Edit">
              <i class="bi bi-pencil-fill"></i>
            </button>
          </td>`;
        tableBody.appendChild(tr);
      });

      // Attach edit events
      document.querySelectorAll('.edit-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
          const row = e.target.closest('tr');
          const cells = row.querySelectorAll('td');
          document.getElementById('datetime').value = cells[1].textContent.trim();
          document.getElementById('practitioner').value = cells[2].textContent.trim();
          document.getElementById('subjective').value = cells[3].textContent.trim();
          document.getElementById('objective').value = cells[4].textContent.trim();
          document.getElementById('assessment').value = cells[5].textContent.trim();
          document.getElementById('plan').value = cells[6].textContent.trim();
          document.getElementById('consultation').value = textContent.trim(); // adjust if needed
          editId = btn.dataset.id;
          submitBtn.textContent = 'Update';
          showToast('info', 'Editing progress note.');
        });
      });

    } catch (err) {
      console.error(err);
      tableBody.innerHTML = `<tr><td colspan="8" class="text-danger">Error loading notes</td></tr>`;
    }
  }

  function escapeHtml(s) {
    return s ? String(s)
      .replaceAll('&', '&amp;')
      .replaceAll('<', '&lt;')
      .replaceAll('>', '&gt;')
      .replaceAll('"', '&quot;')
      .replaceAll("'", '&#039;') : '';
  }

})();
</script>



</body>

</html>