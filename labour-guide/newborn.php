<?php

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
          <tr>
            <td><input type="number" class="form-control" data-field="newborn_no"></td>
            <td><input type="text" class="form-control" data-field="newborn_names"></td>
            <td><input type="text" class="form-control" data-field="newborn_sex"></td>
            <td><input type="text" class="form-control" data-field="newborn_state"></td>
            <td><input type="text" class="form-control" data-field="newborn_height_cm"></td>
            <td><input type="text" class="form-control" data-field="newborn_weight_kg"></td>
          </tr>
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
          <tr>
            <td><input type="number" class="form-control" data-field="provider_no"></td>
            <td><input type="text" class="form-control" data-field="provider_name"></td>
            <td><input type="text" class="form-control" data-field="provider_title"></td>
          </tr>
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
          <input type="text" class="form-control" name="RPR" data-field="rpr_result">
        </div>

        <div class="col-md-6">
          <label class="form-label">HIV Testing During Labor</label>
          <input type="text" class="form-control" name="HIV" data-field="hiv_testing">
        </div>

        <div class="col-md-6">
          <label class="form-label">Mother's TRACNET</label>
          <input type="text" class="form-control" name="tracent" data-field="mothers_tracnet">
        </div>

        <div class="col-md-6">
          <label class="form-label">Information Related to Previous Pregnancy</label>
          <input type="text" class="form-control" name="previous_pregnancy" data-field="previous_pregnancy_info">
        </div>

        <div class="col-md-6">
          <label class="form-label">Previous Pregnancy-related Pathologies</label>
          <input type="text" class="form-control" name="previous_related" data-field="previous_pregnancy_pathologies">
        </div>

        <div class="col-md-6">
          <label class="form-label">History of Newborn Death</label>
          <input type="text" class="form-control" name="newborn_death" data-field="history_newborn_death">
        </div>

        <div class="col-md-6">
          <label class="form-label">VDRL and Syphilis Tests During Pregnancy</label>
          <input type="text" class="form-control" name="syphilis" data-field="vdrl_syphilis_tests">
        </div>

        <div class="col-md-6">
          <label class="form-label">Antenatal Consultations (last pregnancy)</label>
          <input type="text" class="form-control" name="consultations" data-field="antenatal_consultations">
        </div>

        <div class="col-md-6">
          <label class="form-label">Late Postpartum Complications (Mother)</label>
          <input type="text" class="form-control" name="postpartum" data-field="late_postpartum_mother">
        </div>

        <div class="col-md-6">
          <label class="form-label">Tetanus Vaccination Up-to-date</label>
          <input type="text" class="form-control" name="vaccination" data-field="tetanus_vaccination">
        </div>

        <div class="col-md-6">
          <label class="form-label">Late Postpartum Complications (Newborn)</label>
          <input type="text" class="form-control" name="postpartum_complications" data-field="late_postpartum_newborn">
        </div>

        <div class="col-md-6">
          <label class="form-label">Family Planning Method Received</label>
          <input type="text" class="form-control" name="family_planning" data-field="family_planning_method">
        </div>

        <div class="col-md-6">
          <label class="form-label">Type of Health Insurance</label>
          <input type="text" class="form-control" name="health_insurance" data-field="health_insurance_type">
        </div>

        <div class="col-md-6">
          <label class="form-label">Specify</label>
          <input type="text" class="form-control" name="Specify" data-field="insurance_specify">
        </div>

        <div class="col-md-6">
          <label class="form-label">Infant Feeding Choice</label>
          <input type="text" class="form-control" name="feeding" data-field="infant_feeding_choice">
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
            <tr>
              <td><input type="number" class="form-control" data-field="postpartum_no"></td>
              <td><input type="date" class="form-control" data-field="postpartum_done_on"></td>
              <td><input type="text" class="form-control" data-field="postpartum_heart_rate"></td>
              <td><input type="number" class="form-control" data-field="postpartum_temperature"></td>
              <td><input type="text" class="form-control" data-field="postpartum_breast"></td>
              <td><input type="text" class="form-control" data-field="postpartum_resp_rate"></td>
            </tr>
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
              <tr>
                <td><input type="number" class="form-control" data-field="postnatal_no"></td>
                <td><input type="date" class="form-control" data-field="postnatal_done_on"></td>
                <td><input type="text" class="form-control" data-field="postnatal_fc"></td>
                <td><input type="number" class="form-control" data-field="postnatal_temperature"></td>
                <td><input type="text" class="form-control" data-field="postnatal_resp_rate"></td>
                <td><input type="text" class="form-control" data-field="postnatal_conjunctive"></td>
              </tr>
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
      newRow.querySelectorAll('input').forEach(input => input.value = '');
      table.appendChild(newRow);
    }

    // Auto-save data on input change
    document.querySelectorAll('input[data-field]').forEach(input => {
      input.addEventListener('input', () => {
        saveFormData();
      });
    });

    function saveFormData() {
      const data = {};

      // Collect all inputs with data-field attribute
      document.querySelectorAll('input[data-field]').forEach(input => {
        // Get all rows for tables with multiple rows
        let tableRow = input.closest('tr');
        let table = input.closest('table');

        // Compose key: tableId_rowIndex_fieldName
        if (table && tableRow) {
          const rowIndex = Array.from(table.tBodies[0].rows).indexOf(tableRow);
          // For multi-row tables, save as arrays of objects per table
          if (!data[table.id]) data[table.id] = [];
          if (!data[table.id][rowIndex]) data[table.id][rowIndex] = {};
          data[table.id][rowIndex][input.getAttribute('data-field')] = input.value;
        } else {
          // For standalone inputs (like Syphilis and HIV info)
          data[input.getAttribute('data-field')] = input.value;
        }
      });

      // Save to localStorage (for demo)
      localStorage.setItem('maternity_form_data', JSON.stringify(data));
      console.log('Data saved:', data);
    }

    // Load saved data if exists
    window.onload = () => {
      const savedData = localStorage.getItem('maternity_form_data');
      if (savedData) {
        const data = JSON.parse(savedData);

        Object.keys(data).forEach(key => {
          if (key.startsWith('Table') || key.startsWith('Table2') || key.startsWith('Table3') || key.startsWith('Table4')) {
            // Multi-row tables
            const table = document.getElementById(key);
            if (table && Array.isArray(data[key])) {
              const tbody = table.tBodies[0];
              // Clear existing rows except the first
              while (tbody.rows.length > 1) tbody.deleteRow(1);

              data[key].forEach((rowData, idx) => {
                let row;
                if (idx === 0) {
                  row = tbody.rows[0];
                } else {
                  row = tbody.rows[0].cloneNode(true);
                  tbody.appendChild(row);
                }
                Object.keys(rowData).forEach(field => {
                  const input = row.querySelector(`input[data-field="${field}"]`);
                  if (input) input.value = rowData[field];
                });
              });
            }
          } else {
            // Standalone fields
            const input = document.querySelector(`input[data-field="${key}"]`);
            if (input) input.value = data[key];
          }
        });
      }
    }
  </script>
</body>


</html>