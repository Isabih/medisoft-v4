<?php
// mothers-details.php
error_reporting(1 | 0);
ini_set('display_errors', '1');
// $patient_id = (int)$_GET['client_id'];
$db = (new Database())->connect();
$rows = $db->query("SELECT * FROM maternity ORDER BY id DESC LIMIT 55")->fetchAll();

$labor = $db->prepare("SELECT * FROM maternity WHERE patient_id = :pid ORDER BY id DESC LIMIT 1");
$labor->execute([':pid' => $patient_id]);
$labor = $labor->fetch(PDO::FETCH_ASSOC);
// patient's details
$stmt = $db->prepare("SELECT beneficiary, chef FROM patients WHERE patient_id = :pid");
$stmt->execute([':pid' => $patient_id]);
$patient = $stmt->fetch(PDO::FETCH_ASSOC);

// Check if patient exists
// if (!$patient) {
//   die("Patient not found for ID: " . htmlspecialchars($patient_id));
// }

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>

</head>
<style>
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
    table-layout: fixed; /* Ensures fixed table layout */
}

th,
td {
    border: 1px solid #ccc;
    padding: 8px;
    text-align: left;
}

th {
    background-color: #f7f7f7;
}

/* Target only the fc column */
td.col-fc {
  width: 80px;            
  max-width: 80px;
  overflow: hidden;
}

/* Force input to stay inside */
td.col-fc .form-control {
  width: 100%;
  min-width: 0;
  padding: 2px 4px;
  box-sizing: border-box;
}

.add-row-btn {
    margin-top: 10px;
    background-color: #007bff;
    color: white;
    border: none;
    padding: 6px 12px;
    cursor: pointer;
    border-radius: 4px;
}

.add-row-btn:hover {
    background-color: #0056b3;
}
</style>

<body>
    <div class="card mb-4">
        <div class="card-header d-flex align-items-center justify-content-between">
            <span>Newborn Details</span>
        </div>
        <?php
        // Example: get the data (replace with your DB code)
        // $newborns = []; // default empty
        // if (isset($patient_id)) {
        //   $stmt = $pdo->prepare("SELECT newborn_no, newborn_names, newborn_sex, newborn_state, newborn_height_cm, newborn_weight_kg FROM maternity WHERE patient_id = :patient_id ORDER BY newborn_no ASC");
        //   $stmt->execute(['patient_id' => $patient_id]);
        //   $newborns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        // }
        ?>

        <div class="card-body">
            <!-- Table to show added newborns -->
            <table id="newbornTable" class="table table-bordered table-sm mt-3">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Date & Time of Delivery</th>
                        <th>Newborn Name</th>
                        <th>Sex</th>
                        <th>State</th>
                        <th>Weight (g)</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>


            <!-- ✅ ADD ROW BUTTON (TRIGGERS MODAL) -->
            <button id="showNewbornFormBtn" class="btn btn-primary btn-sm mt-2" data-bs-toggle="modal"
                data-bs-target="#newbornModal">
                Add Row
            </button>
        </div>

        <!-- ✅ MODAL FOR NEWBORN FORM -->
        <div class="modal fade" id="newbornModal" tabindex="-1" aria-labelledby="newbornModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <form id="newbornForm">
                        <div class="modal-header">
                            <input type="hidden" id="patient_id" value="<?= htmlspecialchars($patient_id ?? '') ?>">
                            <h5 class="modal-title" id="newbornModalLabel">Newborn Details</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>

                        <div class="modal-body">
                            <div class="row g-3">
                                <!-- g-3 adds spacing between columns -->

                                <!-- LEFT COLUMN -->
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="date_time_delivery" class="form-label">Date & Time of
                                            Delivery</label>
                                        <input type="datetime-local" id="date_time_delivery"
                                            class="form-control autosave" data-field="date_time_delivery">
                                    </div>

                                    <div class="mb-3">
                                        <label for="names" class="form-label">Newborn Name(s)</label>
                                        <input type="text" id="names" class="form-control autosave" data-field="names">
                                    </div>

                                    <div class="mb-3">
                                        <label for="patient_name" class="form-label">Mother's names</label>
                                        <input type="text" class="form-control autosave" data-field="patient_name"
                                            value="<?= htmlspecialchars($patient['beneficiary'] ?? '') ?>" readonly>
                                    </div>

                                    <div class="mb-3">
                                        <label for="father_name" class="form-label">Father's names</label>
                                        <input type="text" class="form-control autosave" data-field="father_name"
                                            value="<?= htmlspecialchars($patient['chef'] ?? '') ?>">
                                    </div>

                                    <div class="mb-3">
                                        <label for="sex" class="form-label">Sex</label>
                                        <select id="sex" class="form-control autosave" data-field="sex">
                                            <option value="">Select</option>
                                            <option value="1">Female</option>
                                            <option value="2">Male</option>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label for="nb_state" class="form-label">State of Newborn</label>
                                        <select id="nb_state" class="form-control autosave" data-field="state_newborn">
                                            <option value="">Select</option>
                                            <option value="1">Alive</option>
                                            <option value="2">Stillborn</option>
                                        </select>
                                    </div>

                                    <div id="conditionAtBirthContainer" class="mb-3" style="display:none;">
                                        <label for="condition_at_birth" class="form-label">Condition at Birth</label>
                                        <select id="condition_at_birth" class="form-control autosave"
                                            data-field="condition_birth">
                                            <option value="">Select</option>
                                            <option value="1">Fresh</option>
                                            <option value="2">Macerated</option>
                                        </select>
                                    </div>

                                    <div id="deathWithin30MinContainer" class="mb-3" style="display:none;">
                                        <label for="death_within_30min" class="form-label">Death within 30 mins</label>
                                        <select id="death_within_30min" class="form-control autosave"
                                            data-field="death_within_30">
                                            <option value="">Select</option>
                                            <option value="1">Yes</option>
                                            <option value="2">No</option>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label for="apgar_1" class="form-label">Apgar 1 min</label>
                                        <input type="text" id="apgar_1" class="form-control autosave"
                                            data-field="apgar_1">
                                    </div>

                                    <div class="mb-3">
                                        <label for="apgar_5" class="form-label">Apgar 5 min</label>
                                        <input type="text" id="apgar_5" class="form-control autosave"
                                            data-field="apgar_5">
                                    </div>

                                    <div class="mb-3">
                                        <label for="apgar_10" class="form-label">Apgar 10 min</label>
                                        <input type="text" id="apgar_10" class="form-control autosave"
                                            data-field="apgar_10">
                                    </div>

                                    <div class="mb-3">
                                        <label for="outcome_newborn" class="form-label">Outcome of Newborn</label>
                                        <input type="text" id="outcome_newborn" class="form-control autosave"
                                            data-field="outcome_newborn">
                                    </div>
                                </div>

                                <!-- RIGHT COLUMN -->
                                <div class="col-md-6">

                                    <div class="mb-3">
                                        <label class="form-label">Skin after Birth</label>
                                        <select id="skin_after_birth" class="form-control autosave"
                                            data-field="skin_after_birth">
                                            <option value="">Select</option>
                                            <option value="1">Yes</option>
                                            <option value="2">No</option>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Crying at Birth</label>
                                        <select id="cry_birth" class="form-control autosave" data-field="cry_birth">
                                            <option value="">Select</option>
                                            <option value="1">Yes</option>
                                            <option value="2">No</option>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Resuscitation Required</label>
                                        <select id="resuscitation_action" class="form-control autosave"
                                            data-field="resuscitation_action">
                                            <option value="">Select</option>
                                            <option value="1">Yes</option>
                                            <option value="2">No</option>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Cry after 5 min of Resuscitation</label>
                                        <select id="resuscitation_cry_5" class="form-control autosave"
                                            data-field="resuscitation_cry_5">
                                            <option value="">Select</option>
                                            <option value="1">Yes</option>
                                            <option value="2">No</option>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label for="head_circumference" class="form-label">Head Circumference</label>
                                        <input type="text" id="head_circumference" class="form-control autosave"
                                            data-field="head_circumference">
                                    </div>

                                    <div class="row">
                                        <div class="mb-3">
                                            <label for="height" class="form-label">Height (cm)</label>
                                            <input type="number" id="height" class="form-control autosave"
                                                data-field="height" />
                                            <div id="heightHelp" class="form-text text-muted">Typical newborn height:
                                                45–55 cm</div>
                                        </div>

                                        <div class="mb-3">
                                            <label for="weight" class="form-label">Weight (g)</label>
                                            <input type="number" id="weight" class="form-control autosave"
                                                data-field="weight" />
                                            <div id="weightHelp" class="form-text text-muted">Typical newborn weight:
                                                2500–4000 g</div>
                                        </div>
                                    </div>


                                    <div class="mb-3">
                                        <label for="congenital_malformations" class="form-label">Congenital
                                            Malformations</label>
                                        <select id="congenital_malformations" class="form-control autosave"
                                            data-field="congenital_malformation">
                                            <option value="">Select</option>
                                            <option value="1">Yes</option>
                                            <option value="2">No</option>
                                        </select>
                                    </div>

                                    <div id="congenitalSpecifyContainer" class="mb-3" style="display:none;">
                                        <label for="congenital_specify" class="form-label">Specify Malformation</label>
                                        <input type="text" id="congenital_specify" class="form-control autosave"
                                            data-field="specification_malformation">
                                    </div>

                                    <div class="mb-3">
                                        <label for="cleft_palate" class="form-label">Cleft Palate</label>
                                        <select id="cleft_palate" class="form-control autosave"
                                            data-field="cleft_palate">
                                            <option value="">Select</option>
                                            <option value="1">Yes</option>
                                            <option value="2">No</option>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label for="breast_fed_1hour" class="form-label">Breastfed within 1 Hour</label>
                                        <select id="breast_fed_1hour" class="form-control autosave"
                                            data-field="breast_fed_1hour">
                                            <option value="">Select</option>
                                            <option value="1">Yes</option>
                                            <option value="2">No</option>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label for="vit_k_delivery" class="form-label">Vitamin K at Delivery</label>
                                        <select id="vit_k_delivery" class="form-control autosave"
                                            data-field="vit_k_delivery">
                                            <option value="">Select</option>
                                            <option value="1">Yes</option>
                                            <option value="2">No</option>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label for="observation_24" class="form-label">Observation for 24 hours</label>
                                        <select id="observation_24" class="form-control autosave"
                                            data-field="observation_24">
                                            <option value="">Select</option>
                                            <option value="1">Yes</option>
                                            <option value="2">No</option>
                                        </select>
                                    </div>

                                </div><!-- end right column -->
                            </div><!-- end row -->
                        </div><!-- end modal-body -->

                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-primary" data-bs-dismiss="modal">Save Record</button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
        <script>
        document.addEventListener('DOMContentLoaded', () => {
            // DOM elements
            const tableBody = document.querySelector('#newbornTable tbody');
            const showFormBtn = document.getElementById('showNewbornFormBtn');
            const newbornForm = document.getElementById('newbornForm');
            const saveBtn = newbornForm.querySelector('button[type="submit"]');
            const patientIdField = document.getElementById('patient_id');
            const newbornModalEl = document.getElementById('newbornModal');
            const newbornModal = new bootstrap.Modal(newbornModalEl);

            const patientId = patientIdField.value;
            let editingId = null;

            // Conditional field elements
            const nbStateSelect = document.getElementById('nb_state');
            const conditionAtBirthContainer = document.getElementById('conditionAtBirthContainer');
            const conditionAtBirthSelect = document.getElementById('condition_at_birth');
            const deathWithin30Container = document.getElementById('deathWithin30MinContainer');
            const deathWithin30Select = document.getElementById('death_within_30min');

            const congenitalSelect = document.getElementById('congenital_malformations');
            const congenitalSpecifyContainer = document.getElementById('congenitalSpecifyContainer');
            const congenitalSpecifyInput = document.getElementById('congenital_specify');

            // Helper: show inline warning
            function showWarning(el, message) {
                clearWarning(el);
                const div = document.createElement('div');
                div.className = 'inline-warning text-danger mt-1';
                div.textContent = message;
                el.parentElement.appendChild(div);
                el.classList.add('is-invalid');
            }

            // Helper: clear warning
            function clearWarning(el) {
                const prev = el.parentElement.querySelector('.inline-warning');
                if (prev) prev.remove();
                el.classList.remove('is-invalid');
            }

            // 🍼 Load all newborn records
            async function loadNewbornList() {
                try {
                    const res = await fetch(`../app/api/maternity/newborn.php?patient_id=${patientId}`);
                    const data = await res.json();
                    if (data.ok) renderNewbornTable(data.data);
                    else console.error('Error loading list:', data.error);
                } catch (err) {
                    console.error('Failed to load newborns:', err);
                }
            }

            function renderNewbornTable(rows) {
                tableBody.innerHTML = '';
                if (!rows.length) {
                    tableBody.innerHTML =
                        `<tr><td colspan="7" class="text-center text-muted">No newborn records found.</td></tr>`;
                    return;
                }
                rows.forEach((r, i) => {
                    const sex = r.sex == 1 ? 'Female' : r.sex == 2 ? 'Male' : '';
                    const state = r.state_newborn == 1 ? 'Alive' : r.state_newborn == 2 ? 'Stillborn' :
                        '';
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
          <td>${i + 1}</td>
          <td>${r.date_time_delivery ? r.date_time_delivery.replace('T', ' ') : ''}</td>
          <td>${r.names || ''}</td>
          <td>${sex}</td>
          <td>${state}</td>
          <td>${r.weight || ''}</td>
          <td>
           <button class="btn btn-sm btn-primary view-btn" data-id="${r.id}">View</button>
            <button class="btn btn-sm btn-info edit-btn" data-id="${r.id}">Edit</button>
            <a class="btn btn-sm btn-success" href="../app/api/maternity/birth_certificate.php?id=${r.id}" target="_blank">Certificate</a>
            <button class="btn btn-sm btn-danger delete-btn" data-id="${r.id}">Delete</button>
          </td>
        `;
                    tableBody.appendChild(tr);
                });
            }

            showFormBtn.addEventListener('click', () => {
                newbornForm.reset();
                editingId = null;

                // Re-enable all fields (important!)
                newbornForm.querySelectorAll('.autosave').forEach(f => f.disabled = false);

                saveBtn.style.display = "inline-block";

                toggleConditionalFields();
                clearAllWarnings();

                newbornModal.show();
            });


            tableBody.addEventListener('click', async (e) => {
                // VIEW MODE
                if (e.target.classList.contains('view-btn')) {
                    const id = e.target.dataset.id;

                    try {
                        const res = await fetch(`../app/api/maternity/newborn.php?id=${id}`);
                        let data = await res.json(); if (data.ok && data.data) data = data.data;

                        if (data && data.id) {
                            editingId = null; // disable edit mode

                            // Fill form + disable everything
                            newbornForm.querySelectorAll('.autosave').forEach(f => {
                                f.value = data[f.dataset.field] ?? '';
                                f.disabled = true;
                            });

                            // Hide Save button
                            saveBtn.style.display = 'none';

                            toggleConditionalFields(); // show/hide conditional sections
                            clearAllWarnings();

                            newbornModal.show();
                        } else {
                            alert('Record not found');
                        }
                    } catch (err) {
                        console.error(err);
                        alert('Error loading newborn record');
                    }
                }

                if (e.target.classList.contains('edit-btn')) {
                    const id = e.target.dataset.id;
                    try {
                        const res = await fetch(`../app/api/maternity/newborn.php?id=${id}`);
                        let data = await res.json(); if (data.ok && data.data) data = data.data;
                        if (data && data.id) {
                            editingId = data.id;
                            newbornForm.querySelectorAll('.autosave').forEach(f => {
                                f.value = data[f.dataset.field] ?? '';
                            });
                            toggleConditionalFields();
                            clearAllWarnings();
                            newbornModal.show();
                        } else alert('Record not found');
                    } catch (err) {
                        console.error(err);
                        alert('Error loading record');
                    }
                }
                if (e.target.classList.contains('delete-btn')) {
                    const id = e.target.dataset.id;

                    if (!confirm('Are you sure you want to delete this newborn record?')) return;

                    try {
                        const res = await fetch(`../app/api/maternity/newborn.php?action=delete`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({
                                id
                            })
                        });

                        let data = await res.json(); if (data.ok && data.data) data = data.data;

                        if (data.status === 'success') {
                            await loadNewbornList();
                        } else {
                            alert('Failed to delete: ' + (data.message || 'Unknown error'));
                        }
                    } catch (err) {
                        console.error('Delete failed:', err);
                        alert('Error deleting record.');
                    }
                }





            });

            // Conditional fields toggle
            function toggleConditionalFields() {
                const nbStateSelect = document.getElementById("nb_state");
                const conditionAtBirthContainer = document.getElementById("conditionAtBirthContainer");
                const conditionAtBirthSelect = document.getElementById("condition_at_birth");
                const deathWithin30Container = document.getElementById("deathWithin30MinContainer");
                const deathWithin30Select = document.getElementById("death_within_30min");

                // Stillborn
                if (nbStateSelect.value === "2") {
                    conditionAtBirthContainer.style.display = "block";
                    deathWithin30Container.style.display = "block";

                    // Immediately highlight as required
                    [conditionAtBirthSelect, deathWithin30Select].forEach((el) => {
                        el.classList.add("is-invalid");

                        // If no warning text exists, add it
                        let warn = el.parentElement.querySelector(".inline-warning");
                        if (!warn) {
                            warn = document.createElement("div");
                            warn.className = "inline-warning text-danger mt-1";
                            warn.textContent =
                                `${el.labels[0]?.textContent || "This field"} is required.`;
                            el.parentElement.appendChild(warn);
                        }
                    });
                } else {
                    // Hide + reset if not Stillborn
                    conditionAtBirthContainer.style.display = "none";
                    deathWithin30Container.style.display = "none";

                    [conditionAtBirthSelect, deathWithin30Select].forEach((el) => {
                        el.value = "";
                        el.classList.remove("is-invalid");
                        const warn = el.parentElement.querySelector(".inline-warning");
                        if (warn) warn.remove();
                    });
                }

                // Congenital logic (unchanged)
                const congenitalSelect = document.getElementById("congenital_malformations");
                const congenitalSpecifyContainer = document.getElementById("congenitalSpecifyContainer");
                const congenitalSpecifyInput = document.getElementById("congenital_specify");

                if (congenitalSelect.value === "1") {
                    congenitalSpecifyContainer.style.display = "block";
                } else {
                    congenitalSpecifyContainer.style.display = "none";
                    congenitalSpecifyInput.value = "";
                    const warn = congenitalSpecifyInput.parentElement.querySelector(".inline-warning");
                    if (warn) warn.remove();
                }
            }


            nbStateSelect.addEventListener('change', toggleConditionalFields);
            congenitalSelect.addEventListener('change', toggleConditionalFields);

            function clearAllWarnings() {
                newbornForm.querySelectorAll('.autosave').forEach(f => clearWarning(f));
            }
            // cleft_palate
            const cleftPalateSelect = document.getElementById('cleft_palate');

            function checkCleftPalateRequired() {
                if (!cleftPalateSelect.value) {
                    showWarning(cleftPalateSelect, 'Cleft Palate is required.');
                } else {
                    clearWarning(cleftPalateSelect);
                }
            }

            newbornForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                clearAllWarnings();

                let valid = true;

                // Stillborn dependent fields
                if (nbStateSelect.value === '2') {
                    if (!conditionAtBirthSelect.value) {
                        showWarning(conditionAtBirthSelect, 'Condition at Birth is required.');
                        valid = false;
                    }
                    if (!deathWithin30Select.value) {
                        showWarning(deathWithin30Select, 'Death within 30 mins is required.');
                        valid = false;
                    }
                }

                // Congenital specify
                if (congenitalSelect.value === '1' && !congenitalSpecifyInput.value.trim()) {
                    showWarning(congenitalSpecifyInput,
                        'Please specify the congenital malformation.');
                    valid = false;
                }

                if (!valid) return; // Stop submission

                // Collect data
                const data = {};
                newbornForm.querySelectorAll('.autosave').forEach(f => {
                    if (f.type === 'checkbox') data[f.dataset.field] = f.checked ? 1 : 0;
                    else data[f.dataset.field] = f.value || null;
                });
                data.patient_id = patientId;

                const payload = {
                    patient_id: patientId,
                    data,
                    ...(editingId && {
                        id: editingId
                    })
                };

                saveBtn.disabled = true;
                try {
                    const res = await fetch('../app/api/maternity/newborn.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(payload)
                    });
                    const result = await res.json();
                    if (result.ok) {
                        newbornModal.hide();
                        newbornForm.reset();
                        editingId = null;
                        toggleConditionalFields();
                        await loadNewbornList();
                    } else {
                        alert('Error saving newborn: ' + (result.message || 'Unknown'));
                    }
                } catch (err) {
                    console.error('Failed to save newborn:', err);
                    alert('Failed to save newborn.');
                } finally {
                    saveBtn.disabled = false;
                }
            });

            toggleConditionalFields();
            loadNewbornList();
            // --- Height & Weight validation ---
            // 🔧 Attach delegated blur validation once globally
            document.addEventListener('blur', (e) => {
                const target = e.target;
                if (target.id === 'height' || target.id === 'weight') {
                    const isHeight = target.id === 'height';
                    const val = parseFloat(target.value);
                    const help = document.getElementById(isHeight ? 'heightHelp' : 'weightHelp');

                    if (!help) return;

                    if (!val) {
                        help.textContent = isHeight ?
                            'Typical newborn height: 45–55 cm' :
                            'Typical newborn weight: 2500–4000 g';
                        help.classList.remove('text-danger', 'text-success');
                        target.classList.remove('is-invalid', 'is-valid');
                    } else if (isHeight && (val < 30 || val > 65)) {
                        help.textContent =
                            val < 30 ?
                            '⚠️ Too low — check if entered correctly (cm).' :
                            '⚠️ Too high — verify height (cm).';
                        help.classList.add('text-danger');
                        help.classList.remove('text-success');
                        target.classList.add('is-invalid');
                        target.classList.remove('is-valid');
                    } else if (!isHeight && (val < 1500 || val > 6000)) {
                        help.textContent =
                            val < 1500 ?
                            '⚠️ Too low — normal range 2500–4000 g.' :
                            '⚠️ Too high — check units (grams).';
                        help.classList.add('text-danger');
                        help.classList.remove('text-success');
                        target.classList.add('is-invalid');
                        target.classList.remove('is-valid');
                    } else {
                        help.textContent = isHeight ?
                            `✅ Height recorded: ${val} cm (normal range)` :
                            `✅ Weight recorded: ${val} g (normal range)`;
                        help.classList.add('text-success');
                        help.classList.remove('text-danger');
                        target.classList.add('is-valid');
                        target.classList.remove('is-invalid');
                    }
                }
            }, true); // <-- useCapture = true ensures blur bubbles



        });
        </script>



    </div>
    <div class="card mb-4">
        <div class="card-header d-flex align-items-center justify-content-between">
            <span>Delivery Provider Team Details</span>
        </div>
        <div class="card-body">
            <input type="hidden" id="patient_id" value="<?= htmlspecialchars($patient_id ?? '') ?>">

            <table id="providerTable" class="table table-bordered">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Provider Name</th>
                        <th>Provider Title</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Existing records will be loaded here by JS -->
                </tbody>
            </table>

            <button type="button" class="add-row-btn btn btn-sm btn-primary mt-2">
                Add Row-1
            </button>
        </div>






    </div>
    <div class="card mb-4">
        <div class="card-header d-flex align-items-center justify-content-between">
            <span>Syphilis and HIV Information</span>
        </div>
        <div class="card-body">
            <div class="row g-3">

                <!-- RPR Result -->
                <div class="col-md-6">
                    <label class="form-label">RPR Result</label>
                    <select class="form-control autosave" id="rpr_result" data-field="rpr_result" name="rpr_result"
                        onchange="toggleRprExtraFields()">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['rpr_result'] ?? '') == '1' ? 'selected' : '' ?>>Negative</option>
                        <option value="2" <?= ($labor['rpr_result'] ?? '') == '2' ? 'selected' : '' ?>>Positive</option>
                    </select>
                </div>

                <!-- Extra RPR Fields -->
                <div id="rprExtraFields" class="row g-3 mt-2"
                    style="display: <?= ($labor['rpr_result'] ?? '') == '2' ? 'flex' : 'none' ?>;">

                    <div class="col-md-6">
                        <label class="form-label">Mother’s TRACNET</label>
                        <input type="text" class="form-control autosave" data-field="mothers_tracnet"
                            name="mothers_tracnet" value="<?= htmlspecialchars($labor['mothers_tracnet'] ?? '') ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">ARV initiated during labor?</label>
                        <select class="form-control autosave" data-field="arv_initiated_during_labor"
                            name="arv_initiated_during_labor">
                            <option value="">-- Select --</option>
                            <option value="1"
                                <?= ($labor['arv_initiated_during_labor'] ?? '') == '1' ? 'selected' : '' ?>>Yes
                            </option>
                            <option value="2"
                                <?= ($labor['arv_initiated_during_labor'] ?? '') == '2' ? 'selected' : '' ?>>No</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">TDF/ABC+3TC/DTG (SD) During Labor</label>
                        <input type="text" class="form-control autosave" data-field="tdf_abc_3tc_dtg"
                            name="tdf_abc_3tc_dtg" value="<?= htmlspecialchars($labor['tdf_abc_3tc_dtg'] ?? '') ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">ARV Initiation Date</label>
                        <input type="date" class="form-control autosave" data-field="arv_initiation_date"
                            name="arv_initiation_date"
                            value="<?= htmlspecialchars($labor['arv_initiation_date'] ?? '') ?>">
                    </div>
                </div>

                <!-- HIV Testing -->
                <div class="col-md-6">
                    <label class="form-label">HIV Testing During Labor</label>
                    <select class="form-control autosave" id="hiv_testing" data-field="hiv_testing" name="hiv_testing"
                        onchange="toggleHivExtraFields()">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['hiv_testing'] ?? '') == '1' ? 'selected' : '' ?>>Negative
                        </option>
                        <option value="2" <?= ($labor['hiv_testing'] ?? '') == '2' ? 'selected' : '' ?>>Positive
                        </option>
                    </select>
                </div>

                <!-- Extra HIV Fields -->
                <div id="hivExtraFields" class="row g-3 mt-2"
                    style="display: <?= ($labor['hiv_testing'] ?? '') == '2' ? 'flex' : 'none' ?>;">

                    <div class="col-md-6">
                        <label class="form-label">AZT+NVP Syrup</label>
                        <input type="text" class="form-control autosave" data-field="azt_nvp_syrup" name="azt_nvp_syrup"
                            value="<?= htmlspecialchars($labor['azt_nvp_syrup'] ?? '') ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Service of Follow-Up Notified</label>
                        <select class="form-control autosave" data-field="service_follow_up_notified"
                            name="service_follow_up_notified">
                            <option value="">-- Select --</option>
                            <option value="1"
                                <?= ($labor['service_follow_up_notified'] ?? '') == '1' ? 'selected' : '' ?>>Yes
                            </option>
                            <option value="2"
                                <?= ($labor['service_follow_up_notified'] ?? '') == '2' ? 'selected' : '' ?>>No</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Place of Postnatal Follow-Up</label>
                        <input type="text" class="form-control autosave" data-field="place_postnatal_follow_up"
                            name="place_postnatal_follow_up"
                            value="<?= htmlspecialchars($labor['place_postnatal_follow_up'] ?? '') ?>">
                    </div>
                </div>

            </div>
        </div>

        <!-- ✅ JavaScript toggling logic -->
        <script>
        function toggleRprExtraFields() {
            const rprSelect = document.getElementById('rpr_result');
            const extraFields = document.getElementById('rprExtraFields');
            extraFields.style.display = (rprSelect.value === '2') ? 'flex' : 'none';
        }

        function toggleHivExtraFields() {
            const hivSelect = document.getElementById('hiv_testing');
            const extraFields = document.getElementById('hivExtraFields');
            extraFields.style.display = (hivSelect.value === '2') ? 'flex' : 'none';
        }

        document.addEventListener('DOMContentLoaded', () => {
            toggleRprExtraFields();
            toggleHivExtraFields();
        });
        </script>
        <!-- height and weight for the newborn -->



    </div>
    <div class="card mb-4">
        <div class="card-header d-flex align-items-center justify-content-between">
            <span>Information related to previous pregnancy</span>
        </div>
        <div class="card-body">
            <div class="row g-3">

                <!-- Previous Pregnancy-related Pathologies -->
                <div class="col-md-6">
                    <label class="form-label">Previous Pregnancy-related Pathologies</label>
                    <select class="form-control autosave" data-field="previous_pregnancy_pathologies"
                        name="previous_pregnancy_pathologies">
                        <option value="">-- Select --</option>
                        <option value="1"
                            <?= ($labor['previous_pregnancy_pathologies'] ?? '') == '1' ? 'selected' : '' ?>>Yes
                        </option>
                        <option value="2"
                            <?= ($labor['previous_pregnancy_pathologies'] ?? '') == '2' ? 'selected' : '' ?>>No</option>
                    </select>
                </div>

                <!-- History of Newborn Death -->
                <div class="col-md-6">
                    <label class="form-label">History of Newborn Death</label>
                    <select class="form-control autosave" data-field="history_newborn_death"
                        name="history_newborn_death">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['history_newborn_death'] ?? '') == '1' ? 'selected' : '' ?>>Yes
                        </option>
                        <option value="2" <?= ($labor['history_newborn_death'] ?? '') == '2' ? 'selected' : '' ?>>No
                        </option>
                    </select>
                </div>

                <!-- VIH and Syphilis Tests -->
                <div class="col-md-6">
                    <label class="form-label">VIH and Syphilis Tests During Pregnancy</label>
                    <select class="form-control autosave" data-field="vih_syphilis_tests" name="vih_syphilis_tests">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['vih_syphilis_tests'] ?? '') == '1' ? 'selected' : '' ?>>Yes
                        </option>
                        <option value="2" <?= ($labor['vih_syphilis_tests'] ?? '') == '2' ? 'selected' : '' ?>>No
                        </option>
                    </select>
                </div>

                <!-- Antenatal Consultations -->
                <div class="col-md-6">
                    <label class="form-label">4 Antenatal Consultations (last pregnancy)</label>
                    <select class="form-control autosave" data-field="antenatal_consultations"
                        name="antenatal_consultations">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['antenatal_consultations'] ?? '') == '1' ? 'selected' : '' ?>>Yes
                        </option>
                        <option value="2" <?= ($labor['antenatal_consultations'] ?? '') == '2' ? 'selected' : '' ?>>No
                        </option>
                    </select>
                </div>

                <!-- Late Postpartum Complications (Mother) -->
                <div class="col-md-6">
                    <label class="form-label">Late Postpartum Complications (Mother)</label>
                    <select class="form-control autosave" data-field="late_postpartum_mother"
                        name="late_postpartum_mother">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['late_postpartum_mother'] ?? '') == '1' ? 'selected' : '' ?>>Yes
                        </option>
                        <option value="2" <?= ($labor['late_postpartum_mother'] ?? '') == '2' ? 'selected' : '' ?>>No
                        </option>
                    </select>
                </div>

                <!-- Tetanus Vaccination -->
                <div class="col-md-6">
                    <label class="form-label">Tetanus Vaccination Up-to-date</label>
                    <select class="form-control autosave" data-field="tetanus_vaccination" name="tetanus_vaccination">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['tetanus_vaccination'] ?? '') == '1' ? 'selected' : '' ?>>Yes
                        </option>
                        <option value="2" <?= ($labor['tetanus_vaccination'] ?? '') == '2' ? 'selected' : '' ?>>No
                        </option>
                    </select>
                </div>

                <!-- Late Postpartum Complications (Newborn) -->
                <div class="col-md-6">
                    <label class="form-label">Late Postpartum Complications (Newborn)</label>
                    <select class="form-control autosave" data-field="late_postpartum_newborn"
                        name="late_postpartum_newborn">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['late_postpartum_newborn'] ?? '') == '1' ? 'selected' : '' ?>>Yes
                        </option>
                        <option value="2" <?= ($labor['late_postpartum_newborn'] ?? '') == '2' ? 'selected' : '' ?>>No
                        </option>
                    </select>
                </div>

                <!-- Family Planning Method -->
                <div class="col-md-6">
                    <label class="form-label">Family Planning Method Received</label>
                    <select id="family_planning_method" class="form-control autosave"
                        data-field="family_planning_method" name="family_planning_method">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['family_planning_method'] ?? '') == '1' ? 'selected' : '' ?>>Yes
                        </option>
                        <option value="2" <?= ($labor['family_planning_method'] ?? '') == '2' ? 'selected' : '' ?>>No
                        </option>
                    </select>
                </div>

                <!-- Type of Health Insurance -->
                <div class="col-md-6">
                    <!--  (<?= htmlspecialchars($data['insurance']) . ' : ' . htmlspecialchars($data['insurance_code']) ?>) -->
                    <label class="form-label">Type of Health Insurance</label>
                    <input type="text" class="form-control autosave" data-field="health_insurance_type"
                        name="health_insurance_type" value="<?= htmlspecialchars($data['insurance'] ?? '') ?>" readonly>
                </div>

                <!-- Specify Family Planning Method -->
                <div class="col-md-6" id="insurance_specify_container"
                    style="display: <?= ($labor['family_planning_method'] ?? '') == '1' ? 'block' : 'none' ?>;">
                    <label class="form-label">Specify</label>
                    <select id="which_method" class="form-control autosave" data-field="which_method">
                        <option value="">-- Select --</option>
                        <option value="1" <?= ($labor['which_method'] ?? '') == 'pills' ? 'selected' : '' ?>>Pills
                        </option>
                        <option value="2" <?= ($labor['which_method'] ?? '') == 'implants' ? 'selected' : '' ?>>Implants
                        </option>
                        <option value="3" <?= ($labor['which_method'] ?? '') == 'cycle beads' ? 'selected' : '' ?>>Cycle
                            beads</option>
                        <option value="4" <?= ($labor['which_method'] ?? '') == 'injectables' ? 'selected' : '' ?>>
                            Injectables</option>
                        <option value="5" <?= ($labor['which_method'] ?? '') == 'IUD' ? 'selected' : '' ?>>IUD</option>
                        <option value="6" <?= ($labor['which_method'] ?? '') == 'Natural Method' ? 'selected' : '' ?>>
                            Natural Method
                        </option>
                        <option value="7" <?= ($labor['which_method'] ?? '') == 'Condom' ? 'selected' : '' ?>>Condom
                        </option>
                        <option value="8" <?= ($labor['which_method'] ?? '') == 'CCV' ? 'selected' : '' ?>>CCV</option>
                        <option value="9" <?= ($labor['which_method'] ?? '') == 'LAM' ? 'selected' : '' ?>>LAM</option>
                        <option value="10" <?= ($labor['which_method'] ?? '') == 'others' ? 'selected' : '' ?>>Others
                        </option>
                    </select>
                </div>

                <!-- Infant Feeding Choice -->
                <div class="col-md-6">
                    <label class="form-label">Infant Feeding Choice</label>
                    <select id="infant_feeding_choice" class="form-control autosave" data-field="infant_feeding_choice"
                        name="infant_feeding_choice">
                        <option value="">-- Select --</option>
                        <option value="breastfeeding"
                            <?= ($labor['infant_feeding_choice'] ?? '') == 'breastfeeding' ? 'selected' : '' ?>>
                            Breastfeeding</option>
                        <option value="no" <?= ($labor['infant_feeding_choice'] ?? '') == 'no' ? 'selected' : '' ?>>No
                        </option>
                    </select>
                </div>

            </div>
        </div>

    </div>

    <div class="card-body">
        <div class="card mb-4">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span>Mother Postpartum care</span>
            </div>
            <div class="card-body">
                <div id="message-box" style="margin-bottom:10px;"></div>

                <table id="Table3">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Done on <span style="color: #ee3507ff;">*</span></th>
                            <th>Heart rate/pulse <span style="color: #ee3507ff;">*</span></th>
                            <th>Temperature <span style="color: #ee3507ff;">*</span></th>
                            <th style="width: 10%;">Breast <span style="color: #ee3507ff;">*</span></th>
                            <th>Respiratory Rate <span style="color: #ee3507ff;">*</span></th>
                            <th>Paleur Conjoctive <span style="color: #ee3507ff;">*</span></th>
                            <th>Pertes <span style="color: #ee3507ff;">*</span></th>
                            <th>Observation<span style="color: #ee3507ff;">*</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($postpartumRecords)): ?>
                        <?php foreach ($postpartumRecords as $index => $record): ?>
                        <tr>
                            <td>
                                <input type="number" class="form-control autosave" data-field="postpartum_no"
                                    value="<?= htmlspecialchars($record['postpartum_no'] ?? '') ?>" step="1" min="2" />
                            </td>
                            <td>
                                <input type="date" class="form-control autosave" data-field="postpartum_done_on"
                                    value="<?= htmlspecialchars($record['postpartum_done_on'] ?? '') ?>" />
                            </td>
                            <td>
                                <input type="text" class="form-control autosave" data-field="postpartum_heart_rate"
                                    value="<?= htmlspecialchars($record['postpartum_heart_rate'] ?? '') ?>" />
                            </td>
                            <td>
                                <input type="number" class="form-control autosave" data-field="postpartum_temperature"
                                    value="<?= htmlspecialchars($record['postpartum_temperature'] ?? '') ?>"
                                    step="any" />
                            </td>
                            <td>
                                <select id="nb_sex" class="form-control">
                                    <option value="">-- Select Sex --</option>
                                    <option value="colostrum">colostrum</option>
                                    <option value="no">no colostrum</option>

                                </select>
                            </td>
                            <td>
                                <input type="text" class="form-control autosave" data-field="postpartum_resp_rate"
                                    value="<?= htmlspecialchars($record['postpartum_resp_rate'] ?? '') ?>" />
                            </td>
                            <td>
                                <select id="nb_sex" class="form-control">
                                    <option value="">-- Select Sex --</option>
                                    <option value="yes">yes</option>
                                    <option value="no">no</option>

                                </select>
                            </td>
                            <td>
                                <input type="text" class="form-control autosave" data-field="postpartum_resp_rate"
                                    value="<?= htmlspecialchars($record['postpartum_resp_rate'] ?? '') ?>" />
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <tr>
                            <td>
                                <input type="number" class="form-control autosave" data-field="postpartum_no"
                                    value="<?= htmlspecialchars($labor['postpartum_no'] ?? '') ?>" step="1" min="2" />
                            </td>
                            <td>
                                <input type="date" class="form-control autosave" data-field="postpartum_done_on"
                                    value="<?= htmlspecialchars($labor['postpartum_done_on'] ?? '') ?>" />
                            </td>
                            <td>
                                <input type="text" class="form-control autosave" data-field="postpartum_heart_rate"
                                    value="<?= htmlspecialchars($labor['postpartum_heart_rate'] ?? '') ?>" />
                            </td>
                            <td>
                                <input type="number" class="form-control autosave" data-field="postpartum_temperature"
                                    value="<?= htmlspecialchars($labor['postpartum_temperature'] ?? '') ?>"
                                    step="any" />
                            </td>
                            <td>
                                <select id="nb_sex" class="form-control">
                                    <option value="">-- Select --</option>
                                    <option value="colostrum">colostrum</option>
                                    <option value="no">no colostrum</option>
                            </td>
                            </td>
                            <td>
                                <input type="text" class="form-control autosave" data-field="postpartum_resp_rate"
                                    value="<?= htmlspecialchars($labor['postpartum_resp_rate'] ?? '') ?>" />
                            </td>
                            <td>
                                <select id="nb_sex" class="form-control">
                                    <option value="">-- Select --</option>
                                    <option value="Yes">yes</option>
                                    <option value="no">no</option>
                            </td>
                            <td>
                                <input type="text" class="form-control autosave" data-field="postpartum_paleur"
                                    value="<?= htmlspecialchars($labor['postpartum_paleur'] ?? '') ?>" />
                            </td>

                            <td>
                                <input type="text" class="form-control autosave" data-field="postpartum_observation"
                                    value="<?= htmlspecialchars($labor['postpartum_observation'] ?? '') ?>" />
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                <button class="add-row-btn" onclick="addRow('Table3')">Add Row-2</button>
            </div>
        </div>
        <div class="card-body">
            <div class="card mb-4">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span>Newborn Postnatal Care</span>
                </div>
                <div class="card-body">
                    <div id="alertBox"></div>
                    <table id="Table4" class="table table-bordered">
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Done on <span style="color:red">*</span></th>
                                <th>FC <span style="color:red; size:20px;">*</span></th>
                                <th>Temperature <span style="color:red">*</span></th>
                                <th>Respiration Rate <span style="color:red">*</span></th>
                                <th>Conjunctive/Muqueuse <span style="color:red">*</span></th>
                                <th>Ombilic <span style="color:red">*</span></th>
                                <th>Observation <span style="color:red">*</span></th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                    <button class="add-row-btn btn btn-primary mt-2">Add Row-3</button>
                </div>

            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const familyPlanningSelect = document.getElementById('family_planning_method');
        const specifyContainer = document.getElementById('insurance_specify_container');

        function toggleSpecify() {
            if (familyPlanningSelect.value === '1') {
                specifyContainer.style.display = 'block';
            } else {
                specifyContainer.style.display = 'none';
            }
        }

        familyPlanningSelect.addEventListener('change', toggleSpecify);

        // Initial toggle on page load
        toggleSpecify();
    });
    </script>
    <script>
    $(document).ready(function() {
        $('#nb_state').on('change', function() {
            var stateValue = $(this).val();

            if (stateValue == '2') { // Stillborn selected
                $('#conditionAtBirthContainer').show();
                $('#deathWithin30MinContainer').show();

                // Make both required
                $('#condition_at_birth').prop('required', true);
                $('#death_within_30min').prop('required', true);
            } else {
                $('#conditionAtBirthContainer').hide();
                $('#deathWithin30MinContainer').hide();

                // Remove required when hidden
                $('#condition_at_birth').prop('required', false);
                $('#death_within_30min').prop('required', false);
            }
        });
    });
    </script>

</body>


</html>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const patientIdInput = document.getElementById('patient_id');
    const patientId = patientIdInput ? patientIdInput.value : null;
    const tableBody = document.querySelector('#providerTable tbody');
    const addRowBtn = document.querySelector('.add-row-btn');

    if (!patientId || !tableBody || !addRowBtn) return;

    // ---------- Load Providers ----------
    async function loadProviders() {
        tableBody.innerHTML = '';
        try {
            const res = await fetch(`../labour-guide/fetch-providers.php?patient_id=${patientId}`);
            const providers = await res.json();
            providers.forEach(provider => addRow(provider));
        } catch (err) {
            console.error('Failed to load providers', err);
            // alert('Failed to load providers. See console for details.');
        }
    }

    // ---------- Add a Row ----------
    function addRow(provider = null) {
        const newRow = document.createElement('tr');
        newRow.dataset.id = provider?.id || '';

        const nextNo = tableBody.querySelectorAll('tr').length + 1;

        newRow.innerHTML = `
      <td><input type="number" class="form-control" data-field="provider_no" value="${provider?.provider_no || nextNo}" readonly /></td>
      <td><input type="text" class="form-control" data-field="provider_name" value="${provider?.provider_name || ''}" /></td>
      <td><input type="text" class="form-control" data-field="provider_title" value="${provider?.provider_title || ''}" /></td>
      <td>
        <button type="button" class="btn btn-sm btn-success save-row">Save</button>
        <button type="button" class="btn btn-sm btn-danger delete-row">Delete</button>
      </td>
    `;
        tableBody.appendChild(newRow);
    }

    // ---------- Save or Update ----------
    async function saveRow(row) {
        const saveBtn = row.querySelector('.save-row');
        saveBtn.disabled = true;

        const id = row.dataset.id;
        const payload = {
            patient_id: patientId,
            action: 'save',
            data: {
                provider_no: row.querySelector('[data-field="provider_no"]').value,
                provider_name: row.querySelector('[data-field="provider_name"]').value.trim(),
                provider_title: row.querySelector('[data-field="provider_title"]').value.trim()
            }
        };
        if (id) payload.id = id;

        try {
            const res = await fetch('../labour-guide/save-provider-data.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(payload)
            });
            let data = await res.json(); if (data.ok && data.data) data = data.data;
            if (data.status === 'success' && data.id) {
                row.dataset.id = data.id;
                alert('Saved successfully!');
            } else {
                alert('Save failed. Check console for details.');
                console.error(data);
            }
        } catch (err) {
            console.error('Save failed', err);
            alert('Save failed. See console.');
        } finally {
            saveBtn.disabled = false;
        }
    }

    // ---------- Delete ----------
    async function deleteRow(row) {
        const id = row.dataset.id;
        if (!id) {
            row.remove();
            return;
        }
        if (!confirm('Are you sure you want to delete this provider?')) return;

        const deleteBtn = row.querySelector('.delete-row');
        deleteBtn.disabled = true;

        try {
            const res = await fetch('../labour-guide/save-provider-data.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'delete',
                    id
                })
            });
            let data = await res.json(); if (data.ok && data.data) data = data.data;
            if (data.status === 'success') {
                row.remove();
            } else {
                alert('Delete failed. See console.');
                console.error(data);
            }
        } catch (err) {
            console.error('Delete failed', err);
            alert('Delete failed. See console.');
        } finally {
            deleteBtn.disabled = false;
        }
    }

    // ---------- Event Delegation ----------
    tableBody.addEventListener('click', e => {
        const row = e.target.closest('tr');
        if (!row) return;

        if (e.target.classList.contains('save-row')) saveRow(row);
        if (e.target.classList.contains('delete-row')) deleteRow(row);
    });

    // ---------- Add Row Button ----------
    addRowBtn.addEventListener('click', () => addRow());

    // ---------- Initial Load ----------
    loadProviders();
});
</script>
<!-- save postpartum -->
<script>
function showMessage(msg, type = 'info', duration = 5000) {
    const box = document.getElementById('message-box');
    if (!box) return;

    const alertDiv = document.createElement('div');
    alertDiv.textContent = msg;
    alertDiv.className = `alert alert-${type}`;
    box.appendChild(alertDiv);

    setTimeout(() => {
        alertDiv.remove();
    }, duration);
}

document.addEventListener('DOMContentLoaded', () => {
    const patientId = document.getElementById('patient_id')?.value;
    const table = document.getElementById('Table3');
    const tableBody = table.querySelector('tbody');
    const addRowBtn = table.parentElement.querySelector('.add-row-btn');

    if (!patientId || !table || !tableBody || !addRowBtn) return;

    // ---------- Load Postpartum Records ----------
    async function loadPostpartum() {
        tableBody.innerHTML = '';
        try {
            const res = await fetch(`../labour-guide/fetch-postpartum.php?patient_id=${patientId}`);
            const records = await res.json();
            records.forEach(record => addRow(record));
        } catch (err) {
            console.error('Failed to load postpartum records:', err);
            alert('Could not load postpartum data.');
        }
    }

    // ---------- Add New Row ----------
    function addRow(record = null) {
        const newRow = document.createElement('tr');
        newRow.dataset.id = record?.id || '';

        const nextNo = tableBody.querySelectorAll('tr').length + 1;

        newRow.innerHTML = `
      <td><input type="number" class="form-control" data-field="postpartum_no" value="${record?.postpartum_no || nextNo}" readonly></td>
      <td><input type="date" class="form-control" data-field="done_on" value="${record?.done_on || ''}"></td>
      <td><input type="text" class="form-control" data-field="heart_rate" value="${record?.heart_rate || ''}"></td>
      <td><input type="number" class="form-control" data-field="temperature" value="${record?.temperature || ''}" step="any"></td>
      <td>
        <select class="form-control" data-field="breast">
          <option value="">-- Select --</option>
          <option value="1" ${record?.breast == 1 ? 'selected' : ''}>colostrum</option>
          <option value="2" ${record?.breast == 2 ? 'selected' : ''}>no colostrum</option>
        </select>
      </td>
      <td><input type="text" class="form-control" data-field="respiratory_rate" value="${record?.respiratory_rate || ''}"></td>
      <td>
        <select class="form-control" data-field="paleur_conjoctive">
          <option value="">-- Select --</option>
          <option value="1" ${record?.paleur_conjoctive == 1 ? 'selected' : ''}>yes</option>
          <option value="2" ${record?.paleur_conjoctive == 0 ? 'selected' : ''}>no</option>
        </select>
      </td>
      <td><input type="text" class="form-control" data-field="pertes" value="${record?.pertes || ''}"></td>
      <td><input type="text" class="form-control" data-field="obervation" value="${record?.obervation || ''}"></td>
      <td>
        <button type="button" class="btn btn-sm btn-success save-row">Save</button>
        <button type="button" class="btn btn-sm btn-danger delete-row">Delete</button>
      </td>
    `;
        tableBody.appendChild(newRow);
    }

    // ---------- Save or Update a Row ----------
    async function saveRow(row) {
        const saveBtn = row.querySelector('.save-row');
        saveBtn.disabled = true;

        const id = row.dataset.id;
        const data = {};

        // Collect all inputs/selects dynamically
        row.querySelectorAll('[data-field]').forEach(input => {
            data[input.dataset.field] = input.value.trim();
        });

        const payload = {
            action: 'save',
            patient_id: patientId,
            data
        };
        if (id) payload.id = id;

        try {
            const res = await fetch('../labour-guide/save-postpartum.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(payload)
            });
            const result = await res.json();

            if (result.status === 'success') {
                if (result.id) row.dataset.id = result.id;
                showMessage('Record saved successfully!', 'success');
            } else {
                console.error('Save failed:', result); // for developers
                // Show friendly message to users
                const userMsg = result.message ? result.message :
                    'Failed to save the record. Please try again.';
                showMessage(userMsg, 'danger');
            }
        } catch (err) {
            console.error('Save error:', err); // for developers
            showMessage(
                'There was a problem saving the record. Please check your internet connection or try again.',
                'danger');
        } finally {
            saveBtn.disabled = false;
        }

    }

    // ---------- Delete a Row ----------
    async function deleteRow(row) {
        const id = row.dataset.id;
        if (!id) {
            row.remove();
            return;
        }
        if (!confirm('Are you sure you want to delete this record?')) return;

        const deleteBtn = row.querySelector('.delete-row');
        deleteBtn.disabled = true;

        try {
            const res = await fetch('../labour-guide/save-postpartum.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'delete',
                    id
                })
            });
            const result = await res.json();

            if (result.status === 'success') {
                row.remove();
            } else {
                alert('Failed to delete.');
                console.error(result);
            }
        } catch (err) {
            console.error('Delete error:', err);
            alert('Delete failed. Check console.');
        } finally {
            deleteBtn.disabled = false;
        }
    }

    // ---------- Event Delegation ----------
    tableBody.addEventListener('click', e => {
        const row = e.target.closest('tr');
        if (!row) return;

        if (e.target.classList.contains('save-row')) saveRow(row);
        if (e.target.classList.contains('delete-row')) deleteRow(row);
    });

    // ---------- Add Row Button ----------
    addRowBtn.addEventListener('click', () => addRow());

    // ---------- Initial Load ----------
    loadPostpartum();
});
</script>
<!-- save baby postnatal -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    const patientId = document.getElementById('patient_id')?.value;
    const table = document.getElementById('Table4');
    const tableBody = table?.querySelector('tbody');
    const addRowBtn = table?.parentElement.querySelector('.add-row-btn');
    const alertBox = document.getElementById('alertBox');

    if (!patientId || !table || !tableBody || !addRowBtn) return;

    // ---------- Helper: Show Alert ----------
    function showAlert(message, type = 'info') {
        alertBox.innerHTML = `
        <div class="alert alert-${type} alert-dismissible fade show" role="alert">
          ${message}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>`;
    }

    // ---------- Load Postnatal Records ----------
    async function loadPostnatal() {
        tableBody.innerHTML = '';
        try {
            const res = await fetch(`../labour-guide/fetch-postnatal.php?patient_id=${patientId}`);
            const records = await res.json();

            if (!Array.isArray(records)) {
                showAlert('Unexpected data format from server.', 'danger');
                console.error(records);
                return;
            }

            records.forEach((record, index) => addRow(record, index + 1));
            renumberRows();
        } catch (err) {
            console.error('Failed to load postnatal records:', err);
            showAlert('Could not load postnatal data.', 'danger');
        }
    }

    // ---------- Add New Row ----------
    function addRow(record = null, number = null) {
        const newRow = document.createElement('tr');
        newRow.dataset.id = record?.id || '';

        const rowNumber = number || tableBody.querySelectorAll('tr').length + 1;
        let doneOn = record?.done_on || '';
        if (doneOn && doneOn.includes(' ')) doneOn = doneOn.split(' ')[0];

        newRow.innerHTML = `
        <td class="row-number">${rowNumber}</td>
        <td><input type="date" class="form-control" data-field="done_on" value="${doneOn}"></td>
        <td class="col-fc"><input type="number" class="form-control" data-field="fc" value="${record?.fc || ''}"></td> 
        <td><input type="number" class="form-control" data-field="temperature" value="${record?.temperature || ''}" step="any"></td>
        <td><input type="number" class="form-control" data-field="respiration_rate" value="${record?.respiration_rate || ''}"></td>
        <td><input type="text" class="form-control" data-field="conjuctive_muqueuse" value="${record?.conjuctive_muqueuse || ''}"></td>
        <td><input type="text" class="form-control" data-field="ombilic" value="${record?.ombilic || ''}"></td>
        <td><input type="text" class="form-control" data-field="obserrvation" value="${record?.obserrvation || ''}"></td>
        <td>
          <button type="button" class="btn btn-sm btn-success save-row">Save</button>
          <button type="button" class="btn btn-sm btn-danger delete-row">Delete</button>
        </td>
      `;
        tableBody.appendChild(newRow);
    }

    // ---------- Renumber Rows ----------
    function renumberRows() {
        [...tableBody.querySelectorAll('tr')].forEach((row, i) => {
            row.querySelector('.row-number').textContent = i + 1;
        });
    }

    // ---------- Save or Update ----------
    async function saveRow(row) {
        const saveBtn = row.querySelector('.save-row');
        saveBtn.disabled = true;

        const id = row.dataset.id;
        const data = {};
        row.querySelectorAll('[data-field]').forEach(input => {
            data[input.dataset.field] = input.value.trim();
        });

        const payload = {
            action: 'save',
            patient_id: patientId,
            data
        };
        if (id) payload.id = id;

        try {
            const res = await fetch('../labour-guide/save-postnatal.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(payload)
            });
            const result = await res.json();

            if (result.status === 'success') {
                if (result.id) row.dataset.id = result.id;
                showAlert(result.message || 'Saved successfully!', 'success');
            } else {
                showAlert(result.message || 'Failed to save.', 'danger');
                console.error('Server Error:', result);
            }
        } catch (err) {
            console.error('Save error:', err);
            showAlert('Save failed. Check console.', 'danger');
        } finally {
            saveBtn.disabled = false;
        }
    }

    // ---------- Delete ----------
    async function deleteRow(row) {
        const id = row.dataset.id;
        if (!id) {
            row.remove();
            renumberRows();
            return;
        }
        if (!confirm('Are you sure you want to delete this record?')) return;

        const deleteBtn = row.querySelector('.delete-row');
        deleteBtn.disabled = true;

        try {
            const res = await fetch('../labour-guide/save-postnatal.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'delete',
                    id
                })
            });
            const result = await res.json();

            if (result.status === 'success') {
                row.remove();
                renumberRows();
                showAlert(result.message || 'Deleted successfully!', 'success');
            } else {
                showAlert(result.message || 'Failed to delete.', 'danger');
                console.error(result);
            }
        } catch (err) {
            console.error('Delete error:', err);
            showAlert('Delete failed. Check console.', 'danger');
        } finally {
            deleteBtn.disabled = false;
        }
    }

    // ---------- Events ----------
    tableBody.addEventListener('click', e => {
        const row = e.target.closest('tr');
        if (!row) return;
        if (e.target.classList.contains('save-row')) saveRow(row);
        if (e.target.classList.contains('delete-row')) deleteRow(row);
    });

    addRowBtn.addEventListener('click', () => {
        addRow();
        renumberRows();
    });

    // ---------- Initial Load ----------
    loadPostnatal();
});
</script>