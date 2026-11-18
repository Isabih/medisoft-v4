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

  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"> -->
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
            <th scope="col"><i class="bi bi-gear-fill"></i></th>
          </tr>
        </thead>
        <tbody id="progressTableBody">
          <!-- rows inserted by JS -->
        </tbody>
      </table>
    </div>
  </div>

  <!-- Bootstrap JS bundle -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
(() => {
  const API_URL = 'progress_api.php'; // adjust if your API is in a different folder

  const clientId = parseInt(document.getElementById('client_id').value || '0', 10);
  const userId = parseInt(document.getElementById('user_id').value || '0', 10);

  const form = document.getElementById('progressForm');
  const submitBtn = document.getElementById('submitBtn');
  const tableBody = document.getElementById('progressTableBody');
  const messageArea = document.getElementById('messageArea');

  function showToast(type, message, timeout = 6000) {
    const wrapper = document.createElement('div');
    wrapper.innerHTML = `
      <div class="alert alert-${type} alert-dismissible fade show" role="alert">
        ${escapeHtml(message)}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>`;
    messageArea.appendChild(wrapper);
    if (timeout) setTimeout(()=> wrapper.remove(), timeout);
  }

  function showRawServerError(status, statusText, bodyPreview) {
    const msg = `Server returned ${status} ${statusText}. Response preview: ${bodyPreview}`;
    showToast('danger', msg, 12000);
    console.error(msg);
  }

  if (!clientId || clientId <= 0) {
    tableBody.innerHTML = `<tr><td colspan="8" class="text-info text-center"><b>No record — missing client_id</b></td></tr>`;
    Array.from(form.elements).forEach(el => el.disabled = true);
    showToast('warning', 'No client has been selected.');
    return;
  } else {
    loadProgressNotes();
  }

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
      practitioner: practitioner,
      practitionel: practitioner,
      consultation: consultation,
      date_time: datetime,
      subjective: subjective,
      objective: objective,
      assessment: assessment,
      assessement: assessment,
      plan: plan,
      user_id: userId
    };

    submitBtn.disabled = true;
    const prevText = submitBtn.textContent;
    submitBtn.textContent = 'Saving...';

    try {
      const res = await fetch(API_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body)
      });

      // If server returned non-JSON (e.g. PHP warning or HTML), read text and show it
      const ctype = res.headers.get('content-type') || '';
      if (!ctype.includes('application/json')) {
        const text = await res.text();
        showRawServerError(res.status, res.statusText, text.slice(0, 2000));
        return;
      }

      const json = await res.json();

      if (res.ok && json.status === 'success') {
        form.reset();
        await loadProgressNotes();
        showToast('success', json.message || 'Progress note saved.');
      } else {
        showToast('danger', `Error saving: ${json.message || res.statusText}`);
      }
    } catch (err) {
      console.error(err);
      showToast('danger', 'Network error while saving. See console.');
    } finally {
      submitBtn.disabled = false;
      submitBtn.textContent = prevText;
    }
  });

  async function loadProgressNotes() {
    tableBody.innerHTML = `<tr><td colspan="8">Loading...</td></tr>`;
    try {
      const res = await fetch(`${API_URL}?client_id=${encodeURIComponent(clientId)}`, {
        method: 'GET',
        headers: { 'Accept': 'application/json' }
      });

      const ctype = res.headers.get('content-type') || '';
      if (!res.ok) {
        // try to show body preview for debugging
        const text = ctype.includes('application/json') ? (await res.json()).message || JSON.stringify(await res.json()) : await res.text();
        tableBody.innerHTML = `<tr><td colspan="8" class="text-danger">Failed to load progress notes: ${res.status} ${res.statusText}</td></tr>`;
        showRawServerError(res.status, res.statusText, String(text).slice(0,2000));
        return;
      }

      if (!ctype.includes('application/json')) {
        const text = await res.text();
        tableBody.innerHTML = `<tr><td colspan="8" class="text-danger">Invalid response content-type from server</td></tr>`;
        showRawServerError(res.status, res.statusText, text.slice(0,2000));
        return;
      }

      const json = await res.json();
      if (json.status && json.status === 'error') {
        tableBody.innerHTML = `<tr><td colspan="8" class="text-danger">Failed to load progress notes: ${json.message || 'server error'}</td></tr>`;
        return;
      }

      const notes = Array.isArray(json.data) ? json.data : (json.data || []);
      if (notes.length === 0) {
        tableBody.innerHTML = `<tr><td colspan="8">No progress notes found.</td></tr>`;
        return;
      }

      tableBody.innerHTML = '';
      notes.forEach((note, idx) => {
        const dt = note.date_time || note.datetime || note.created_at || '';
        const pract = note.practitionel || note.practitioner || note.practitioner_name || '';
        const subj = note.subjective || '';
        const obj = note.objective || '';
        const assess = note.assessement || note.assessment || '';
        const plan = note.plan || '';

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
            <button class="btn btn-sm btn-outline-secondary" disabled title="Edit (not implemented)"><i class="bi bi-pencil"></i></button>
          </td>
        `;
        tableBody.appendChild(tr);
      });

    } catch (err) {
      console.error(err);
      tableBody.innerHTML = `<tr><td colspan="8" class="text-danger">Error loading notes. See console.</td></tr>`;
    }
  }

  function escapeHtml(s) {
    if (s === null || s === undefined) return '';
    return String(s)
      .replaceAll('&', '&amp;')
      .replaceAll('<', '&lt;')
      .replaceAll('>', '&gt;')
      .replaceAll('"', '&quot;')
      .replaceAll("'", '&#039;');
  }
})();
</script>

</body>

</html>