<?php
require_once __DIR__ . '/_common.php';
require_once __DIR__ . '/../../link2.php';
$db = new Database();
$pdo = $db->connect();
$patient_id = get_patient_id();
?>
<link rel="stylesheet" href="../anc/assets/css/anc.css">
<script src="../anc/assets/js/anc.js"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/css/bootstrap-select.min.css">
<script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/js/bootstrap-select.min.js"></script>

<div class="anc-guard-container"></div>

<div class="card anc-card mt-2">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span>Consultation (ANC Visit)</span>
    <div>
      <button class="btn btn-sm btn-light anc-refresh" onclick="loadConsultations()">Refresh</button>
    </div>
  </div>
  <div class="card-body two-col">

    <form id="form-anc-consultation">
      <input type="hidden" name="patient_id" value="<?= (int)$patient_id ?>">
      <div class="row">
        <div class="col-md-6">
          <label class="form-label">Practitioner Name</label>
          <input type="text" class="form-control" name="practitioner_name">
        </div>
        <div class="col-md-6">
          <label class="form-label">Catchment Area</label>
          <input type="text" class="form-control" name="catchment_area" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Visit Date</label>
          <input type="date" class="form-control" name="visit_date" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Is Risky</label>
          <select class="form-control" name="is_risky">
            <option value="">Unknown</option>
            <option value="1">Yes</option>
            <option value="0">No</option>
          </select>
        </div>
        <div class="col-md-12">
          <label class="form-label">Comment</label>
          <textarea name="comment" class="form-control" rows="2"></textarea>
        </div>
      </div>
      <div class="mt-2 d-flex gap-2">
        <button class="btn btn-primary mx-2" type="submit">Save Consultation</button>
        <button type="button" class="btn btn-outline-secondary" onclick="ancSetConsultationId(0)">Clear Active Visit</button>
      </div>
    </form>

    <hr />
    <div class="form-section-title">Existing Visits</div>
    <div class="table-responsive">
      <table class="table table-sm table-hover">
        <thead>
          <tr>
            <th>ID</th>
            <th>Date</th>
            <th>Practitioner</th>
            <th>Catchment Area</th>
            <th>Risky</th>
            <th class="text-end">Set Active</th>
          </tr>
        </thead>
        <tbody id="tbl-consultations-body"></tbody>
      </table>
      <div class="small-note">Active consultation is stored in localStorage and used by all sub-forms below.</div>
    </div>
  </div>
</div>

<!-- General Info -->
<div class="card anc-card mt-3">
  <div class="card-header">General Information Of Pregnant Woman</div>
  <div class="card-body">
    <form id="form-anc-general-info">
      <input type="hidden" name="consultation_id" value="">
      <div class="row">
        <?php
        $yesno = '<option>Yes</option><option>No</option>';
        ?>
        <div class="col-md-6"><label class="form-label">Surgical history or cervical trauma or cerclage&nbsp;<font color=red>*</font></label><select name="surgical_cervical_trauma" class="form-control"><?= $yesno ?></select></div>
        <div class="col-md-6"><label class="form-label">History of kidney problems&nbsp;<font color=red>*</font></label><select name="kidney_history" class="form-control"><?= $yesno ?></select></div>
        <div class="col-md-6"><label class="form-label">Is she currently taking medicines?&nbsp;<font color=red>*</font></label><select name="taking_medicines" class="form-control"><?= $yesno ?></select></div>
        <div class="col-md-6"><label class="form-label">History of Diabetes&nbsp;<font color=red>*</font></label><select name="diabetes_history" class="form-control"><?= $yesno ?></select></div>
        <div class="col-md-6"><label class="form-label">Lung disease history&nbsp;<font color=red>*</font></label><select name="lung_disease_history" class="form-control"><?= $yesno ?></select></div>
        <div class="col-md-6"><label class="form-label">Any medical allergies&nbsp;<font color=red>*</font></label><select name="medical_allergies" class="form-control"><?= $yesno ?></select></div>
        <div class="col-md-12"><label class="form-label">If yes, specify allergies</label><textarea name="allergy_spec" class="form-control"></textarea></div>
        <div class="col-md-6"><label class="form-label">History/current hypertension?&nbsp;<font color=red>*</font></label><select name="hypertension_history" class="form-control"><?= $yesno ?></select></div>
        <div class="col-md-6"><label class="form-label">Does she take alcohol?&nbsp;<font color=red>*</font></label><select name="alcohol_use" class="form-control"><?= $yesno ?></select></div>
        <div class="col-md-6"><label class="form-label">Mental illness&nbsp;<font color=red>*</font></label><select name="mental_illness" class="form-control"><?= $yesno ?></select></div>
        <div class="col-md-6"><label class="form-label">Does she take tobacco?&nbsp;<font color=red>*</font></label><select name="tobacco_use" class="form-control"><?= $yesno ?></select></div>
        <div class="col-md-6">
          <label class="form-label">HIV Test&nbsp;<font color=red>*</font></label>
          <select name="hiv_test" class="form-control">
            <option>Negative</option>
            <option>Positive</option>
            <option>Unknown</option>
          </select>
        </div>
        <div class="col-md-6"><label class="form-label">History of heart disease&nbsp;<font color=red>*</font></label><select name="heart_disease_history" class="form-control"><?= $yesno ?></select></div>
        <div class="col-md-6">
          <label class="form-label">TORCH Screening</label>
          <select class="form-control selectpicker" name="torch_screening[]" multiple data-live-search="true" title="Select TORCH tests">
            <option value="Toxoplasmosis">Toxoplasmosis</option>
            <option value="Rubella">Rubella</option>
            <option value="Cytomegalovirus">Cytomegalovirus</option>
            <option value="Herpes">Herpes</option>
            <option value="Hepatitis">Hepatitis</option>
          </select>
          <div class="small-note">Hold CTRL to select multiple</div>
        </div>
        <div class="col-md-6"><label class="form-label">STI Screening&nbsp;<font color=red>*</font></label>
          <select name="sti_screening" class="form-control">
            <option>Negative</option>
            <option>Positive</option>
            <option>Not Done</option>
            <option>Not Applicable</option>
          </select>
        </div>
      </div>
      <button class="btn btn-primary mt-2" type="submit">Save General Info</button>
    </form>
  </div>
</div>

<!-- Previous History -->
<div class="card anc-card mt-3">
  <div class="card-header">Clinical Consideration of Pregnant Woman Consultation</div>
  <div class="card-body">
    <form id="form-anc-prev-preg">
      <input type="hidden" name="consultation_id" value="">
      <div class="row">
        <?php $yesno = '<option>Yes</option><option>No</option>'; ?>
        <div class="col-md-6"><label class="form-label">History of premature delivery&nbsp;<font color=red>*</font></label><select name="premature_delivery" class="form-control"><?= $yesno ?></select></div>
        <div class="col-md-6"><label class="form-label">History of macrosomia (>=4kg)&nbsp;<font color=red>*</font></label><select name="macrosomia" class="form-control"><?= $yesno ?></select></div>
        <div class="col-md-6"><label class="form-label">Congenital fetal malformation&nbsp;<font color=red>*</font></label><select name="congenital_malformation" class="form-control"><?= $yesno ?></select></div>
        <div class="col-md-6"><label class="form-label">Hypertension disorders&nbsp;<font color=red>*</font></label><select name="hypertension_disorders" class="form-control"><?= $yesno ?></select></div>
        <div class="col-md-12"><label class="form-label">If yes, specify history</label><textarea name="hypertension_specific" class="form-control"></textarea></div>
        <div class="col-md-6"><label class="form-label">Previous cesarean section&nbsp;<font color=red>*</font></label><select name="previous_cs" class="form-control"><?= $yesno ?></select></div>
        <div class="col-md-6"><label class="form-label">If yes, date</label><input type="date" name="previous_cs_date" class="form-control"></div>
        <div class="col-md-6"><label class="form-label">Multiple pregnancy?&nbsp;<font color=red>*</font></label><select name="multiple_pregnancy" class="form-control"><?= $yesno ?></select></div>
        <div class="col-md-6"><label class="form-label">Antepartum/Postpartum bleeding&nbsp;<font color=red>*</font></label><select name="ante_post_bleeding" class="form-control"><?= $yesno ?></select></div>
        <div class="col-md-6"><label class="form-label">Stillbirth or neonatal death&nbsp;<font color=red>*</font></label><select name="stillbirth_or_neonatal_death" class="form-control"><?= $yesno ?></select></div>
        <div class="col-md-6"><label class="form-label">Family planning before this pregnancy?&nbsp;<font color=red>*</font></label><select name="fp_before_pregnancy" class="form-control"><?= $yesno ?></select></div>
        <div class="col-md-6"><label class="form-label">If yes, method used</label><input type="text" name="fp_method" class="form-control"></div>
        <div class="col-md-6"><label class="form-label">Recurrent pregnancy loss (≥3)&nbsp;<font color=red>*</font></label><select name="recurrent_pregnancy_loss" class="form-control"><?= $yesno ?></select></div>
        <div class="col-md-6"><label class="form-label">&lt; 2.5 kg at term&nbsp;<font color=red>*</font></label><select name="lt_25kg_term" class="form-control"><?= $yesno ?></select></div>
      </div>
      <button class="btn btn-primary mt-2" type="submit">Save Clinical Considerations</button>
    </form>
  </div>
</div>

<!-- Obstetrical History (list + add) -->
<div class="card anc-card mt-3">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span>Obstetrical History (Previous Pregnancies)</span>
    <button class="btn btn-sm btn-light anc-refresh" onclick="loadObstHistory()">Refresh</button>
  </div>
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-sm table-striped">
        <thead>
          <tr>
            <th>#</th>
            <th>Pregnancy #</th>
            <th>Gest Age at Birth</th>
            <th>Outcome</th>
            <th>Weight (kg)</th>
            <th>Fetuses</th>
            <th>Child Alive</th>
            <th>Delivery Mode</th>
            <th></th>
          </tr>
        </thead>
        <tbody id="tbl-obst-body"></tbody>
      </table>
    </div>

    <form id="form-anc-obst" class="mt-3">
      <input type="hidden" name="consultation_id" value="">
      <div class="row">
        <div class="col-md-6"><label class="form-label">Pregnancy Number</label><input type="number" name="pregnancy_number" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">Ante/Post Bleeding</label><select name="ante_post_bleeding" class="form-control">
            <option>Yes</option>
            <option>No</option>
          </select></div>
        <div class="col-md-6"><label class="form-label">Gestational Age at Birth</label>
          <select name="gest_age_at_birth" class="form-control">
            <option>Preterm</option>
            <option>Term</option>
            <option>Post Term</option>
            <option>Abortion</option>
          </select>
        </div>
        <div class="col-md-6"><label class="form-label">Outcome</label>
          <select name="outcome" class="form-control">
            <option>Stillbirth</option>
            <option>Alive birth</option>
            <option>N/A</option>
          </select>
        </div>
        <div class="col-md-6"><label class="form-label">Hypertension Disorders</label><select name="hypertension_disorders" class="form-control">
            <option>Yes</option>
            <option>No</option>
          </select></div>
        <div class="col-md-6"><label class="form-label">Birth Weight (kg)</label><input type="number" step="0.01" name="birth_weight_kg" class="form-control"></div>
        <div class="col-md-6"><label class="form-label"># Fetuses</label><input type="number" name="fetuses_count" class="form-control"></div>
        <div class="col-md-6"><label class="form-label">Child Alive Now</label><select name="child_alive_now" class="form-control">
            <option>Yes</option>
            <option>No</option>
          </select></div>
        <div class="col-md-6"><label class="form-label">Delivery Mode</label><select name="delivery_mode" class="form-control">
            <option>C/S</option>
            <option>SVD</option>
            <option>N/A</option>
          </select></div>
        <div class="col-md-6"><label class="form-label">Child Death Time (months)</label><input type="number" name="child_death_time_months" class="form-control"></div>
      </div>
      <button class="btn btn-primary mt-2" type="submit">Add Obstetrical Record</button>
    </form>
  </div>
</div>

<!-- Current pregnancy -->
<div class="card anc-card mt-3">
  <div class="card-header">Information on Current Pregnancy</div>
  <div class="card-body">
    <form id="form-anc-current">
      <input type="hidden" name="consultation_id" value="">
      <div class="row">
        <div class="col-md-6"><label class="form-label">Age &lt;18 or &gt;35 at first pregnancy</label><select name="age_risk" class="form-control">
            <option>Yes</option>
            <option>No</option>
          </select></div>
        <div class="col-md-6"><label class="form-label">Vaginal bleeding?</label><select name="vaginal_bleeding" class="form-control">
            <option>Yes</option>
            <option>No</option>
          </select></div>
      </div>
      <button class="btn btn-primary mt-2" type="submit">Save Current Pregnancy Info</button>
    </form>
  </div>
</div>

<script>
  $(function() {
    ancGuardPatientDetails(function() {
      // enable forms
    });
    ancBindForm('form-anc-consultation', 'anc_consultation');
    ancBindForm('form-anc-general-info', 'anc_general_info', function() {
      // convert multi-select torch_screening to CSV for SET column
      const vals = ($('#form-anc-general-info select[name="torch_screening[]"]').val() || []);
      return {
        torch_screening: vals.join(',')
      };
    });
    ancBindForm('form-anc-prev-preg', 'anc_previous_pregnancy');
    ancBindForm('form-anc-obst', 'anc_obstetrical_history');
    ancBindForm('form-anc-current', 'anc_current_pregnancy');

    loadConsultations();
    loadObstHistory();
  });

  function loadConsultations() {
    ancList('anc_consultation', {
      patient_id: ancGetPatientId()
    }, function(err, rows) {
      if (err) {
        alert(err);
        return;
      }
      const $tb = $('#tbl-consultations-body').empty();
      if (!rows.length) {
        $tb.append('<tr><td colspan="6"><em>No visits yet.</em></td></tr>');
        return;
      }
      const active = ancGetConsultationId();
      rows.forEach(r => {
        const risky = (r.is_risky === null || r.is_risky === '') ? 'Unknown' : (parseInt(r.is_risky) ? 'Yes' : 'No');
        const setBtn = `<button class="btn btn-sm ${r.anc_consultation_id==active?'btn-success':'btn-outline-primary'}" onclick="ancSetConsultationId(${r.anc_consultation_id}); loadConsultations();">
        ${r.anc_consultation_id==active?'Active':'Set Active'}
      </button>`;
        $tb.append(`<tr><td>${r.anc_consultation_id}</td><td>${r.visit_date||''}</td><td>${r.practitioner_name||''}</td><td>${r.catchment_area||''}</td><td>${risky}</td><td class="text-end">${setBtn}</td></tr>`);
      });
      // write consultation_id into all subforms
      $('form input[name=consultation_id]').val(ancGetConsultationId() || '');
    });
  }

  function loadObstHistory() {
    const filters = {
      patient_id: ancGetPatientId()
    };
    const cid = ancGetConsultationId();
    if (cid) filters.consultation_id = cid;
    ancList('anc_obstetrical_history', filters, function(err, rows) {
      if (err) {
        alert(err);
        return;
      }
      const cols = ['anc_obstetrical_history_id', 'pregnancy_number', 'gest_age_at_birth', 'outcome', 'birth_weight_kg', 'fetuses_count', 'child_alive_now', 'delivery_mode'];
      ancRenderRows($('#tbl-obst-body'), rows, cols, 'anc_obstetrical_history_id', 'anc_obstetrical_history');
    });
  }
</script>