<?php
// mothers-details.php
error_reporting(1 | 0);
ini_set('display_errors', '1');

$db = (new Database())->connect();
$rows = $db->query("SELECT * FROM labour_care_entries ORDER BY id DESC LIMIT 25")->fetchAll();

$labor = $db->prepare("SELECT * FROM labour_care_entries WHERE patient_id = :pid ORDER BY id DESC LIMIT 1");
$labor->execute([':pid' => $patient_id]);
$labor = $labor->fetch(PDO::FETCH_ASSOC);

// data from patient table
$patient = $db->prepare("
    SELECT p.age, p.beneficiary, 
           d.district AS district, 
           s.sector AS sector,
           c.cell AS cell, 
           v.village AS village 
    FROM patients p
    JOIN districts_client d ON p.district = d.district_id
    JOIN sectors_client s ON p.sector = s.sector_id
    JOIN cells_client c ON p.cellule = c.cell_id
    JOIN villages v ON p.village = v.village_id
    WHERE p.patient_id = :pid
");
$patient->execute([':pid' => $patient_id]);
$patient = $patient->fetch(PDO::FETCH_ASSOC);

?>

<div class="container-fluid py-4">
  <!-- Hidden current entry id (set after first insert) -->
  <input type="hidden" id="entry_id" value="">
  <div class="card mb-4">
    <div class="card-header d-flex align-items-center justify-content-between">
      <span>Personal Information</span>
    </div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Mother ID</label>
          <input type="text" class="form-control autosave" data-field="mother_id" placeholder="Enter Mother ID">
          <input type="text" id="patient_id" value="<?= htmlspecialchars($patient_id) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Admission Date</label>
          <input type="date" class="form-control autosave" data-field="admission_date" placeholder="Enter Admission Date">
          <p>Africa/Kigali</p>
        </div>
      </div>
      <div class="row mb-3">
        <div class="col-md-6">
          <label class="form-label">Mother Names</label>
          <input type="text" class="form-control autosave" data-field="mother_name"
            value="<?= htmlspecialchars($patient['beneficiary'] ?? '') ?>" readonly>
        </div>
        <div class="col-md-6 d-flex align-items-center">
          <div class="form-check mt-3">
            <input class="form-check-input" type="checkbox" id="postnatal" name="postnatal">
            <label class="form-check-label" for="postnatal">Postnatal Consultation?</label>
          </div>
        </div>
      </div>
      <div class="row mb-3">
        <div class="col-md-6">
          <label class="form-label">ANC Number</label>
          <input type="text" class="form-control autosave" data-field="anc_number" placeholder="Enter ANC Number">
        </div>
        <div class="col-md-6">
          <label class="form-label">Facility</label>
          <input type="text" class="form-control autosave" data-field="facility" placeholder="Enter Facility Name">
        </div>
      </div>
      <div class="row mb-3">
        <div class="col-md-6">
          <label class="form-label">Date of Birth</label>
          <input type="date" class="form-control autosave" data-field="dob" id="dob"
            value="<?= htmlspecialchars($patient['age'] ?? '') ?>" readonly>
        </div>
        <div class="col-md-6">
          <label class="form-label">Healthcare Practitioner ID</label>
          <input type="text" class="form-control autosave" data-field="hcp_id" placeholder="Enter Practitioner ID">
        </div>
      </div>

      <div class="row mb-3">
        <div class="col-md-6">
          <label class="form-label">Age</label>
          <input type="number" class="form-control autosave" data-field="age" id="age" placeholder="Enter Age" readonly>
        </div>
        <div class="col-md-6">
          <label class="form-label">Practitioner Names</label>
          <input type="text" class="form-control autosave" data-field="practitioner_name" placeholder="Enter Practitioner Names">
        </div>
      </div>
      <div class="row">
        <div class="col-md-6">
          <label class="form-label">Head of Family ID</label>
          <input type="text" class="form-control autosave" data-field="hof_id" placeholder="Enter Head of Family ID">
        </div>
        <div class="col-md-6">
          <label class="form-label">Head of Family Names</label>
          <input type="text" class="form-control autosave" data-field="hof_name" placeholder="Enter Head of Family Names">
        </div>
      </div>
    </div>
  </div>

  <div class="card mb-4">
    <div class="card-header d-flex align-items-center justify-content-between">
      <span>Mother's residence</span>
    </div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">District</label>
          <input type="text" class="form-control autosave" data-field="district" value="<?= htmlspecialchars($patient['district'] ?? '') ?>" readonly>
        </div>
        <div class="col-md-6">
          <label class="form-label">Cell</label>
          <input type="text" class="form-control autosave" data-field="cell" value="<?= htmlspecialchars($patient['cell'] ?? '') ?>" readonly>
        </div>
      </div>
      <div class="row mb-3">
        <div class="col-md-6">
          <label class="form-label">Sector</label>
          <input type="text" class="form-control autosave" data-field="sector" value="<?= htmlspecialchars($patient['sector'] ?? '') ?>" readonly>
        </div>
        <div class="col-md-6">
          <label class="form-label">village</label>
          <input type="text" class="form-control autosave" data-field="village" value="<?= htmlspecialchars($patient['village'] ?? '') ?>" readonly>
        </div>
      </div>
    </div>
  </div>

  <div class="card mb-4">
    <div class="card-header d-flex align-items-center justify-content-between">
      <span>Registration</span>
    </div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Catchment Area</label>
          <input type="text" class="form-control autosave" data-field="area" placeholder="Area">
        </div>
        <div class="col-md-6">
          <label class="form-label">Admitted Accompanied By ASM</label>
          <input type="text" class="form-control autosave" data-field="asm" placeholder="asm">
        </div>
      </div>

    </div>
  </div>


  <div class="card mb-4">
    <div class="card-header d-flex align-items-center justify-content-between">
      <span>Obstetrics</span>
    </div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">LPM</label>
          <input type="date" class="form-control autosave" data-field="area">
        </div>

        <div class="col-md-6">
          <label class="form-label">Gestity</label>
          <input type="numbers" class="form-control autosave" data-field="gestity" placeholder="gestity">
        </div>
      </div>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">EDD</label>
          <input type="date" class="form-control autosave" data-field="area">
        </div>

        <div class="col-md-6">
          <label class="form-label">Parity</label>
          <input type="numbers" class="form-control autosave" data-field="parity" placeholder="parity">
        </div>
        <div class="col-md-6">
          <label class="form-label">Foetus Presentation</label>
          <input type="text" class="form-control autosave" data-field="foetus" placeholder="foetus">
        </div>
        <div class="col-md-6">
          <label class="form-label">Giostinnal Age In weeks</label>
          <input type="text" class="form-control autosave" data-field="age" placeholder="age">
        </div>
        <div class="col-md-6">
          <label class="form-label">HIV status at Admission</label>
          <input type="text" class="form-control autosave" data-field="HIV" placeholder="HIV">
        </div>

        <div class="col-md-6">
          <label class="form-label">HIV status of partener</label>
          <input type="text" class="form-control autosave" data-field="partener" placeholder="partener">
        </div>
        <div class="col-md-6">
          <label class="form-label">Number of c/section</label>
          <input type="text" class="form-control autosave" data-field="section" placeholder="section">
        </div>

        <div class="col-md-6">
          <label class="form-label">Terms of pregancy</label>
          <input type="text" class="form-control autosave" data-field="pregnancy" placeholder="pregnancy">
        </div>

        <div class="col-md-6">
          <label class="form-label">Date of birth for lastborn</label>
          <input type="date" class="form-control autosave" data-field="date" placeholder="date">
        </div>
        <div class="col-md-6">
          <label class="form-label">Any viginal Discharge</label>
          <input type="text" class="form-control autosave" data-field="discharge" placeholder="discharge">
        </div>

        <div class="col-md-6">
          <label class="form-label">Number of premature</label>
          <input type="text" class="form-control autosave" data-field="premature" placeholder="premature">
        </div>

        <div class="col-md-6">
          <label class="form-label">Number of still births</label>
          <input type="text" class="form-control autosave" data-field="births" placeholder="births">
        </div>

        <div class="col-md-6">
          <label class="form-label">Number of Abortions</label>
          <input type="text" class="form-control autosave" data-field="Abortions" placeholder="Abortions">
        </div>

      </div>
      <script>
        document.getElementById('dob').addEventListener('change', function () {
          const dob = new Date(this.value);
          const today = new Date();
          let age = today.getFullYear() - dob.getFullYear();
          const m = today.getMonth() - dob.getMonth();

          if (m < 0 || (m === 0 && today.getDate() < dob.getDate())) {
            age--;
          }

          document.getElementById('age').value = age;
        });

        window.addEventListener('DOMContentLoaded', () => {
          const dobInput = document.getElementById('dob');
          if (dobInput.value) {
            dobInput.dispatchEvent(new Event('change'));
          }
        });
      </script>
      <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>