<?php
session_start();
ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once __DIR__ . '/../link.php';

// Create PDO connection
try {
<<<<<<< HEAD
  $pdo = new PDO(
    "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
    DB_USER,
    DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
  );
} catch (Exception $e) {
  die("Database connection error: " . $e->getMessage());
=======
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (Exception $e) {
    die("Database connection error: " . $e->getMessage());
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
}

// Get client and user
$client_id = isset($_GET['client_id']) ? intval($_GET['client_id']) : 0;
$user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 1;

// Fetch users for practitioner dropdown
$stmt = $pdo->query("SELECT id, fullname FROM users ORDER BY fullname ASC");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
$currentUserId = $user_id;

// Fetch today's consultation for this client
$date_sql = date('Y-m-d');
$consSql = "SELECT orders.item, acts.act, orders.user 
            FROM orders
            JOIN acts ON orders.item = acts.act_id
            WHERE orders.client_id = ? 
              AND orders.type = 'consultation'
              AND DATE(orders.date) = ?";
$consStmt = $pdo->prepare($consSql);
$consStmt->execute([$client_id, $date_sql]);
$cons = $consStmt->fetch(PDO::FETCH_ASSOC);
?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Progress Note</title>
    <!-- <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"> -->
</head>

<body>
    <div class="container-fluid py-4">
        <div id="messageArea" class="mb-3"></div>

        <div class="mb-3 text-end">
            <button class="btn btn-primary" id="addRowBtn">Add Progress Note</button>
        </div>

        <div class="modal fade" id="progressModal" tabindex="-1" aria-labelledby="progressModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <form id="progressForm" novalidate>
                        <div class="modal-header">
                            <h5 class="modal-title" id="progressModalLabel">Add Progress Note</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" id="client_id" value="<?= htmlspecialchars($client_id) ?>">
                            <input type="hidden" id="user_id" value="<?= htmlspecialchars($user_id) ?>">

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="practitioner" class="form-label">Healthcare Practitioner</label>
                                    <select id="practitioner" class="form-select" required>
                                        <option value="">Select practitioner</option>
                                        <?php foreach ($users as $user): ?>
                                        <option value="<?= $user['id'] ?>"
                                            <?= ($user['id'] == $currentUserId) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($user['fullname']) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="datetime" class="form-label">Datetime</label>
                                    <input type="datetime-local" id="datetime" class="form-control" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="consultation" class="form-label">Type of Consultation</label>
                                <input type="text" id="consultation" class="form-control"
                                    value="<?= htmlspecialchars($cons['act'] ?? '') ?>" placeholder="Consultation"
                                    readonly>
                            </div>

                            <h5 class="mt-4 mb-3">Notes</h5>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="subjective" class="form-label">Subjective</label>
                                    <textarea id="subjective" class="form-control" rows="3"></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label for="assessment" class="form-label">Assessment</label>
                                    <textarea id="assessment" class="form-control" rows="3"></textarea>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="objective" class="form-label">Objective</label>
                                    <textarea id="objective" class="form-control" rows="3"></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label for="plan" class="form-label">Plan</label>
                                    <textarea id="plan" class="form-control" rows="3"></textarea>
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

        <div class="table-responsive">
            <table class="table table-bordered align-middle text-center">
                <thead class="table-light">
                    <tr>
                        <th>No.</th>
                        <th>Datetime</th>
                        <th>Practitioner</th>
                        <th>Consultation</th>
                        <th>Subjective</th>
                        <th>Objective</th>
                        <th>Assessment</th>
                        <th>Plan</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="progressTableBody">
                    <!-- rows inserted by JS -->
                </tbody>
            </table>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    (() => {
        const API_URL = 'http://localhost/hie/medisoft/labour-guide/progress_api.php';

        const clientId = parseInt(document.getElementById('client_id').value);
        const userId = parseInt(document.getElementById('user_id').value);
        const form = document.getElementById('progressForm');
        const submitBtn = document.getElementById('submitBtn');
        const tableBody = document.getElementById('progressTableBody');
        const messageArea = document.getElementById('messageArea');
        const addRowBtn = document.getElementById('addRowBtn');
        const progressModal = new bootstrap.Modal(document.getElementById('progressModal'));
        let editId = null;

        function showToast(type, message, timeout = 6000) {
            const wrapper = document.createElement('div');
            wrapper.innerHTML = `<div class="alert alert-${type} alert-dismissible fade show" role="alert">
          ${message}
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>`;
            messageArea.appendChild(wrapper);
            setTimeout(() => wrapper.remove(), timeout);
        }

        // Set default datetime to now
        const datetimeInput = document.getElementById('datetime');
        datetimeInput.value = new Date().toISOString().slice(0, 16);

        addRowBtn.addEventListener('click', () => {
            form.reset();
            editId = null;
            submitBtn.textContent = 'Submit';
            datetimeInput.value = new Date().toISOString().slice(0, 16);

            // Reset practitioner to current user
            const practitionerSelect = document.getElementById('practitioner');
            practitionerSelect.value = String(userId);

            progressModal.show();
        });

        form.addEventListener('submit', async e => {
            e.preventDefault();

            const body = {
                client_id: clientId,
                practitioner: document.getElementById('practitioner').value,
                consultation: document.getElementById('consultation').value.trim(),
                date_time: datetimeInput.value,
                subjective: document.getElementById('subjective').value.trim(),
                objective: document.getElementById('objective').value.trim(),
                assessment: document.getElementById('assessment').value.trim(),
                plan: document.getElementById('plan').value.trim(),
                user_id: userId
            };
            if (editId) {
                body.id = editId;
                body.action = 'update';
            }

            submitBtn.disabled = true;
            submitBtn.textContent = editId ? 'Updating...' : 'Saving...';

            try {
                const res = await fetch(API_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(body)
                });
                const json = await res.json();

                if (res.ok && json.status === 'success') {
                    form.reset();
                    editId = null;
                    submitBtn.textContent = 'Submit';
                    progressModal.hide();
                    loadProgressNotes();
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
            tableBody.innerHTML = '<tr><td colspan="9">Loading...</td></tr>';
            try {
                const res = await fetch(`${API_URL}?client_id=${clientId}`);
                const json = await res.json();

                if (!res.ok || json.status === 'error') {
                    tableBody.innerHTML =
                        '<tr><td colspan="9" class="text-danger">Failed to load notes</td></tr>';
                    return;
                }

                const notes = Array.isArray(json.data) ? json.data : [];
                if (!notes.length) {
                    tableBody.innerHTML = '<tr><td colspan="9">No progress notes found.</td></tr>';
                    return;
                }

                tableBody.innerHTML = '';

                notes.forEach((n, idx) => {
                    const dt = n.date_time || n.created_at || '';
                    const practName = n.practitioner_name || '';
                    const practId = n.practitioner_id || '';
                    const consult = n.consultation || '';
                    const subj = n.subjective || '';
                    const obj = n.objective || '';
                    const assess = n.assessment || '';
                    const plan = n.plan || '';
                    const id = n.id;

                    const tr = document.createElement('tr');
                    tr.dataset.noteId = id;
                    tr.innerHTML = `
                  <td>${idx + 1}</td>
                  <td>${dt}</td>
                  <td>${practName}</td>
                  <td>${consult}</td>
                  <td class="text-start">${subj}</td>
                  <td class="text-start">${obj}</td>
                  <td class="text-start">${assess}</td>
                  <td class="text-start">${plan}</td>
                  <td>
                    <button class="btn btn-sm btn-primary edit-btn">Edit</button>
                    <button class="btn btn-sm btn-danger delete-btn">Delete</button>
                  </td>
                `;
                    tableBody.appendChild(tr);

                    // Edit handler
                    tr.querySelector('.edit-btn').addEventListener('click', () => {
                        editId = id;
                        datetimeInput.value = dt;

                        const practitionerSelect = document.getElementById('practitioner');
                        // If practitioner exists, select it; otherwise select current user
                        practitionerSelect.value = practId ? String(practId) : String(userId);

                        document.getElementById('consultation').value = consult;
                        document.getElementById('subjective').value = subj;
                        document.getElementById('objective').value = obj;
                        document.getElementById('assessment').value = assess;
                        document.getElementById('plan').value = plan;

                        submitBtn.textContent = 'Update';
                        progressModal.show();
                    });

                    // Delete handler
                    tr.querySelector('.delete-btn').addEventListener('click', async () => {
                        if (!confirm('Delete this progress note?')) return;
                        try {
                            const res = await fetch(API_URL, {
<<<<<<< HEAD
                                method: 'DELETE',
=======
                                method: 'POST',
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
                                headers: {
                                    'Content-Type': 'application/json'
                                },
                                body: JSON.stringify({
<<<<<<< HEAD
                                    id
                                })
                            });
=======
                                    action: 'delete',
                                    id: id
                                })
                            });

>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
                            const json = await res.json();
                            if (res.ok && json.status === 'success') {
                                loadProgressNotes();
                                showToast('success', 'Deleted successfully.');
                            } else {
                                showToast('danger', json.message || 'Delete failed.');
                            }
                        } catch (err) {
                            console.error(err);
                            showToast('danger', 'Network error.');
                        }
                    });
                });
            } catch (err) {
                console.error(err);
                tableBody.innerHTML = '<tr><td colspan="9" class="text-danger">Error loading notes</td></tr>';
            }
        }

        loadProgressNotes();
    })();
    </script>

</body>

</html>