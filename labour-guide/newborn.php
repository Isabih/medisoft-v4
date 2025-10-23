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
    <div class="card-body">
      <table id="Table">
        <thead>
          <tr>
            <th>No.</th>
            <th>Names</th>
            <th>Sex</th>
            <th>State of the newborn</th>
            <th>Height(cm)</th>
            <th>Weight(kg)</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $stmt = $pdo->prepare("SELECT newborn_no, newborn_names, newborn_sex, newborn_state, newborn_height_cm, newborn_weight_kg 
                           FROM maternity 
                           WHERE patient_id = :patient_id
                           ORDER BY newborn_no ASC");
          $stmt->execute(['patient_id' => $patient_id]);

          // Fetch all newborns as an associative array
          $newborns = $stmt->fetchAll(PDO::FETCH_ASSOC);
          ?>
          <?php if (!empty($newborns) && is_array($newborns)): ?>
            <?php foreach ($newborns as $newborn): ?>
              <tr>
                <td>
                  <input type="number" class="form-control autosave" data-field="newborn_no" step="1" min="0"
                    value="<?= htmlspecialchars($newborn['newborn_no'] ?? '') ?>" />
                </td>
                <td>
                  <input type="text" class="form-control autosave" data-field="newborn_names"
                    value="<?= htmlspecialchars($newborn['newborn_names'] ?? '') ?>" />
                </td>
                <td>
                  <select class="form-control autosave" data-field="newborn_sex">
                    <option value="">-- Select Sex --</option>
                    <option value="male" <?= (isset($newborn['newborn_sex']) && $newborn['newborn_sex'] === 'male') ? 'selected' : '' ?>>Male</option>
                    <option value="female" <?= (isset($newborn['newborn_sex']) && $newborn['newborn_sex'] === 'female') ? 'selected' : '' ?>>Female</option>
                    <option value="other" <?= (isset($newborn['newborn_sex']) && $newborn['newborn_sex'] === 'other') ? 'selected' : '' ?>>Other</option>
                    <option value="unknown" <?= (isset($newborn['newborn_sex']) && $newborn['newborn_sex'] === 'unknown') ? 'selected' : '' ?>>Unknown</option>
                  </select>
                </td>
                <td>
                  <select class="form-control autosave" data-field="newborn_state">
                    <option value="">-- Select State --</option>
                    <option value="alive" <?= (isset($newborn['newborn_state']) && $newborn['newborn_state'] === 'alive') ? 'selected' : '' ?>>Alive</option>
                    <option value="deceased" <?= (isset($newborn['newborn_state']) && $newborn['newborn_state'] === 'deceased') ? 'selected' : '' ?>>Deceased</option>
                    <option value="unknown" <?= (isset($newborn['newborn_state']) && $newborn['newborn_state'] === 'unknown') ? 'selected' : '' ?>>Unknown</option>
                  </select>
                </td>
                <td>
                  <input type="number" step="0.1" min="0" class="form-control autosave" data-field="newborn_height_cm"
                    value="<?= htmlspecialchars($newborn['newborn_height_cm'] ?? '') ?>" />
                </td>
                <td>
                  <input type="number" step="0.1" min="0" class="form-control autosave" data-field="newborn_weight_kg"
                    value="<?= htmlspecialchars($newborn['newborn_weight_kg'] ?? '') ?>" />
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td>
                <input type="number" class="form-control autosave" data-field="newborn_no" step="1" min="0"
                  value="<?= htmlspecialchars($labor['newborn_no'] ?? '') ?>" />
              </td>
              <td><input type="text" class="form-control autosave" data-field="newborn_names" /></td>
              <td>
                <select class="form-control autosave" data-field="newborn_sex">
                  <option value="">-- Select Sex --</option>
                  <option value="male">Male</option>
                  <option value="female">Female</option>
                  <option value="other">Other</option>
                  <option value="unknown">Unknown</option>
                </select>
              </td>
              <td>
                <select class="form-control autosave" data-field="newborn_state">
                  <option value="">-- Select State --</option>
                  <option value="alive">Alive</option>
                  <option value="deceased">Deceased</option>
                  <option value="unknown">Unknown</option>
                </select>
              </td>
              <td><input type="number" step="0.1" min="0" class="form-control autosave" data-field="newborn_height_cm" />
              </td>
              <td><input type="number" step="0.1" min="0" class="form-control autosave" data-field="newborn_weight_kg" />
              </td>
            </tr>
          <?php endif; ?>
        </tbody>


      </table>
      <button class="add-row-btn" onclick="addRow('Table')">Add Row</button>
    </div>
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
          <select class="form-control autosave" data-field="rpr_result" name="rpr_result">
            <option value="">-- Select --</option>
            <option value="negative" <?= (isset($labor['rpr_result']) && $labor['rpr_result'] === 'negative') ? 'selected' : '' ?>>Negative</option>
            <option value="positive" <?= (isset($labor['rpr_result']) && $labor['rpr_result'] === 'positive') ? 'selected' : '' ?>>Positive</option>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">HIV Testing During Labor</label>
          <select class="form-control autosave" data-field="hiv_testing" name="hiv_testing">
            <option value="">-- Select --</option>
            <option value="negative" <?= (isset($labor['hiv_testing']) && $labor['hiv_testing'] === 'negative') ? 'selected' : '' ?>>Negative</option>
            <option value="positive" <?= (isset($labor['hiv_testing']) && $labor['hiv_testing'] === 'positive') ? 'selected' : '' ?>>Positive</option>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Mother's TRACNET</label>
          <input type="text" class="form-control autosave" data-field="mothers_tracnet" name="mothers_tracnet"
            value="<?= htmlspecialchars($labor['mothers_tracnet'] ?? '') ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Information Related to Previous Pregnancy</label>
          <input type="text" class="form-control autosave" data-field="previous_pregnancy_info"
            name="previous_pregnancy_info" value="<?= htmlspecialchars($labor['previous_pregnancy_info'] ?? '') ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Previous Pregnancy-related Pathologies</label>
          <input type="text" class="form-control autosave" data-field="previous_pregnancy_pathologies"
            name="previous_pregnancy_pathologies"
            value="<?= htmlspecialchars($labor['previous_pregnancy_pathologies'] ?? '') ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">History of Newborn Death</label>
          <input type="text" class="form-control autosave" data-field="history_newborn_death"
            name="history_newborn_death" value="<?= htmlspecialchars($labor['history_newborn_death'] ?? '') ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">VDRL and Syphilis Tests During Pregnancy</label>
          <input type="text" class="form-control autosave" data-field="vdrl_syphilis_tests" name="vdrl_syphilis_tests"
            value="<?= htmlspecialchars($labor['vdrl_syphilis_tests'] ?? '') ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Antenatal Consultations (last pregnancy)</label>
          <input type="text" class="form-control autosave" data-field="antenatal_consultations"
            name="antenatal_consultations" value="<?= htmlspecialchars($labor['antenatal_consultations'] ?? '') ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Late Postpartum Complications (Mother)</label>
          <input type="text" class="form-control autosave" data-field="late_postpartum_mother"
            name="late_postpartum_mother" value="<?= htmlspecialchars($labor['late_postpartum_mother'] ?? '') ?>">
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
          <input type="text" class="form-control autosave" data-field="late_postpartum_newborn"
            name="late_postpartum_newborn" value="<?= htmlspecialchars($labor['late_postpartum_newborn'] ?? '') ?>">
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
          <input type="text" class="form-control autosave" data-field="insurance_specify" name="insurance_specify"
            value="<?= htmlspecialchars($labor['insurance_specify'] ?? '') ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Infant Feeding Choice</label>
          <input type="text" class="form-control autosave" data-field="infant_feeding_choice"
            name="infant_feeding_choice" value="<?= htmlspecialchars($labor['infant_feeding_choice'] ?? '') ?>">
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
                    <input type="text" class="form-control autosave" data-field="postpartum_breast"
                      value="<?= htmlspecialchars($record['postpartum_breast'] ?? '') ?>" />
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
                    <input type="text" class="form-control autosave" data-field="postpartum_breast"
                      value="<?= htmlspecialchars($labor['postpartum_breast'] ?? '') ?>" />
                  </td>
                  <td>
                    <input type="text" class="form-control autosave" data-field="postpartum_resp_rate"
                      value="<?= htmlspecialchars($labor['postpartum_resp_rate'] ?? '') ?>" />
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
                <th>Conjunctive/Mucosa</th>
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