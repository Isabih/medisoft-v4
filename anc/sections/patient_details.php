<?php
require_once __DIR__ . '/_common.php';
require_once __DIR__ . '/../../link2.php';

$db = new Database();
$pdo = $db->connect();
$patient_id = get_patient_id();
?>
<link rel="stylesheet" href="../anc/assets/css/anc.css">
<script src="../anc/assets/js/anc.js"></script>

<div class="card anc-card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span>Patient Details</span>
    <button class="btn btn-sm btn-light anc-refresh" onclick="loadAncPatientDetails()">Refresh</button>
  </div>
  <div class="card-body two-col">
    <?php
      if($patient_id){
        // Fetch patient base info (read-only display)
        $stmt = $pdo->prepare("SELECT patient_id, given_name, family_name, age, sex, tel FROM patients WHERE patient_id = ?");
        $stmt->execute([$patient_id]);
        $p = $stmt->fetch();
        if(!$p){
          echo '<div class="alert alert-danger">Patient not found in base table.</div>';
        } else {
          echo '<div class="row">';
          echo '<div class="col-md-6"><div class="form-section-title">Core from patients</div>';
          echo '<div class="mb-2"><label class="form-label">Patient ID</label><input class="form-control" value="'.h($p['patient_id']).'" readonly></div>';
          $name = trim(($p['given_name'] ?? '').' '.($p['family_name'] ?? ''));
          echo '<div class="mb-2"><label class="form-label">Patient Name</label><input class="form-control" value="'.h($name).'" readonly></div>';
          echo '<div class="mb-2"><label class="form-label">Phone (patients.tel)</label><input class="form-control" value="'.h($p['tel']).'" readonly></div>';
          echo '</div>';
          echo '<div class="col-md-6"><div class="form-section-title">Residence (from patients)</div>';
          echo '<div class="mb-2 small-note">District/Sector/Cell/Village stored in patients (IDs). Shown in other Medisoft views.</div>';
          echo '</div>';
          echo '</div>';
        }
      }
    ?>

    <hr/>

    <form id="form-anc-patient-details" class="two-col">
      <input type="hidden" name="patient_id" value="<?= (int)$patient_id ?>">
      <div class="row">
        <div class="col-md-6">
          <label class="form-label">UPID</label>
          <input type="text" name="upid" class="form-control">
        </div>
        <div class="col-md-6">
          <label class="form-label">Religion</label>
          <input type="text" name="religion" class="form-control">
        </div>

        <div class="col-md-6">
          <label class="form-label">Marital Status</label>
          <select name="marital_status" class="form-control">
            <option value="">-- Select --</option>
            <option>Single</option><option>Married</option><option>Separated</option>
            <option>Divorced</option><option>Cohabitant</option>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Blood Group</label>
          <select name="blood_group" class="form-control">
            <option value="">-- Select --</option>
            <option>A+</option><option>A-</option><option>B+</option><option>B-</option>
            <option>AB+</option><option>AB-</option><option>O+</option><option>O-</option>
          </select>
        </div>

        <div class="col-md-6">
          <label class="form-label">Phone Number (ANC)</label>
          <input type="text" name="phone_number" class="form-control">
        </div>

        <div class="col-md-6">
          <label class="form-label">Accompanied by partner</label>
          <select name="accompanied_by_partner" class="form-control">
            <option value="0">No</option>
            <option value="1">Yes</option>
          </select>
        </div>

        <div class="col-md-6">
          <label class="form-label">Partner's Name</label>
          <input type="text" name="partner_name" class="form-control">
        </div>

        <div class="col-md-6">
          <label class="form-label">Visit Date</label>
          <input type="date" name="visit_date" class="form-control" required>
        </div>

        <div class="col-md-6">
          <label class="form-label">Invoiced</label>
          <select name="invoiced" class="form-control"><option value="0">No</option><option value="1">Yes</option></select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Gravida (G)</label>
          <input type="number" name="gravida" class="form-control" required>
        </div>

        <div class="col-md-6">
          <label class="form-label">Number of abortions</label>
          <input type="number" name="abortions" class="form-control" value="0">
        </div>

        <div class="col-md-6">
          <label class="form-label">LMP Date</label>
          <input type="date" name="lmp_date" class="form-control" required>
        </div>

        <div class="col-md-6">
          <label class="form-label">EDD Date</label>
          <input type="date" name="edd_date" class="form-control" required>
        </div>
      </div>

      <div class="mt-3">
        <button class="btn btn-primary" type="submit">Save Patient Details</button>
      </div>
    </form>

    <hr/>
    <div class="form-section-title">Existing entries</div>
    <div class="table-responsive">
      <table class="table table-sm table-striped">
        <thead><tr>
          <th>ID</th><th>Visit Date</th><th>Gravida</th><th>Abortions</th><th>Blood Group</th><th>Invoiced</th><th></th>
        </tr></thead>
        <tbody id="tbl-anc-patient-details-body"></tbody>
      </table>
    </div>

  </div>
</div>

<script>
$(function(){
  ancBindForm('form-anc-patient-details', 'anc_patient_details');
  loadAncPatientDetails();
});

function loadAncPatientDetails(){
  ancList('anc_patient_details', {patient_id: ancGetPatientId()}, function(err, rows){
    if(err){ alert(err); return; }
    const cols = ['anc_patient_details_id','visit_date','gravida','abortions','blood_group','invoiced'];
    ancRenderRows($('#tbl-anc-patient-details-body'), rows, cols, 'anc_patient_details_id', 'anc_patient_details');
  });
}
</script>
