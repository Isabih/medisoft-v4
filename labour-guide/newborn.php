<?php
// mothers-details.php
error_reporting(1 | 0);
ini_set('display_errors', '1');

$db = (new Database())->connect();
$rows = $db->query("SELECT * FROM maternity ORDER BY id DESC LIMIT 55")->fetchAll();

$labor = $db->prepare("SELECT * FROM maternity WHERE patient_id = :pid ORDER BY id DESC LIMIT 1");
$labor->execute([':pid' => $patient_id]);
$labor = $labor->fetch(PDO::FETCH_ASSOC);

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
      <table id="newbornTable" class="table table-bordered">
        <thead>
          <tr>
            <th>No.</th>
            <th>Names</th>
            <th>Sex</th>
            <th>State of the newborn</th>
            <th>Height (cm)</th>
            <th>Weight (kg)</th>
          </tr>
        </thead>
        <tbody id="newbornTableBody">
          <?php if (!empty($newborns)): ?>
            <?php foreach ($newborns as $nb): ?>
              <tr>
                <td><?= htmlspecialchars($nb['newborn_no']) ?></td>
                <td><?= htmlspecialchars($nb['newborn_names']) ?></td>
                <td><?= htmlspecialchars($nb['newborn_sex']) ?></td>
                <td><?= htmlspecialchars($nb['newborn_state']) ?></td>
                <td><?= htmlspecialchars($nb['newborn_height_cm']) ?></td>
                <td><?= htmlspecialchars($nb['newborn_weight_kg']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>

      <button id="showNewbornFormBtn" class="btn btn-primary btn-sm mt-2">Add Row</button>
      <input type="hidden" id="patient_id" value="<?= htmlspecialchars($patient_id ?? '') ?>">


      <!-- Hidden input to store JSON data -->
      <input type="hidden" id="newborn_json" name="newborn_json"
        value='<?= htmlspecialchars(json_encode($newborns)) ?>'>

      <!-- Newborn Add/Edit Form (hidden initially) -->
      <!-- ==================== NEWBORN RECORD FORM ==================== -->
      <div id="newbornAddForm" class="card mt-4" style="display:none;">
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
          <h5 class="mb-0" id="formTitle">Add Newborn Record</h5>
        </div>

        <div class="card-body">
          <form id="newbornForm">
            <div class="row g-3">

              <!-- 1. Delivery Info -->
              <div class="col-12">
                <h6 class="text-primary border-bottom pb-1">Delivery Information</h6>
              </div>

              <div class="col-md-4">
                <label for="delivery_time" class="form-label">Date and Time of Delivery</label>
                <input type="datetime-local" id="delivery_time" class="form-control">
              </div>

              <div class="col-md-4">
                <label for="patient_name" class="form-label">Mother / Patient Name</label>
                <input type="text" id="patient_name" class="form-control" placeholder="Enter mother name">
              </div>

              <div class="col-md-2">
                <label for="nb_no" class="form-label">Newborn No.</label>
                <input type="number" id="nb_no" class="form-control" min="0" step="1">
              </div>

              <div class="col-md-2">
                <label for="nb_names" class="form-label">Newborn Name</label>
                <input type="text" id="nb_names" class="form-control" placeholder="Enter newborn name">
              </div>

              <!-- 2. Basic Info -->
              <div class="col-12 mt-3">
                <h6 class="text-primary border-bottom pb-1">Basic Information</h6>
              </div>

              <div class="col-md-2">
                <label for="nb_sex" class="form-label">Sex</label>
                <select id="nb_sex" class="form-control">
                  <option value="">-- Select --</option>
                  <option value="male">Male</option>
                  <option value="female">Female</option>
                  <option value="other">Other</option>
                  <option value="unknown">Unknown</option>
                </select>
              </div>

              <div class="col-md-2">
                <label for="nb_state" class="form-label">State at Birth</label>
                <select id="nb_state" class="form-control">
                  <option value="">-- Select --</option>
                  <option value="alive">Alive</option>
                  <option value="stillborn">Stillborn</option>
                  <option value="unknown">Unknown</option>
                </select>
              </div>

              <!-- Conditional Fields for Stillborn -->
              <div class="col-md-3" id="conditionAtBirthContainer" style="display:none;">
                <label for="condition_at_birth" class="form-label">Condition at Birth</label>
                <select id="condition_at_birth" class="form-control">
                  <option value="">-- Select --</option>
                  <option value="fresh">Fresh</option>
                  <option value="macerated">Macerated</option>
                </select>
              </div>

              <div class="col-md-4" id="deathWithin30MinContainer" style="display:none;">
                <label for="death_within_30min" class="form-label">Death at birth of live newborn within 30
                  minutes</label>
                <select id="death_within_30min" class="form-control">
                  <option value="">-- Select --</option>
                  <option value="no">No</option>
                  <option value="yes">Yes</option>
                </select>
              </div>

              <!-- 3. Physical Measurements -->
              <div class="col-12 mt-3">
                <h6 class="text-primary border-bottom pb-1">Physical Measurements</h6>
              </div>

              <div class="col-md-2">
                <label for="nb_height" class="form-label">Height (cm)</label>
                <input type="number" id="nb_height" class="form-control" step="0.1" min="0">
              </div>

              <div class="col-md-2">
                <label for="nb_weight" class="form-label">Weight (kg)</label>
                <input type="number" id="nb_weight" class="form-control" step="0.1" min="0">
              </div>

              <div class="col-md-2">
                <label for="nb_birth_weight" class="form-label">Birth Weight (g)</label>
                <input type="number" id="nb_birth_weight" class="form-control" step="1" min="0">
              </div>

              <div class="col-md-2">
                <label for="nb_head_circumference" class="form-label">Head Circumference (cm)</label>
                <input type="number" id="nb_head_circumference" class="form-control" step="0.1" min="0">
              </div>

              <!-- 4. Apgar Scores -->
              <div class="col-12 mt-3">
                <h6 class="text-primary border-bottom pb-1">Apgar Scores</h6>
              </div>

              <div class="col-md-2">
                <label for="apgar_1" class="form-label">1 min</label>
                <input type="number" id="apgar_1" class="form-control" min="0" max="10">
              </div>

              <div class="col-md-2">
                <label for="apgar_5" class="form-label">5 mins</label>
                <input type="number" id="apgar_5" class="form-control" min="0" max="10">
              </div>

              <div class="col-md-2">
                <label for="apgar_10" class="form-label">10 mins</label>
                <input type="number" id="apgar_10" class="form-control" min="0" max="10">
              </div>

              <!-- 5. Outcomes & Care -->
              <div class="col-12 mt-3">
                <h6 class="text-primary border-bottom pb-1">Outcomes & Care</h6>
              </div>

              <div class="col-md-3">
                <label for="outcome_live" class="form-label">Outcome of a Live Newborn</label>
                <select id="outcome_live" class="form-control">
                  <option value="">-- Select --</option>
                  <option value="healthy">Healthy</option>
                  <option value="complication">With Complications</option>
                  <option value="referred">Referred</option>
                </select>
              </div>

              <div class="col-md-3">
                <label for="cry_birth" class="form-label">Cried at Birth</label>
                <select id="cry_birth" class="form-control">
                  <option value="">-- Select --</option>
                  <option value="yes">Yes</option>
                  <option value="no">No</option>
                </select>
              </div>

              <div class="col-md-3">
                <label for="resuscitation" class="form-label">Resuscitation Actions Taken</label>
                <select id="resuscitation" class="form-control">
                  <option value="">-- Select --</option>
                  <option value="yes">Yes</option>
                  <option value="no">No</option>
                </select>
              </div>

              <div class="col-md-3">
                <label for="resuscitated" class="form-label">Resuscitated & Cried within 5 mins</label>
                <select id="resuscitated" class="form-control">
                  <option value="">-- Select --</option>
                  <option value="yes">Yes</option>
                  <option value="no">No</option>
                </select>
              </div>

              <!-- 6. Post-delivery Care -->
              <div class="col-12 mt-3">
                <h6 class="text-primary border-bottom pb-1">Post-delivery Care</h6>
              </div>

              <div class="col-md-3">
                <label for="congenital_malformations" class="form-label">Congenital Malformations</label>
                <select id="congenital_malformations" class="form-control">
                  <option value="">-- Select --</option>
                  <option value="yes">Yes</option>
                  <option value="no">No</option>
                </select>
              </div>

              <div class="col-md-6" id="congenitalSpecifyContainer" style="display:none;">
                <label for="congenital_specify" class="form-label">Specify Malformations</label>
                <textarea id="congenital_specify" class="form-control" rows="2"
                  placeholder="Describe the malformations"></textarea>
              </div>

              <script>
                document.addEventListener('DOMContentLoaded', function () {
                  const congenitalSelect = document.getElementById('congenital_malformations');
                  const specifyContainer = document.getElementById('congenitalSpecifyContainer');

                  congenitalSelect.addEventListener('change', function () {
                    if (this.value === 'yes') {
                      specifyContainer.style.display = 'block';
                    } else {
                      specifyContainer.style.display = 'none';
                    }
                  });
                });
              </script>


              <div class="col-md-3">
                <label for="cleft" class="form-label">Cleft Palate / Lip</label>
                <select id="cleft" class="form-control">
                  <option value="">-- Select --</option>
                  <option value="yes">Yes</option>
                  <option value="no">No</option>
                </select>
              </div>

              <div class="col-md-3">
                <label for="breastfed" class="form-label">Breastfed within 1 Hour</label>
                <select id="breastfed" class="form-control">
                  <option value="">-- Select --</option>
                  <option value="yes">Yes</option>
                  <option value="no">No</option>
                </select>
              </div>

              <div class="col-md-3">
                <label for="vitamin_k" class="form-label">Administered Vitamin K after delivery</label>
                <select id="vitamin_k" class="form-control">
                  <option value="">-- Select --</option>
                  <option value="yes">Yes</option>
                  <option value="no">No</option>
                </select>
              </div>

              <div class="col-md-3">
                <label for="observation" class="form-label">Placed under observation for 24 hours</label>
                <select id="observation" class="form-control">
                  <option value="">-- Select --</option>
                  <option value="yes">Yes</option>
                  <option value="no">No</option>
                </select>
              </div>
              <div class="col-md-3">
                <label for="cry" class="form-label">Cry at birth</label>
                <select id="cry" class="form-control">
                  <option value="">-- Select --</option>
                  <option value="yes">Yes</option>
                  <option value="no">No</option>
                </select>
              </div>

            </div>

            <!-- ACTION BUTTONS -->
            <div class="mt-4 text-end">
              <button type="button" id="saveNewbornRecordBtn" class="btn btn-success btn-sm px-3">
                <i class="bi bi-save"></i> Save Record
              </button>
              <button type="button" id="cancelNewbornFormBtn" class="btn btn-secondary btn-sm px-3">
                <i class="bi bi-x-circle"></i> Cancel
              </button>
            </div>
          </form>
        </div>
      </div>




    </div>

    <script>
      document.addEventListener('DOMContentLoaded', () => {
        // ---------- Storage namespace ----------
        const patientId = document.getElementById('patient_id')?.value || 'unknown';
        const STORAGE_KEY = (pid) => `newborns::${pid}`;

        const getNewborns = () => {
          try { return JSON.parse(localStorage.getItem(STORAGE_KEY(patientId))) || []; }
          catch { return []; }
        };
        const setNewborns = (arr) => {
          localStorage.setItem(STORAGE_KEY(patientId), JSON.stringify(arr || []));
        };

        // ---------- DOM refs ----------
        const showBtn = document.getElementById('showNewbornFormBtn');
        const cancelBtn = document.getElementById('cancelNewbornFormBtn');
        const formDiv = document.getElementById('newbornAddForm');
        const saveBtn = document.getElementById('saveNewbornRecordBtn');
        const tableBody = document.getElementById('newbornTableBody');
        const formTitle = document.getElementById('formTitle');
        const seedInput = document.getElementById('newborn_json'); // PHP seed

        // form fields
        const f = {
          nb_no: document.getElementById('nb_no'),
          nb_names: document.getElementById('nb_names'),
          nb_sex: document.getElementById('nb_sex'),
          nb_state: document.getElementById('nb_state'),
          nb_height: document.getElementById('nb_height'),
          nb_weight: document.getElementById('nb_weight'),
          // optional/extra fields (kept for completeness; stored but not shown in table)
          delivery_time: document.getElementById('delivery_time'),
          patient_name: document.getElementById('patient_name'),
          nb_birth_weight: document.getElementById('nb_birth_weight'),
          nb_head_circumference: document.getElementById('nb_head_circumference'),
          apgar_1: document.getElementById('apgar_1'),
          apgar_5: document.getElementById('apgar_5'),
          apgar_10: document.getElementById('apgar_10'),
          outcome_live: document.getElementById('outcome_live'),
          cry_birth: document.getElementById('cry_birth'),
          resuscitation: document.getElementById('resuscitation'),
          resuscitated: document.getElementById('resuscitated'),
          congenital_malformations: document.getElementById('congenital_malformations'),
          congenital_specify: document.getElementById('congenital_specify'),
          cleft: document.getElementById('cleft'),
          breastfed: document.getElementById('breastfed'),
          vitamin_k: document.getElementById('vitamin_k'),
          observation: document.getElementById('observation'),
          cry: document.getElementById('cry'),
          condition_at_birth: document.getElementById('condition_at_birth'),
          death_within_30min: document.getElementById('death_within_30min')
        };

        // conditional sections already present in your markup
        const conditionContainer = document.getElementById('conditionAtBirthContainer');
        const deathContainer = document.getElementById('deathWithin30MinContainer');
        const congenitalSelect = document.getElementById('congenital_malformations');
        const congenitalSpecifyContainer = document.getElementById('congenitalSpecifyContainer');

        // ---------- helpers ----------
        let editIndex = null;

        const clearForm = () => {
          Object.values(f).forEach(el => { if (el) el.value = ''; });
          // reset select defaults (optional)
          ['nb_sex', 'nb_state', 'outcome_live', 'cry_birth', 'resuscitation', 'resuscitated', 'congenital_malformations',
            'cleft', 'breastfed', 'vitamin_k', 'observation', 'cry', 'death_within_30min', 'condition_at_birth'
          ].forEach(k => { if (f[k]) f[k].value = ''; });

          // hide conditional blocks
          if (conditionContainer) conditionContainer.style.display = 'none';
          if (deathContainer) deathContainer.style.display = 'none';
          if (congenitalSpecifyContainer) congenitalSpecifyContainer.style.display = 'none';
        };

        const fillForm = (r) => {
          f.nb_no.value = r.newborn_no ?? '';
          f.nb_names.value = r.newborn_names ?? '';
          f.nb_sex.value = r.newborn_sex ?? '';
          f.nb_state.value = r.newborn_state ?? '';
          f.nb_height.value = r.newborn_height_cm ?? '';
          f.nb_weight.value = r.newborn_weight_kg ?? '';

          // extra fields
          if (f.delivery_time) f.delivery_time.value = r.delivery_time ?? '';
          if (f.patient_name) f.patient_name.value = r.patient_name ?? '';
          if (f.nb_birth_weight) f.nb_birth_weight.value = r.nb_birth_weight ?? '';
          if (f.nb_head_circumference) f.nb_head_circumference.value = r.nb_head_circumference ?? '';
          if (f.apgar_1) f.apgar_1.value = r.apgar_1 ?? '';
          if (f.apgar_5) f.apgar_5.value = r.apgar_5 ?? '';
          if (f.apgar_10) f.apgar_10.value = r.apgar_10 ?? '';
          if (f.outcome_live) f.outcome_live.value = r.outcome_live ?? '';
          if (f.cry_birth) f.cry_birth.value = r.cry_birth ?? '';
          if (f.resuscitation) f.resuscitation.value = r.resuscitation ?? '';
          if (f.resuscitated) f.resuscitated.value = r.resuscitated ?? '';
          if (f.congenital_malformations) f.congenital_malformations.value = r.congenital_malformations ?? '';
          if (f.congenital_specify) f.congenital_specify.value = r.congenital_specify ?? '';
          if (f.cleft) f.cleft.value = r.cleft ?? '';
          if (f.breastfed) f.breastfed.value = r.breastfed ?? '';
          if (f.vitamin_k) f.vitamin_k.value = r.vitamin_k ?? '';
          if (f.observation) f.observation.value = r.observation ?? '';
          if (f.cry) f.cry.value = r.cry ?? '';
          if (f.condition_at_birth) f.condition_at_birth.value = r.condition_at_birth ?? '';
          if (f.death_within_30min) f.death_within_30min.value = r.death_within_30min ?? '';

          // show/hide stillborn specifics
          toggleStillborn();
          // show/hide congenital specify
          toggleCongenitalSpecify();
        };

        const toRecord = () => {
          return {
            // table columns
            newborn_no: (f.nb_no.value || '').trim(),
            newborn_names: (f.nb_names.value || '').trim(),
            newborn_sex: f.nb_sex.value || '',
            newborn_state: f.nb_state.value || '',
            newborn_height_cm: (f.nb_height.value || '').trim(),
            newborn_weight_kg: (f.nb_weight.value || '').trim(),
            // extra fields
            delivery_time: f.delivery_time?.value || '',
            patient_name: f.patient_name?.value || '',
            nb_birth_weight: f.nb_birth_weight?.value || '',
            nb_head_circumference: f.nb_head_circumference?.value || '',
            apgar_1: f.apgar_1?.value || '',
            apgar_5: f.apgar_5?.value || '',
            apgar_10: f.apgar_10?.value || '',
            outcome_live: f.outcome_live?.value || '',
            cry_birth: f.cry_birth?.value || '',
            resuscitation: f.resuscitation?.value || '',
            resuscitated: f.resuscitated?.value || '',
            congenital_malformations: f.congenital_malformations?.value || '',
            congenital_specify: f.congenital_specify?.value || '',
            cleft: f.cleft?.value || '',
            breastfed: f.breastfed?.value || '',
            vitamin_k: f.vitamin_k?.value || '',
            observation: f.observation?.value || '',
            cry: f.cry?.value || '',
            condition_at_birth: f.condition_at_birth?.value || '',
            death_within_30min: f.death_within_30min?.value || ''
          };
        };

        const rowHtml = (r) => `
    <td>${r.newborn_no || ''}</td>
    <td>${r.newborn_names || ''}</td>
    <td>${r.newborn_sex || ''}</td>
    <td>${r.newborn_state || ''}</td>
    <td>${r.newborn_height_cm || ''}</td>
    <td>${r.newborn_weight_kg || ''}</td>
  `;

        const renderTable = () => {
          const data = getNewborns();
          tableBody.innerHTML = '';
          data.forEach((rec, i) => {
            const tr = document.createElement('tr');
            tr.innerHTML = rowHtml(rec);
            // click to edit
            tr.addEventListener('click', () => {
              editIndex = i;
              formTitle.textContent = 'Edit Newborn Record';
              fillForm(rec);
              formDiv.style.display = 'block';
              showBtn.style.display = 'none';
            });
            tableBody.appendChild(tr);
          });
        };

        // ---------- seed from PHP once if LS empty ----------
        (function seedFromPhpIfEmpty() {
          const existing = getNewborns();
          if (existing.length) return;
          try {
            const phpData = seedInput?.value ? JSON.parse(seedInput.value) : [];
            if (Array.isArray(phpData) && phpData.length) {
              setNewborns(phpData);
            }
          } catch (_) { /* ignore */ }
        })();

        // ---------- UI: show/cancel form ----------
        showBtn.addEventListener('click', () => {
          formTitle.textContent = 'Add Newborn Record';
          editIndex = null;
          clearForm();
          formDiv.style.display = 'block';
          showBtn.style.display = 'none';
        });

        cancelBtn.addEventListener('click', () => {
          formDiv.style.display = 'none';
          showBtn.style.display = 'inline-block';
          editIndex = null;
        });

        // ---------- Save (add or update) ----------
        saveBtn.addEventListener('click', () => {
          const rec = toRecord();
          const data = getNewborns();

          if (editIndex !== null) {
            data[editIndex] = rec;
          } else {
            data.push(rec);
          }

          setNewborns(data);
          renderTable();

          // keep hidden input in sync only if you still need it server-side later
          if (seedInput) {
            seedInput.value = JSON.stringify(data);
            seedInput.dispatchEvent(new Event('change'));
          }

          clearForm();
          formDiv.style.display = 'none';
          showBtn.style.display = 'inline-block';
          editIndex = null;
        });

        // ---------- conditionals ----------
        function toggleStillborn() {
          if (!f.nb_state) return;
          const isStillborn = f.nb_state.value === 'stillborn';
          if (conditionContainer) conditionContainer.style.display = isStillborn ? 'block' : 'none';
          if (deathContainer) deathContainer.style.display = isStillborn ? 'block' : 'none';
          if (!isStillborn) {
            if (f.condition_at_birth) f.condition_at_birth.value = '';
            if (f.death_within_30min) f.death_within_30min.value = '';
          }
        }
        function toggleCongenitalSpecify() {
          if (!congenitalSelect || !congenitalSpecifyContainer) return;
          const show = congenitalSelect.value === 'yes';
          congenitalSpecifyContainer.style.display = show ? 'block' : 'none';
          if (!show && f.congenital_specify) f.congenital_specify.value = '';
        }

        if (f.nb_state) f.nb_state.addEventListener('change', toggleStillborn);
        if (congenitalSelect) congenitalSelect.addEventListener('change', toggleCongenitalSpecify);

        // ---------- initial render ----------
        renderTable();
        toggleStillborn();
        toggleCongenitalSpecify();
      });
    </script>


  </div>
  <div class="card mb-4">
    <div class="card-header d-flex align-items-center justify-content-between">
      <span>Delivery Provider Team Details</span>
    </div>
    <div class="card-body">
      <table id="Table2">
        <thead>
          <tr>
            <th>No.</th>
            <th>Provider Name</th>
            <th>Provider Title</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($labor['providers']) && is_array($labor['providers'])): ?>
            <?php foreach ($labor['providers'] as $provider): ?>
              <tr>
                <td>
                  <input type="number" class="form-control autosave" data-field="provider_no"
                    value="<?= htmlspecialchars($labor['provider_no'] ?? '') ?>" step="1" min="0" />
                </td>
                <td>
                  <input type="text" class="form-control autosave" data-field="provider_name"
                    value="<?= htmlspecialchars($labor['provider_name'] ?? '') ?>" />
                </td>
                <td>
                  <input type="text" class="form-control autosave" data-field="provider_title"
                    value="<?= htmlspecialchars($labor['provider_title'] ?? '') ?>" />
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td>
                <input type="number" class="form-control autosave" data-field="provider_no"
                  value="<?= htmlspecialchars($labor['provider_no'] ?? '') ?>" step="1" min="0" />
              </td>
              <td>
                <input type="text" class="form-control autosave" data-field="provider_name"
                  value="<?= htmlspecialchars($labor['provider_name'] ?? '') ?>" />
              </td>
              <td>
                <input type="text" class="form-control autosave" data-field="provider_title"
                  value="<?= htmlspecialchars($labor['provider_title'] ?? '') ?>" />
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
      <button class="add-row-btn" onclick="addRow('Table2')">Add Row</button>
    </div>
  </div>
  <div class="card mb-4">
    <div class="card-header d-flex align-items-center justify-content-between">
      <span>Syphilis and HIV Information</span>
    </div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">RPR Result</label>
          <select class="form-control autosave" id="rpr_result" data-field="rpr_result" name="rpr_result"
            onchange="toggleRprExtraFields()">
            <option value="">-- Select --</option>
            <option value="negative" <?= (isset($labor['rpr_result']) && $labor['rpr_result'] === 'negative') ? 'selected' : '' ?>>Negative</option>
            <option value="positive" <?= (isset($labor['rpr_result']) && $labor['rpr_result'] === 'positive') ? 'selected' : '' ?>>Positive</option>
          </select>
        </div>

        <!-- Wrap extra fields inside a row to align properly -->
        <div id="rprExtraFields" class="row g-3 mt-2"
          style="display: <?= (isset($labor['rpr_result']) && $labor['rpr_result'] === 'positive') ? 'flex' : 'none' ?>;">

          <div class="col-md-6">
            <label class="form-label">Mother’s TRACNET</label>
            <input type="text" class="form-control autosave" name="mothers_tracnet"
              value="<?= htmlspecialchars($labor['mothers_tracnet'] ?? '') ?>" />
          </div>

          <div class="col-md-6">
            <label class="form-label">ARV initiated during labor?</label>
            <select class="form-control autosave" name="arv_initiated_during_labor">
              <option value="">-- Select --</option>
              <option value="yes" <?= (isset($labor['arv_initiated_during_labor']) && $labor['arv_initiated_during_labor'] === 'yes') ? 'selected' : '' ?>>Yes</option>
              <option value="no" <?= (isset($labor['arv_initiated_during_labor']) && $labor['arv_initiated_during_labor'] === 'no') ? 'selected' : '' ?>>No</option>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">TDF/ABC+3TC/DTG (SD) During Labor</label>
            <input type="text" class="form-control autosave" name="tdf_abc_3tc_dtg"
              value="<?= htmlspecialchars($labor['tdf_abc_3tc_dtg'] ?? '') ?>" />
          </div>

          <div class="col-md-6">
            <label class="form-label">ARV Initiation Date</label>
            <input type="date" class="form-control autosave" name="arv_initiation_date"
              value="<?= htmlspecialchars($labor['arv_initiation_date'] ?? '') ?>" />
          </div>
        </div>

        <script>
          function toggleRprExtraFields() {
            const rprSelect = document.getElementById('rpr_result');
            const extraFieldsDiv = document.getElementById('rprExtraFields');
            if (rprSelect.value === 'positive') {
              extraFieldsDiv.style.display = 'flex'; // use flex for proper Bootstrap alignment
            } else {
              extraFieldsDiv.style.display = 'none';
            }
          }

          // Ensure correct visibility on page load
          document.addEventListener('DOMContentLoaded', toggleRprExtraFields);
        </script>


        <!-- <div class="col-md-6">
          <label class="form-label">HIV Testing During Labor</label>
          <select class="form-control autosave" id="hiv_testing" data-field="hiv_testing" name="hiv_testing"
            onchange="toggleHivExtraFields()">
            <option value="">-- Select --</option>
            <option value="negative" <?= (isset($labor['hiv_testing']) && $labor['hiv_testing'] === 'negative') ? 'selected' : '' ?>>Negative</option>
            <option value="positive" <?= (isset($labor['hiv_testing']) && $labor['hiv_testing'] === 'positive') ? 'selected' : '' ?>>Positive</option>
          </select>
        </div> -->

        <div class="col-md-6">
          <label class="form-label">HIV Testing During Labor</label>
          <select class="form-control autosave" id="hiv_testing" data-field="hiv_testing" name="hiv_testing"
            onchange="toggleHivExtraFields()">
            <option value="">-- Select --</option>
            <option value="negative" <?= (isset($labor['hiv_testing']) && $labor['hiv_testing'] === 'negative') ? 'selected' : '' ?>>Negative</option>
            <option value="positive" <?= (isset($labor['hiv_testing']) && $labor['hiv_testing'] === 'positive') ? 'selected' : '' ?>>Positive</option>
          </select>
        </div>

        <div id="hivExtraFields"
          style="display: <?= (isset($labor['hiv_testing']) && $labor['hiv_testing'] === 'positive') ? 'block' : 'none' ?>; margin-top:15px;">
          <!-- <div class="col-md-6 mb-3">
    <label class="form-label">Newborn exposed to HIV</label>
    <input type="text" class="form-control autosave" name="newborn_exposed_to_hiv" value="<?= htmlspecialchars($labor['newborn_exposed_to_hiv'] ?? '') ?>" />
  </div> -->

          <div class="col-md-6 mb-3">
            <label class="form-label">AZT+NVP syrup</label>
            <input type="text" class="form-control autosave" name="azt_nvp_syrup"
              value="<?= htmlspecialchars($labor['azt_nvp_syrup'] ?? '') ?>" />
          </div>

          <div class="col-md-6 mb-3">
            <label class="form-label">Service of follow up notified</label>
            <select class="form-control autosave" name="service_follow_up_notified">
              <option value="">-- Select --</option>
              <option value="yes" <?= (isset($labor['service_follow_up_notified']) && $labor['service_follow_up_notified'] === 'yes') ? 'selected' : '' ?>>Yes</option>
              <option value="no" <?= (isset($labor['service_follow_up_notified']) && $labor['service_follow_up_notified'] === 'no') ? 'selected' : '' ?>>No</option>
            </select>
          </div>

          <div class="col-md-6 mb-3">
            <label class="form-label">Place of Postnatal follow up</label>
            <input type="text" class="form-control autosave" name="place_postnatal_follow_up"
              value="<?= htmlspecialchars($labor['place_postnatal_follow_up'] ?? '') ?>" />
          </div>
        </div>

        <script>
          function toggleHivExtraFields() {
            const hivSelect = document.getElementById('hiv_testing');
            const extraFieldsDiv = document.getElementById('hivExtraFields');
            extraFieldsDiv.style.display = hivSelect.value === 'positive' ? 'block' : 'none';
          }

          document.addEventListener('DOMContentLoaded', () => {
            toggleHivExtraFields();
          });
        </script>


        <div class="col-md-6">
          <label class="form-label">Mother's TRACNET</label>
          <input type="text" class="form-control autosave" data-field="mothers_tracnet" name="mothers_tracnet"
            value="<?= htmlspecialchars($labor['mothers_tracnet'] ?? '') ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Information Related to Previous Pregnancy</label>
          <select class="form-control autosave" data-field="previous_pregnancy_info" name="previous_pregnancy_info">
            <option value="">-- Select --</option>
            <option value="yes" <?= (isset($labor['previous_pregnancy_info']) && $labor['previous_pregnancy_info'] === 'yes') ? 'selected' : '' ?>>Yes</option>
            <option value="no" <?= (isset($labor['previous_pregnancy_info']) && $labor['previous_pregnancy_info'] === 'no') ? 'selected' : '' ?>>No</option>
          </select>


        </div>
        <div class="col-md-6">
          <label class="form-label">Previous Pregnancy-related Pathologies</label>
          <select class="form-control autosave" data-field="previous_pregnancy_pathologies"
            name="previous_pregnancy_pathologies">
            <option value="">-- Select --</option>
            <option value="yes" <?= (isset($labor['previous_pregnancy_pathologies']) && $labor['previous_pregnancy_pathologies'] === 'yes') ? 'selected' : '' ?>>Yes</option>
            <option value="no" <?= (isset($labor['previous_pregnancy_pathologies']) && $labor['previous_pregnancy_pathologies'] === 'no') ? 'selected' : '' ?>>No</option>
          </select>

        </div>
        <div class="col-md-6">
          <label class="form-label">History of Newborn Death</label>
          <select class="form-control autosave" data-field="history_newborn_death" name="history_newborn_death">
            <option value="">-- Select --</option>
            <option value="yes" <?= (isset($labor['history_newborn_death']) && $labor['history_newborn_death'] === 'yes') ? 'selected' : '' ?>>Yes</option>
            <option value="no" <?= (isset($labor['history_newborn_death']) && $labor['history_newborn_death'] === 'no') ? 'selected' : '' ?>>No</option>
          </select>

        </div>
        <div class="col-md-6">
          <label class="form-label">VDRL and Syphilis Tests During Pregnancy</label>
          <select class="form-control autosave" data-field="vdrl_syphilis_tests" name="vdrl_syphilis_tests">
            <option value="">-- Select --</option>
            <option value="yes" <?= (isset($labor['vdrl_syphilis_tests']) && $labor['vdrl_syphilis_tests'] === 'yes') ? 'selected' : '' ?>>Yes</option>
            <option value="no" <?= (isset($labor['vdrl_syphilis_tests']) && $labor['vdrl_syphilis_tests'] === 'no') ? 'selected' : '' ?>>No</option>
          </select>

        </div>
        <div class="col-md-6">
          <label class="form-label">4 Antenatal Consultations (last pregnancy)</label>
          <select class="form-control autosave" data-field="antenatal_consultations" name="antenatal_consultations">
            <option value="">-- Select --</option>
            <option value="yes" <?= (isset($labor['antenatal_consultations']) && $labor['antenatal_consultations'] === 'yes') ? 'selected' : '' ?>>Yes</option>
            <option value="no" <?= (isset($labor['antenatal_consultations']) && $labor['antenatal_consultations'] === 'no') ? 'selected' : '' ?>>No</option>
          </select>

        </div>
        <div class="col-md-6">
          <label class="form-label">Late Postpartum Complications (Mother)</label>
          <select class="form-control autosave" data-field="late_postpartum_mother" name="late_postpartum_mother">
            <option value="">-- Select --</option>
            <option value="yes" <?= (isset($labor['late_postpartum_mother']) && $labor['late_postpartum_mother'] === 'yes') ? 'selected' : '' ?>>Yes</option>
            <option value="no" <?= (isset($labor['late_postpartum_mother']) && $labor['late_postpartum_mother'] === 'no') ? 'selected' : '' ?>>No</option>
          </select>

        </div>
        <div class="col-md-6">
          <label class="form-label">Tetanus Vaccination Up-to-date</label>
          <select class="form-control autosave" data-field="tetanus_vaccination" name="tetanus_vaccination">
            <option value="">-- Select --</option>
            <option value="yes" <?= (isset($labor['tetanus_vaccination']) && $labor['tetanus_vaccination'] === 'yes') ? 'selected' : '' ?>>Yes</option>
            <option value="no" <?= (isset($labor['tetanus_vaccination']) && $labor['tetanus_vaccination'] === 'no') ? 'selected' : '' ?>>No</option>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Late Postpartum Complications (Newborn)</label>
          <select class="form-control autosave" data-field="late_postpartum_mother" name="late_postpartum_mother">
            <option value="">-- Select --</option>
            <option value="yes" <?= (isset($labor['late_postpartum_newborn']) && $labor['late_postpartum_newborn'] === 'yes') ? 'selected' : '' ?>>Yes</option>
            <option value="no" <?= (isset($labor['late_postpartum_newborn']) && $labor['late_postpartum_newborn'] === 'no') ? 'selected' : '' ?>>No</option>
          </select>

        </div>
        <div class="col-md-6">
          <label class="form-label">Family Planning Method Received</label>
          <select id="family_planning_method" class="form-control autosave" data-field="family_planning_method"
            name="family_planning_method">
            <option value="">-- Select --</option>
            <option value="yes" <?= (isset($labor['family_planning_method']) && $labor['family_planning_method'] === 'yes') ? 'selected' : '' ?>>Yes</option>
            <option value="no" <?= (isset($labor['family_planning_method']) && $labor['family_planning_method'] === 'no') ? 'selected' : '' ?>>No</option>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Type of Health Insurance</label>
          <input type="text" class="form-control autosave" data-field="health_insurance_type"
            name="health_insurance_type" value="<?= htmlspecialchars($labor['health_insurance_type'] ?? '') ?>">
        </div>
        <div class="col-md-6" id="insurance_specify_container"
          style="display: <?= (isset($labor['family_planning_method']) && $labor['family_planning_method'] === 'yes') ? 'block' : 'none' ?>;">
          <label class="form-label">Specify</label>
          <select id="which_method" class="form-control autosave" data-field="which_method">
							<option value="">-- Select --</option>
							<option value="pills" <?= ($labor['which_method'] ?? '') === 'pills' ? 'selected' : '' ?>>Pills
							</option>
							<option value="implants" <?= ($labor['which_method'] ?? '') === 'implants' ? 'selected' : '' ?>>Implants</option>
							<option value="cycle beads" <?= ($labor['which_method'] ?? '') === 'cycle beads' ? 'selected' : '' ?>>Cycle beads</option>
							<option value="injectables" <?= ($labor['which_method'] ?? '') === 'injectables' ? 'selected' : '' ?>>Injectables</option>
							<option value="IUD" <?= ($labor['which_method'] ?? '') === 'IUD' ? 'selected' : '' ?>>IUD
							</option>
							<option value="natural method" <?= ($labor['which_method'] ?? '') === 'Natural Method' ? 'selected' : '' ?>>Natural Method</option>
							<option value="Condom" <?= ($labor['which_method'] ?? '') === 'Condom' ? 'selected' : '' ?>>
								Condom</option>
							<option value="CCV" <?= ($labor['which_method'] ?? '') === 'CCV' ? 'selected' : '' ?>>CCV
							</option>
							<option value="LAM" <?= ($labor['which_method'] ?? '') === 'LAM' ? 'selected' : '' ?>>LAM
							</option>
							<option value="others" <?= ($labor['which_method'] ?? '') === 'others' ? 'selected' : '' ?>>
								Others</option>
						</select>
          <!-- <input type="text" class="form-control autosave" data-field="insurance_specify" name="insurance_specify"
            value="<?= htmlspecialchars($labor['insurance_specify'] ?? '') ?>"> -->
        </div>
        <div class="col-md-6">
          <label class="form-label">Infant Feeding Choice</label>
          <select id="infant_feeding_choice" class="form-control autosave" data-field="infant_feeding_choice"
            name="infant_feeding_choice">
            <option value="">-- Select --</option>
            <option value="breastfeeding" <?= (isset($labor['infant_feeding_choice']) && $labor['infant_feeding_choice'] === 'breastfeeding') ? 'selected' : '' ?>>Breastfeeding</option>
            <option value="no" <?= (isset($labor['infant_feeding_choice']) && $labor['infant_feeding_choice'] === 'no') ? 'selected' : '' ?>>No</option>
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
        <table id="Table3">
          <thead>
            <tr>
              <th>No.</th>
              <th>Done on</th>
              <th>Heart rate/pulse</th>
              <th>Temperature</th>
              <th>Breast</th>
              <th>Respiratory Rate</th>
              <th>Paleur Conjoctive</th>
              <th>Pertes</th>
              <th>Observation</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($postpartumRecords)): ?>
              <?php foreach ($postpartumRecords as $index => $record): ?>
                <tr>
                  <td>
                    <input type="number" class="form-control autosave" data-field="postpartum_no"
                      value="<?= htmlspecialchars($record['postpartum_no'] ?? '') ?>" step="1" min="0" />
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
                      value="<?= htmlspecialchars($record['postpartum_temperature'] ?? '') ?>" step="any" />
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
                    value="<?= htmlspecialchars($labor['postpartum_no'] ?? '') ?>" step="1" min="0" />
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
                    value="<?= htmlspecialchars($labor['postpartum_temperature'] ?? '') ?>" step="any" />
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
        <button class="add-row-btn" onclick="addRow('Table3')">Add Row</button>
      </div>
    </div>
    <div class="card-body">
      <div class="card mb-4">
        <div class="card-header d-flex align-items-center justify-content-between">
          <span>Postnatal care</span>
        </div>
        <div class="card-body">
          <table id="Table4">
            <thead>
              <tr>
                <th>No.</th>
                <th>Done on</th>
                <th>FC</th>
                <th>Temperature</th>
                <th>Respiration Rate</th>
                <th>Conjunctive/Muqueuse</th>
                <th>Ombilic</th>
                <th>Observation</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!empty($postnatalRecords)): ?>
                <?php foreach ($postnatalRecords as $index => $record): ?>
                  <tr>
                    <td>
                      <input type="number" class="form-control autosave" data-field="postnatal_no"
                        value="<?= htmlspecialchars($record['postnatal_no'] ?? '') ?>" step="1" min="0" />
                    </td>
                    <td>
                      <input type="date" class="form-control autosave" data-field="postnatal_done_on"
                        value="<?= htmlspecialchars($record['postnatal_done_on'] ?? '') ?>" />
                    </td>
                    <td>
                      <input type="text" class="form-control autosave" data-field="postnatal_fc"
                        value="<?= htmlspecialchars($record['postnatal_fc'] ?? '') ?>" />
                    </td>
                    <td>
                      <input type="number" class="form-control autosave" data-field="postnatal_temperature"
                        value="<?= htmlspecialchars($record['postnatal_temperature'] ?? '') ?>" step="any" />
                    </td>
                    <td>
                      <input type="text" class="form-control autosave" data-field="postnatal_resp_rate"
                        value="<?= htmlspecialchars($record['postnatal_resp_rate'] ?? '') ?>" />
                    </td>
                    <td>
                      <input type="text" class="form-control autosave" data-field="postnatal_conjunctive"
                        value="<?= htmlspecialchars($record['postnatal_conjunctive'] ?? '') ?>" />
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td>
                    <input type="number" class="form-control autosave" data-field="postnatal_no"
                      value="<?= htmlspecialchars($labor['postnatal_no'] ?? '') ?>" step="1" min="0" />
                  </td>
                  <td>
                    <input type="date" class="form-control autosave" data-field="postnatal_done_on"
                      value="<?= htmlspecialchars($labor['postnatal_done_on'] ?? '') ?>" />
                  </td>
                  <td>
                    <input type="text" class="form-control autosave" data-field="postnatal_fc"
                      value="<?= htmlspecialchars($labor['postnatal_fc'] ?? '') ?>" />
                  </td>
                  <td>
                    <input type="number" class="form-control autosave" data-field="postnatal_temperature"
                      value="<?= htmlspecialchars($labor['postnatal_temperature'] ?? '') ?>" step="any" />
                  </td>
                  <td>
                    <input type="text" class="form-control autosave" data-field="postnatal_resp_rate"
                      value="<?= htmlspecialchars($labor['postnatal_resp_rate'] ?? '') ?>" />
                  </td>
                  <td>
                    <input type="text" class="form-control autosave" data-field="postnatal_conjunctive"
                      value="<?= htmlspecialchars($labor['postnatal_conjunctive'] ?? '') ?>" />
                  </td>
                  <td>
                    <input type="text" class="form-control autosave" data-field="postnatal_conjunctive"
                      value="<?= htmlspecialchars($labor['ambilic'] ?? '') ?>" />
                  </td>
                  <td>
                    <input type="text" class="form-control autosave" data-field="postnatal_conjunctive"
                      value="<?= htmlspecialchars($labor['observation'] ?? '') ?>" />
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
          <button class="add-row-btn" onclick="addRow('Table4')">Add Row</button>
        </div>
      </div>
    </div>
  </div>
  <script>
    function addRow(tableId) {
      const table = document.getElementById(tableId).getElementsByTagName('tbody')[0];
      const newRow = table.rows[0].cloneNode(true);

      // Clear inputs/selects in the cloned row
      newRow.querySelectorAll('input, select, textarea').forEach(el => {
        if (el.tagName.toLowerCase() === 'select') {
          el.selectedIndex = 0;
        } else {
          el.value = '';
        }
      });

      table.appendChild(newRow);

      // Attach event listeners to new inputs/selects
      newRow.querySelectorAll('input[data-field], select[data-field], textarea[data-field]').forEach(input => {
        input.addEventListener('input', () => saveFormData());
      });
    }

    // Attach event listeners on existing inputs/selects on page load
    document.querySelectorAll('input[data-field], select[data-field], textarea[data-field]').forEach(input => {
      input.addEventListener('input', () => saveFormData());
    });

    function saveFormData() {
      const data = {};

      // Collect all inputs/selects with data-field attribute
      document.querySelectorAll('input[data-field], select[data-field], textarea[data-field]').forEach(input => {
        const tableRow = input.closest('tr');
        const table = input.closest('table');

        if (table && tableRow && table.id) {
          const rowIndex = Array.from(table.tBodies[0].rows).indexOf(tableRow);

          if (!data[table.id]) data[table.id] = [];
          if (!data[table.id][rowIndex]) data[table.id][rowIndex] = {};
          data[table.id][rowIndex][input.getAttribute('data-field')] = input.value;
        } else {
          // Standalone fields
          data[input.getAttribute('data-field')] = input.value;
        }
      });

      localStorage.setItem('maternity_form_data', JSON.stringify(data));
      console.log('Data saved:', data);
    }

    window.onload = () => {
      const savedData = localStorage.getItem('maternity_form_data');
      if (savedData) {
        const data = JSON.parse(savedData);

        Object.keys(data).forEach(key => {
          if (document.getElementById(key)) {
            // It's a table with multiple rows
            const table = document.getElementById(key);
            const tbody = table.tBodies[0];

            // Clear all rows except the first
            while (tbody.rows.length > 1) tbody.deleteRow(1);

            data[key].forEach((rowData, idx) => {
              let row;
              if (idx === 0) {
                row = tbody.rows[0];
              } else {
                row = tbody.rows[0].cloneNode(true);
                tbody.appendChild(row);
                // Attach event listeners for new row inputs/selects
                row.querySelectorAll('input[data-field], select[data-field], textarea[data-field]').forEach(input => {
                  input.addEventListener('input', () => saveFormData());
                });
              }

              Object.entries(rowData).forEach(([field, value]) => {
                const input = row.querySelector(`[data-field="${field}"]`);
                if (input) {
                  if (input.tagName.toLowerCase() === 'select') {
                    input.value = value;
                  } else {
                    input.value = value;
                  }
                }
              });
            });
          } else {
            // Standalone fields outside tables
            const input = document.querySelector(`[data-field="${key}"]`);
            if (input) input.value = data[key];
          }
        });
      }
    };
  </script>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const familyPlanningSelect = document.getElementById('family_planning_method');
      const specifyContainer = document.getElementById('insurance_specify_container');

      function toggleSpecify() {
        if (familyPlanningSelect.value === 'yes') {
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
</body>


</html>