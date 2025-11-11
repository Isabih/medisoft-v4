<?php
session_start();

$client_id = isset($_GET['client_id']) ? intval($_GET['client_id']) : 0;
$user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 1;
?>
<?php
$stmt = $pdo->query("SELECT id, fullname FROM users ORDER BY fullname ASC");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get current user from session
$currentUserId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
$date_sql = date('Y-m-d');
	$ind_id = 9; // Fixed index for plaintes
	
	// 2. Consultation acts for today
	$consSql = "SELECT orders.item, acts.act FROM orders
              JOIN acts ON orders.item = acts.act_id
              WHERE orders.client_id = ? 
                AND orders.type = 'consultation'
                AND DATE(orders.date) = ?";
          $consStmt = $pdo->prepare($consSql);
          $consStmt->execute([$patient_id, $date_sql]);
          $cons = $consStmt->fetch(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Progress Note</title>
  <!-- Bootstrap CSS -->
</head>

<body>
  <div class="container-fluid py-4">
    <div id="messageArea" class="mb-3"></div>

    <!-- Add Row Button -->
    <div class="mb-3 text-end">
      <button class="btn btn-primary" id="addRowBtn"><i class="bi bi-plus-lg"></i> Add Progress Note</button>
    </div>

    <!-- Progress Note Modal -->
    <div class="modal fade" id="progressModal" tabindex="-1" aria-labelledby="progressModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg">
        <div class="modal-content">
          <form id="progressForm" novalidate>
            <div class="modal-header">
              <h5 class="modal-title" id="progressModalLabel">Add Progress Note</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
              <!-- Hidden fields -->
              <input type="hidden" id="client_id" value="<?php echo htmlspecialchars($client_id, ENT_QUOTES); ?>">
              <input type="hidden" id="user_id" value="<?php echo htmlspecialchars($user_id, ENT_QUOTES); ?>">

              <div class="row mb-3">
                <div class="col-md-6">
                  <label for="practitioner" class="form-label">Healthcare Practitioner <span
                      class="text-danger">*</span></label>
                  <select id="practitioner" class="form-control" required>
                    <option value="">Select Practitioner</option>
                    <?php foreach ($users as $user): ?>
                      <option value="<?php echo htmlspecialchars($user['id']); ?>" <?php echo ($user['id'] == $currentUserId) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($user['fullname']); ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-6">
                  <label for="datetime" class="form-label">Datetime <span class="text-danger">*</span></label>
                  <input type="datetime-local" id="datetime" class="form-control" required>
                </div>
              </div>

              <div class="col-md-6 mb-3">
                <label for="consultation" class="form-label">Type of Consultation <span
                    class="text-danger">*</span></label>
                <input type="text" id="consultation" placeholder="Consultation by nurse A2" value="<?= htmlspecialchars($cons['act'] ?? '') ?>" class="form-control" required>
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

              <div class="row mb-3">
                <div class="col-md-6">
                  <label for="objective" class="form-label">Objective <span class="text-danger">*</span></label>
                  <textarea id="objective" class="form-control" rows="3" required></textarea>
                </div>
                <div class="col-md-6">
                  <label for="plan" class="form-label">Plan <span class="text-danger">*</span></label>
                  <textarea id="plan" class="form-control" rows="3" required></textarea>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="submit" class="btn btn-primary" id="submitBtn">Submit</button>
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            </div>
          </form>
        </div>
      </div>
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
            <th scope="col">Actions</th>
          </tr>
        </thead>
        <tbody id="progressTableBody">
          <!-- rows inserted by JS -->
        </tbody>
      </table>
    </div>
  </div>

  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

  <script>
    (() => {
      const API_URL = 'http://localhost/hie/medisoft/labour-guide/progress_api.php';
      const clientId = parseInt(document.getElementById('client_id').value || '0', 10);
      const userId = parseInt(document.getElementById('user_id').value || '0', 10);

      const form = document.getElementById('progressForm');
      const submitBtn = document.getElementById('submitBtn');
      const tableBody = document.getElementById('progressTableBody');
      const messageArea = document.getElementById('messageArea');
      const addRowBtn = document.getElementById('addRowBtn');
      const progressModalEl = document.getElementById('progressModal');
      const progressModal = new bootstrap.Modal(progressModalEl);

      let editId = null;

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

      addRowBtn.addEventListener('click', () => {
        form.reset();
        editId = null;
        submitBtn.textContent = 'Submit';
        progressModal.show();
      });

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

        if (editId) body.id = editId;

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
            progressModal.hide();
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
            const pract = note.practitioner || '';
            const subj = note.subjective || '';
            const obj = note.objective || '';
            const assess = note.assessment || '';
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
              document.getElementById('consultation').value = ''; // fill if available
              editId = btn.dataset.id;
              submitBtn.textContent = 'Update';
              progressModal.show();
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

      loadProgressNotes();
    })();
  </script>
</body>

</html>