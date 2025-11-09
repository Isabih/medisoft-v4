<?php require_once __DIR__ . '/_common.php'; ?>
<link rel="stylesheet" href="../anc/assets/css/anc.css">
<script src="../anc/assets/js/anc.js"></script>

<div class="anc-guard-container"></div>

<div class="card anc-card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span>ANC Follow-up</span>
    <button class="btn btn-sm btn-light anc-refresh" onclick="loadFollowups()">Refresh</button>
  </div>
  <div class="card-body two-col">

    <div class="table-responsive">
      <table class="table table-sm table-striped">
        <thead>
          <tr>
            <th>#</th>
            <th>Visit Type</th>
            <th>Visit</th>
            <th>Date</th>
            <th>Rendezvous</th>
            <th>Risky</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody id="tbl-followups"></tbody>
      </table>
    </div>

    <div class="mt-2 d-flex gap-2">
      <button class="btn btn-outline-primary" type="button" onclick="showFollowupPackage()">Add New Follow-up Package</button>
    </div>

    <form id="form-followup-package" class="mt-3" style="display:none;">
      <input type="hidden" name="consultation_id">
      <!-- Hidden PKs for edit mode -->
      <input type="hidden" name="anc_followup_id">
      <input type="hidden" name="anc_ultrasound_id">
      <input type="hidden" name="anc_vitals_id">
      <input type="hidden" name="anc_lab_panel_id">
      <input type="hidden" name="anc_prevention_education_id">
      <div class="form-section-title">Follow-up</div>
      <div class="row">
        <div class="col-md-6">
          <label class="form-label">Visit Type&nbsp;<font color=red>*</font></label>
          <select name="visit_type" id="visit_type" class="form-control" required>
            <option value="">-- Select Visit Type --</option>
            <option>Routine ANC Checkup (Standard)</option>
            <option>Visit Due to Health Concern (Non-standard)</option>
            <option>Continuing Care Visit (Non-standard)</option>
          </select>
        </div>

        <div class="col-md-6" id="visit_div" style="display:none;">
          <label class="form-label">Visit&nbsp;<font color=red>*</font></label>
          <select name="visit_label" id="visit_label" class="form-control">
            <option value="">-- Select Visit --</option>
            <option>First Visit</option>
            <option>Second Visit</option>
            <option>Third Visit</option>
            <option>Fourth Visit</option>
            <option>Fifth Visit</option>
            <option>Sixth Visit</option>
            <option>Seventh Visit</option>
            <option>Eighth Visit</option>
          </select>
        </div>

        <div class="col-md-6" id="health_concern_div" style="display:none;">
          <label class="form-label">If Health Concern, details</label>
          <textarea name="health_concern_details" id="health_concern_details" class="form-control"></textarea>
        </div>

        <div class="col-md-6"><label class="form-label">Follow-up Date&nbsp;<font color=red>*</font></label><input type="date" name="followup_date" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">Rendezvous&nbsp;<font color=red>*</font></label><input type="datetime-local" name="rendezvous" class="form-control" required></div>
        <!-- <div class="col-md-6"><label class="form-label">Practitioner</label><input name="practitioner" class="form-control"></div> -->
        <div class="col-md-6">
          <label class="form-label">Practitioner Name</label>
          <!-- <input name="practitioner_name" class="form-control"> -->
          <input type="text" class="form-control" name="practitioner_name" value="<?= $_SESSION['name'] ?>" readonly>
        </div>
        <div class="col-md-6"><label class="form-label">Consultation Type</label><input name="consultation_type" class="form-control"></div>
        <div class="col-md-6">
          <label class="form-label">Is pregnancy risky?&nbsp;<font color=red>*</font></label>
          <select name="is_risky" class="form-control">
            <option value="">-- Select --</option>
            <option>Yes</option>
            <option>No</option>
          </select>
        </div>
      </div>

      <div class="form-section-title mt-3">Ultrasound</div>
      <div class="row">
        <div class="col-md-6"><label class="form-label">LMP</label><input type="date" name="us_lmp" class="form-control"></div>
        <div class="col-md-6"><label class="form-label">EDD</label><input type="date" name="us_edd" class="form-control"></div>
        <div class="col-md-6"><label class="form-label">Pregnancy Week(s)</label><input name="us_pregnancy_weeks" class="form-control"></div>
        <div class="col-md-6"><label class="form-label">Ultrasound</label><select name="us_ultrasound" class="form-control"><option value="">-- Select --</option><option>Yes</option><option>No</option></select></div>
        <div class="col-md-12"><label class="form-label">Ultrasound Results</label><textarea name="us_ultrasound_results" class="form-control" rows="3"></textarea></div>
      </div>

      <div class="form-section-title mt-3">Vitals</div>
      <div class="row">
        <div class="col-md-4"><label class="form-label">Temperature</label><input type="number" step="0.1" name="vt_temperature" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Height (cm)</label><input type="number" step="0.1" name="vt_height_cm" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Weight (kg)</label><input type="number" step="0.1" name="vt_weight_kg" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">BMI</label><input type="number" step="0.1" name="vt_bmi" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">MUAC (cm)</label><input type="number" step="0.1" name="vt_muac_cm" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Respiratory Rate</label><input type="number" name="vt_rr" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Heart Rate</label><input type="number" name="vt_hr" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Blood Pressure (mm Hg)</label><input name="vt_bp" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Fundal Height (cm)</label><input type="number" step="0.1" name="vt_fundal_height_cm" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Fetal Presentation</label><input name="vt_fetal_presentation" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Fetal heart beat (b/min)</label><input type="number" name="vt_fetal_heartbeat_bpm" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Fetal movement</label><input name="vt_fetal_movement" class="form-control"></div>
      </div>

      <div class="form-section-title mt-3">Lab Panel</div>
      <div class="row">
        <?php
          $cols = [
            'glucosuria','albuminuria','hiv_mother','rpr_mother','hepatitis_b','rbc','ecbu','gs_rhesus','hemoglobin','malaria',
            'hiv_father','rpr_father','hepatitis_c','wbc','glycemia','platelets'
          ];
          foreach($cols as $c){
          echo '<div class="col-md-6"><label class="form-label">'.ucwords(str_replace('_',' ', $c)).'</label><input name="lp_'.$c.'" class="form-control"></div>';
        }
        ?>
        <div class="col-md-12"><label class="form-label">Additional Information</label><textarea name="lp_additional_info" class="form-control"></textarea></div>
      </div>

      <div class="form-section-title mt-3">Preventive Measures & Health Education</div>
      <div class="row">
        <?php
          $yn_fields = ['iron_folic','mebendazole','uti_treatment','mms','calcium','mosquito_net'];
          foreach($yn_fields as $f){
            echo '<div class="col-md-4"><label class="form-label">'.ucwords(str_replace('_',' ', $f)).'</label><select name="pe_'.$f.'" class="form-control"><option value="">-- Select --</option><option>No</option><option>Yes</option></select></div>';
          }
        ?>
        <div class="col-md-4"><label class="form-label">Visit Completed</label><select name="pe_visit_completed" class="form-control"><option value="0">No</option><option value="1">Yes</option></select></div>
      </div>

      <div class="alert alert-info mt-3">
        <strong>Context:</strong> Patient ID = <span id="pkg-pid"></span>, Active Consultation ID = <span id="pkg-cid"></span>
      </div>

      <div class="mt-3 d-flex gap-2">
        <button class="btn btn-primary" type="submit">Save All</button>
        <button class="btn btn-outline-secondary" type="button" onclick="hideFollowupPackage()">Cancel</button>
      </div>
    </form>
  </div>
</div>

<!-- Antenatal Consultation / Ultrasound -->
<div class="card anc-card mt-3" style="display:none;">
  <div class="card-header">Antenatal Consultation (Ultrasound)</div>
  <div class="card-body two-col">
    <form id="form-ultrasound">
      <input type="hidden" name="consultation_id">

      <div class="row">
        <!-- LMP Date -->
        <div class="col-md-6">
          <label class="form-label">LMP Date</label>
          <input type="date" name="lmp" id="lmp" class="form-control" required>
        </div>

        <!-- Pregnancy Weeks -->
        <div class="col-md-6">
          <label class="form-label">Pregnancy Week(s)</label>
          <input type="number" name="pregnancy_weeks_day" id="pregnancy_weeks_day" class="form-control" readonly>
        </div>

        <!-- EDD Date -->
        <div class="col-md-6">
          <label class="form-label">EDD Date</label>
          <input type="date" name="edd" id="edd" class="form-control" readonly>
        </div>

        <!-- Ultrasound -->
        <div class="col-md-6">
          <label class="form-label">Ultrasound</label>
          <select name="ultrasound" id="ultrasound" class="form-control" required>
            <option value="">Select</option>
            <option value="Yes">Yes</option>
            <option value="No">No</option>
          </select>
        </div>
      </div>

      <!-- Ultrasound Details Section (hidden by default) -->
      <div id="ultrasound-section" style="display: none;">
        <div class="row mt-3">
          <div class="col-md-12">
            <label class="form-label">Ultrasound Results</label>
            <textarea name="ultrasound_results" class="form-control" rows="3"></textarea>
          </div>

          <div class="col-md-6">
            <label class="form-label">Pregnancy location</label>
            <select name="preg_location" class="form-control">
                <option value=""> --- Select </option>
              <option>Intrauterine</option>
              <option>Ectopic</option>
              <option>Not Visualized</option>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">Fetal heart activity</label>
            <select name="fhr_present" id="fhr_present" class="form-control">
              <option value="">Select</option>
              <option value="Yes">Yes</option>
              <option value="No">No</option>
            </select>
          </div>

          <!-- FHR Value (hidden by default) -->
          <div class="col-md-12" id="fhr-value-section" style="display: none;">
            <label class="form-label">If Yes, specify FHR</label>
            <input name="fhr_value" class="form-control" placeholder="e.g., 140 bpm">
          </div>

          <div class="col-md-6">
            <label class="form-label">Number of fetuses</label>
            <input type="number" name="fetuses_count" class="form-control">
          </div>

          <div class="col-md-6">
            <label class="form-label">Fetal presentation</label>
            <select name="fetal_presentation" class="form-control">
                <option value=""> --- Select </option>
              <option>Cephalic</option>
              <option>Breech</option>
              <option>Transverse</option>
              <option>Oblique</option>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">Placental location</label>
            <select name="placental_location" class="form-control">
                <option value=""> --- Select </option>
              <option>Fundal</option>
              <option>Anterior</option>
              <option>Posterior</option>
              <option>Low-lying</option>
              <option>Placenta previa</option>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">Estimated Fetal Weight</label>
            <input name="estimated_fetal_weight" class="form-control" placeholder="e.g., 2800 g">
          </div>

          <div class="col-md-6">
            <label class="form-label">Crown rump length</label>
            <input name="crown_rump_length" class="form-control">
          </div>

          <div class="col-md-6">
            <label class="form-label">Amniotic fluid Index (cm)</label>
            <input type="number" step="0.1" name="afi_cm" class="form-control">
          </div>

          <div class="col-md-6">
            <label class="form-label">Estimated Gestational age</label>
            <input name="est_gest_age" class="form-control" placeholder="e.g., 32w + 4d">
          </div>

          <div class="col-md-6">
            <label class="form-label">Ultrasound Due date (EDD)</label>
            <input type="date" name="ultrasound_edd" class="form-control">
          </div>
        </div>
      </div>

      <button class="btn btn-primary mt-3" type="submit">Save Ultrasound</button>
    </form>
  </div>
</div>

<!-- Vitals -->
<div class="card anc-card mt-3" style="display:none;">
  <div class="card-header">Vital signs</div>
  <div class="card-body two-col">
    <form id="form-vitals">
      <input type="hidden" name="consultation_id">

      <div class="row">
        <div class="col-md-4">
          <label class="form-label">Temperature&nbsp;<font color=red>*</font></label>
          <input type="number" step="0.1" name="temperature" class="form-control" required>
        </div>

        <div class="col-md-4">
          <label class="form-label">Height (cm)&nbsp;<font color=red>*</font></label>
          <input type="number" step="0.1" name="height_cm" id="height_cm" class="form-control" required>
        </div>

        <div class="col-md-4">
          <label class="form-label">Weight (kg)&nbsp;<font color=red>*</font></label>
          <input type="number" step="0.1" name="weight_kg" id="weight_kg" class="form-control" required>
        </div>

        <div class="col-md-4">
          <label class="form-label">BMI&nbsp;<font color=red>*</font></label>
          <input type="number" step="0.1" name="bmi" id="bmi" class="form-control" readonly required>
        </div>

        <div class="col-md-4">
          <label class="form-label">BMI Status</label>
          <input name="bmi_status" id="bmi_status" class="form-control" readonly>
        </div>

        <div class="col-md-4">
          <label class="form-label">MUAC (cm)&nbsp;<font color=red>*</font></label>
          <input type="number" step="0.1" name="muac_cm" class="form-control" required>
        </div>

        <div class="col-md-4">
          <label class="form-label">Respiratory Rate&nbsp;<font color=red>*</font></label>
          <input type="number" name="rr" class="form-control" required>
        </div>

        <div class="col-md-4">
          <label class="form-label">Heart Rate&nbsp;<font color=red>*</font></label>
          <input type="number" name="hr" class="form-control" required>
        </div>

        <div class="col-md-4">
          <label class="form-label">Blood Pressure (mm Hg)&nbsp;<font color=red>*</font></label>
          <input name="bp" id="bp" class="form-control" required placeholder="120/80">
        </div>

        <div class="col-md-4">
          <label class="form-label">Blood Pressure Status</label>
          <input name="bp_status" id="bp_status" class="form-control" readonly>
        </div>

        <div class="col-md-4">
          <label class="form-label">Fundal Height (cm)&nbsp;<font color=red>*</font></label>
          <input type="number" step="0.1" name="fundal_height_cm" class="form-control" required>
        </div>

        <div class="col-md-4">
          <label class="form-label">Fetal Presentation&nbsp;<font color=red>*</font></label>
          <select name="fetal_presentation" class="form-control">
            <option></option>
            <option>Cephalic</option>
            <option>Breech</option>
            <option>Transverse</option>
            <option>Oblique</option>
          </select>
        </div>

        <div class="col-md-4">
          <label class="form-label">Fetal heart beat (b/min)&nbsp;<font color=red>*</font></label>
          <input type="number" name="fetal_heartbeat_bpm" class="form-control" required>
        </div>

        <div class="col-md-4">
          <label class="form-label">Fetal movement&nbsp;<font color=red>*</font></label>
          <input name="fetal_movement" class="form-control" required>
        </div>
      </div>

      <button class="btn btn-primary mt-2" type="submit">Save Vitals</button>
    </form>
  </div>
</div>

<!-- Lab panel -->
<div class="card anc-card mt-3" style="display:none;">
  <div class="card-header">Laboratory Exam (Panel)</div>
  <div class="card-body two-col">
    <form id="form-lab-panel">
      <input type="hidden" name="consultation_id">
      <div class="row">
        <?php
        $cols = [
          'glucosuria',
          'albuminuria',
          'hiv_mother',
          'rpr_mother',
          'hepatitis_b',
          'rbc',
          'ecbu',
          'gs_rhesus',
          'hemoglobin',
          'malaria',
          'hiv_father',
          'rpr_father',
          'hepatitis_c',
          'wbc',
          'glycemia',
          'platelets'
        ];
        foreach ($cols as $c) {
          echo '<div class="col-md-6"><label class="form-label">' . ucwords(str_replace('_', ' ', $c)) . '</label><input name="' . $c . '" class="form-control"></div>';
        }
        ?>
        <div class="col-md-12"><label class="form-label">Additional Information</label><textarea name="additional_info" class="form-control"></textarea></div>
      </div>
      <button class="btn btn-primary mt-2" type="submit">Save Lab Panel</button>
    </form>
  </div>
</div>

<!-- Preventive Measures + Health Education -->
<div class="card anc-card mt-3" style="display:none;">
  <div class="card-header">Preventive Measures & Health Education</div>
  <div class="card-body two-col">
    <form id="form-prevent-edu">
      <input type="hidden" name="consultation_id">
      <div class="row">
        <?php
        $yesno = '<option>No</option><option>Yes</option>';
        $yn_fields = ['iron_folic', 'mebendazole', 'uti_treatment', 'mms', 'calcium', 'mosquito_net'];
        foreach ($yn_fields as $f) {
          echo '<div class="col-md-4"><label class="form-label">' . ucwords(str_replace('_', ' ', $f)) . '</label><select name="' . $f . '" class="form-control">' . $yesno . '</select></div>';
        }
        ?>
        <div class="col-md-4">
          <label class="form-label">Visit Completed</label>
          <select name="visit_completed" class="form-control">
            <option></option>
            <option value="0">No</option>
            <option value="1">Yes</option>
          </select>
        </div>
      </div>

      <div class="form-section-title">Health Education (check all that apply)</div>
      <div class="row">
        <?php
        $edus = [
          'edu_family_planning' => 'Family planning',
          'edu_ppfp' => 'Post partum family planning',
          'edu_malaria_prevention' => 'Malaria Prevention',
          'edu_hiv_prevention' => 'HIV Prevention',
          'edu_nutrition' => 'Nutrition',
          'edu_birth_preparedness' => 'Birth Preparedness',
          'edu_anc_calendar' => 'ANC Calendar',
          'edu_preg_complications' => 'Pregnancy complications',
          'edu_danger_signs' => 'Danger signs',
          'edu_mental_health' => 'Mental health',
          'edu_avoid_violence' => 'Avoid domestic violence',
          'edu_avoid_tobacco_alcohol_meds' => 'Avoid tobacco, alcohol & non-prescribed meds',
          'edu_caffeine' => 'Caffeine prevention',
          'edu_hygiene' => 'Hygiene'
        ];
        foreach ($edus as $k => $label) {
          echo '<div class="col-md-6 form-check"><input class="form-check-input" type="checkbox" name="' . $k . '" id="' . $k . '"><label class="form-check-label" for="' . $k . '">' . $label . '</label></div>';
        }
        ?>
        <div class="col-md-6 form-check"><input class="form-check-input" type="checkbox" name="vital_signs_fetched" id="vital_signs_fetched"><label class="form-check-label" for="vital_signs_fetched">Vital Signs Fetched</label></div>
      </div>

      <button class="btn btn-primary mt-2" type="submit">Save Preventive & Education</button>
    </form>
  </div>
</div>

<script>
  const visitType = document.getElementById('visit_type');
  const visitDiv = document.getElementById('visit_div');
  const healthConcernDiv = document.getElementById('health_concern_div');
  const visitLabel = document.getElementById('visit_label');
  const healthConcernDetails = document.getElementById('health_concern_details');

  visitType.addEventListener('change', function() {
    const selected = this.value.trim();

    // Only show when "Visit Due to Health Concern (Non-standard)" is chosen
    if (selected === "Visit Due to Health Concern (Non-standard)") {
      visitDiv.style.display = "block";
      healthConcernDiv.style.display = "block";
      visitLabel.required = true;
      healthConcernDetails.required = true;
    } else if (selected === "Routine ANC Checkup (Standard)" || selected === "Continuing Care Visit (Non-standard)") {
      visitDiv.style.display = "block";
      healthConcernDiv.style.display = "none";
      visitLabel.required = true;
      healthConcernDetails.required = false;
      healthConcernDetails.value = "";
    } else {
      visitDiv.style.display = "none";
      healthConcernDiv.style.display = "none";
      visitLabel.required = false;
      healthConcernDetails.required = false;
      visitLabel.value = "";
      healthConcernDetails.value = "";
    }
  });

  $(function() {
    ancGuardPatientDetails(() => {});
    $('input[name=consultation_id]').val(ancGetConsultationId() || '');
    bindFollowupPackage();
    loadFollowups();
  });

  function loadFollowups() {
    const filters = { patient_id: ancGetPatientId() };
    const cid = ancGetConsultationId(); if (cid) filters.consultation_id = cid;
    ancList('anc_followup', filters, function(err, rows) {
      if (err) { alert(err); return; }
      const $tb = $('#tbl-followups').empty();
      if (!rows || !rows.length) { $tb.append('<tr><td colspan="7"><em>No records</em></td></tr>'); return; }
      rows.forEach(r => {
        const actions = `
          <div class="text-end d-flex gap-2 justify-content-end">
            <button class="btn btn-sm btn-outline-primary" data-edit="${r.consultation_id||''}">Edit</button>
            <button class="btn btn-sm btn-outline-info" data-view="${r.anc_followup_id}" data-cid="${r.consultation_id||''}">View</button>
            <button class="btn btn-sm btn-outline-danger" data-del="${r.anc_followup_id}">Delete</button>
          </div>`;
        $tb.append(`
          <tr>
            <td>${r.anc_followup_id}</td>
            <td>${r.visit_type||''}</td>
            <td>${r.visit_label||''}</td>
            <td>${r.followup_date||''}</td>
            <td>${r.rendezvous||''}</td>
            <td>${r.is_risky||''}</td>
            <td class="text-end">${actions}</td>
          </tr>`);
      });
      $tb.find('button[data-del]').on('click', function(){
        const id = parseInt(this.getAttribute('data-del'),10);
        if(confirm('Delete this follow-up?')){
          ancDelete('anc_followup', id, function(err){ if(err){ alert(err); return; } loadFollowups(); });
        }
      });
      $tb.find('button[data-edit]').on('click', function(){
        const ecid = parseInt(this.getAttribute('data-edit')||'0',10);
        editFollowupPackage(ecid);
      });
      $tb.find('button[data-view]').on('click', function(){
        const cid = parseInt(this.getAttribute('data-cid')||'0',10);
        showFollowupView(cid);
      });
    });
  }

  function editFollowupPackage(cid){
    if(!cid){ alert('No consultation id'); return; }
    const pid = ancGetPatientId();
    const $f = $('#form-followup-package');
    if($f[0] && $f[0].reset) $f[0].reset();
    $f.find('[name=consultation_id]').val(cid);
    $('#pkg-pid').text(pid||'');
    $('#pkg-cid').text(cid||'');
    ancList('anc_followup', {patient_id: pid, consultation_id: cid}, function(err, rows){ if(rows && rows.length){ const r=rows[0];
      $f.find('[name=anc_followup_id]').val(r.anc_followup_id||'');
      $f.find('[name=visit_type]').val(r.visit_type||'');
      $f.find('[name=visit_label]').val(r.visit_label||'');
      $f.find('[name=followup_date]').val(r.followup_date||'');
      $f.find('[name=rendezvous]').val(r.rendezvous||'');
      $f.find('[name=practitioner]').val(r.practitioner||'');
      $f.find('[name=practitioner_name]').val(r.practitioner_name||'');
      $f.find('[name=consultation_type]').val(r.consultation_type||'');
      $f.find('[name=is_risky]').val(r.is_risky||'');
      $f.find('[name=health_concern_details]').val(r.health_concern_details||'');
    }});
    ancList('anc_ultrasound', {patient_id: pid, consultation_id: cid}, function(err, rows){ if(rows && rows.length){ const r=rows[0];
      $f.find('[name=anc_ultrasound_id]').val(r.anc_ultrasound_id||'');
      $f.find('[name=us_lmp]').val(r.lmp||'');
      $f.find('[name=us_edd]').val(r.edd||'');
      $f.find('[name=us_pregnancy_weeks]').val(r.pregnancy_weeks||'');
      $f.find('[name=us_ultrasound]').val(r.ultrasound||'');
      $f.find('[name=us_ultrasound_results]').val(r.ultrasound_results||'');
    }});
    ancList('anc_vitals', {patient_id: pid, consultation_id: cid}, function(err, rows){ if(rows && rows.length){ const r=rows[0];
      $f.find('[name=anc_vitals_id]').val(r.anc_vitals_id||'');
      $f.find('[name=vt_temperature]').val(r.temperature||'');
      $f.find('[name=vt_height_cm]').val(r.height_cm||'');
      $f.find('[name=vt_weight_kg]').val(r.weight_kg||'');
      $f.find('[name=vt_bmi]').val(r.bmi||'');
      $f.find('[name=vt_muac_cm]').val(r.muac_cm||'');
      $f.find('[name=vt_rr]').val(r.rr||'');
      $f.find('[name=vt_hr]').val(r.hr||'');
      $f.find('[name=vt_bp]').val(r.bp||'');
      $f.find('[name=vt_fundal_height_cm]').val(r.fundal_height_cm||'');
      $f.find('[name=vt_fetal_presentation]').val(r.fetal_presentation||'');
      $f.find('[name=vt_fetal_heartbeat_bpm]').val(r.fetal_heartbeat_bpm||'');
      $f.find('[name=vt_fetal_movement]').val(r.fetal_movement||'');
    }});
    ancList('anc_lab_panel', {patient_id: pid, consultation_id: cid}, function(err, rows){ if(rows && rows.length){ const r=rows[0];
      $f.find('[name=anc_lab_panel_id]').val(r.anc_lab_panel_id||'');
      const keys=['glucosuria','albuminuria','hiv_mother','rpr_mother','hepatitis_b','rbc','ecbu','gs_rhesus','hemoglobin','malaria','hiv_father','rpr_father','hepatitis_c','wbc','glycemia','platelets'];
      keys.forEach(k=>{ $f.find(`[name=lp_${k}]`).val(r[k]||''); });
      $f.find('[name=lp_additional_info]').val(r.additional_info||'');
    }});
    ancList('anc_prevention_education', {patient_id: pid, consultation_id: cid}, function(err, rows){ if(rows && rows.length){ const r=rows[0];
      $f.find('[name=anc_prevention_education_id]').val(r.anc_prevention_education_id||'');
      ['iron_folic','mebendazole','uti_treatment','mms','calcium','mosquito_net'].forEach(k=>{ $f.find(`[name=pe_${k}]`).val(r[k]||''); });
      $f.find('[name=pe_visit_completed]').val(r.visit_completed||'0');
    }});
    $f.show();
  }

  function showFollowupPackage(){
    const $f = $('#form-followup-package');
    if($f[0] && $f[0].reset) $f[0].reset();
    $f.find('[name=consultation_id]').val(ancGetConsultationId()||'');
    $('#pkg-pid').text(ancGetPatientId()||'');
    $('#pkg-cid').text(ancGetConsultationId()||'');
    $f.show();
  }
  function hideFollowupPackage(){ $('#form-followup-package').hide(); }

  function bindFollowupPackage(){
    $('#form-followup-package').on('submit', function(e){
      e.preventDefault();
      const pid = ancGetPatientId(); if(!pid){ alert('No patient.'); return; }
      const cid = ancGetConsultationId(); if(!cid){ alert('No active consultation set. Please set active visit.'); return; }
      const fd = Object.fromEntries(new FormData(this).entries());
      const fu = { consultation_id: cid, patient_id: pid, visit_type: fd.visit_type, health_concern_details: fd.health_concern_details, visit_label: fd.visit_label, followup_date: fd.followup_date, rendezvous: fd.rendezvous, practitioner: fd.practitioner, practitioner_name: fd.practitioner_name, consultation_type: fd.consultation_type, is_risky: fd.is_risky };
      if(fd.anc_followup_id) fu['anc_followup_id'] = parseInt(fd.anc_followup_id,10);
      const us = { consultation_id: cid, patient_id: pid, lmp: fd.us_lmp, edd: fd.us_edd, pregnancy_weeks: fd.us_pregnancy_weeks, ultrasound: fd.us_ultrasound, ultrasound_results: fd.us_ultrasound_results };
      if(fd.anc_ultrasound_id) us['anc_ultrasound_id'] = parseInt(fd.anc_ultrasound_id,10);
      const vt = { consultation_id: cid, patient_id: pid, temperature: fd.vt_temperature, height_cm: fd.vt_height_cm, weight_kg: fd.vt_weight_kg, bmi: fd.vt_bmi, muac_cm: fd.vt_muac_cm, rr: fd.vt_rr, hr: fd.vt_hr, bp: fd.vt_bp, fundal_height_cm: fd.vt_fundal_height_cm, fetal_presentation: fd.vt_fetal_presentation, fetal_heartbeat_bpm: fd.vt_fetal_heartbeat_bpm, fetal_movement: fd.vt_fetal_movement };
      if(fd.anc_vitals_id) vt['anc_vitals_id'] = parseInt(fd.anc_vitals_id,10);
      const lp = { consultation_id: cid, patient_id: pid };
      ['glucosuria','albuminuria','hiv_mother','rpr_mother','hepatitis_b','rbc','ecbu','gs_rhesus','hemoglobin','malaria','hiv_father','rpr_father','hepatitis_c','wbc','glycemia','platelets'].forEach(k=>{ lp[k] = fd['lp_'+k]||''; });
      lp['additional_info'] = fd['lp_additional_info']||'';
      if(fd.anc_lab_panel_id) lp['anc_lab_panel_id'] = parseInt(fd.anc_lab_panel_id,10);
      const pe = { consultation_id: cid, patient_id: pid };
      ['iron_folic','mebendazole','uti_treatment','mms','calcium','mosquito_net'].forEach(k=>{ pe[k] = fd['pe_'+k]||''; });
      pe['visit_completed'] = fd['pe_visit_completed']||0;
      if(fd.anc_prevention_education_id) pe['anc_prevention_education_id'] = parseInt(fd.anc_prevention_education_id,10);
      ancSave('anc_followup', fu, function(err){ if(err){ alert(err); return; }
        ancSave('anc_ultrasound', us, function(err2){ if(err2){ alert(err2); return; }
          ancSave('anc_vitals', vt, function(err3){ if(err3){ alert(err3); return; }
            ancSave('anc_lab_panel', lp, function(err4){ if(err4){ alert(err4); return; }
              ancSave('anc_prevention_education', pe, function(err5){ if(err5){ alert(err5); return; }
                hideFollowupPackage(); loadFollowups();
              });
            });
          });
        });
      });
    });
  }

  function showFollowupView(cid){
    if(!cid){ alert('No consultation id'); return; }
    const pid = ancGetPatientId();
    const modalId = 'anc-followup-view';
    const existing = document.getElementById(modalId);
    if(existing) existing.remove();
    const html = `
    <div class="modal fade" id="${modalId}" tabindex="-1">
      <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">ANC Follow-up Details</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="row g-3" id="${modalId}-body">
              <div class="col-12 text-muted">Loading...</div>
            </div>
          </div>
          <div class="modal-footer">
            <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          </div>
        </div>
      </div>
    </div>`;
    document.body.insertAdjacentHTML('beforeend', html);
    const $body = $('#'+modalId+'-body').empty();

    // Specs define label and order per section
    const SPECS = {
      followup: [
        ['visit_type','Visit Type'],['visit_label','Visit'],['followup_date','Date'],['rendezvous','Rendezvous'],
        ['practitioner','Practitioner'],['practitioner_name','Practitioner Name'],['consultation_type','Consultation Type'],['is_risky','Risky'],['health_concern_details','Health Concern']
      ],
      ultrasound: [
        ['lmp','LMP'],['edd','EDD'],['pregnancy_weeks','Pregnancy Week(s)'],['ultrasound','Ultrasound'],['ultrasound_results','Results'],
        ['preg_location','Pregnancy location'],['fhr_present','FHR Present'],['fhr_value','FHR'],['fetuses_count','Fetuses'],
        ['fetal_presentation','Fetal Presentation'],['placental_location','Placental Location'],['estimated_fetal_weight','Est. Fetal Weight'],
        ['crown_rump_length','Crown Rump Length'],['afi_cm','AFI (cm)'],['est_gest_age','Est. Gestational Age'],['ultrasound_edd','US EDD']
      ],
      vitals: [
        ['temperature','Temperature'],['height_cm','Height (cm)'],['weight_kg','Weight (kg)'],['bmi','BMI'],['bmi_status','BMI Status'],
        ['muac_cm','MUAC (cm)'],['rr','Respiratory Rate'],['hr','Heart Rate'],['bp','Blood Pressure'],['bp_status','BP Status'],
        ['fundal_height_cm','Fundal Height (cm)'],['fetal_presentation','Fetal Presentation'],['fetal_heartbeat_bpm','Fetal heart beat (b/min)'],['fetal_movement','Fetal movement']
      ],
      lab_panel: [
        ['glucosuria','Glucosuria'],['albuminuria','Albuminuria'],['hiv_mother','HIV (Mother)'],['rpr_mother','RPR (Mother)'],
        ['hepatitis_b','Hepatitis B'],['rbc','RBC'],['ecbu','ECBU'],['gs_rhesus','GS Rhesus'],['hemoglobin','Hemoglobin'],['malaria','Malaria'],
        ['hiv_father','HIV (Father)'],['rpr_father','RPR (Father)'],['hepatitis_c','Hepatitis C'],['wbc','WBC'],['glycemia','Glycemia'],['platelets','Platelets'],
        ['additional_info','Additional Information']
      ],
      prevent: [
        ['iron_folic','Iron/Folic'],['mebendazole','Mebendazole'],['uti_treatment','UTI Treatment'],['mms','MMS'],['calcium','Calcium'],['mosquito_net','Mosquito Net'],
        ['visit_completed','Visit Completed'],['edu_family_planning','Edu: Family planning'],['edu_ppfp','Edu: Post partum FP'],
        ['edu_malaria_prevention','Edu: Malaria Prevention'],['edu_hiv_prevention','Edu: HIV Prevention'],['edu_nutrition','Edu: Nutrition'],
        ['edu_birth_preparedness','Edu: Birth Preparedness'],['edu_anc_calendar','Edu: ANC Calendar'],['edu_preg_complications','Edu: Pregnancy complications'],
        ['edu_danger_signs','Edu: Danger signs'],['edu_mental_health','Edu: Mental health'],['edu_avoid_violence','Edu: Avoid domestic violence'],
        ['edu_avoid_tobacco_alcohol_meds','Edu: Avoid tobacco/alcohol/meds'],['edu_caffeine','Edu: Caffeine prevention'],['edu_hygiene','Edu: Hygiene'],
        ['vital_signs_fetched','Vital Signs Fetched']
      ]
    };

    function sectionCard(title, obj, spec){
      if(!obj) return `<div class="col-12"><div class="card"><div class="card-header">${title}</div><div class="card-body"><em>No records</em></div></div></div>`;
      const rows = spec.map(([k,label])=>{
        const v = (obj[k] ?? '') === null ? '' : (obj[k] ?? '');
        return `<div class="col-md-6"><div class="d-flex flex-column mb-2">
                  <div class="text-muted small">${label}</div>
                  <div class="fw-semibold">${String(v)}</div>
                </div></div>`;
      }).join('');
      return `<div class="col-12"><div class="card"><div class="card-header">${title}</div><div class="card-body"><div class="row">${rows}</div></div></div></div>`;
    }

    // Load and render all sections
    ancList('anc_followup', {patient_id: pid, consultation_id: cid}, function(err, rows){ $body.append(sectionCard('Follow-up', rows && rows[0], SPECS.followup)); });
    ancList('anc_ultrasound', {patient_id: pid, consultation_id: cid}, function(err, rows){ $body.append(sectionCard('Ultrasound', rows && rows[0], SPECS.ultrasound)); });
    ancList('anc_vitals', {patient_id: pid, consultation_id: cid}, function(err, rows){ $body.append(sectionCard('Vitals', rows && rows[0], SPECS.vitals)); });
    ancList('anc_lab_panel', {patient_id: pid, consultation_id: cid}, function(err, rows){ $body.append(sectionCard('Lab Panel', rows && rows[0], SPECS.lab_panel)); });
    ancList('anc_prevention_education', {patient_id: pid, consultation_id: cid}, function(err, rows){ $body.append(sectionCard('Prevention & Education', rows && rows[0], SPECS.prevent)); });

    const m = new bootstrap.Modal(document.getElementById(modalId));
    m.show();
  }

  document.getElementById('lmp').addEventListener('change', function() {
    const lmpDate = new Date(this.value);
    if (isNaN(lmpDate)) return;

    // Calculate EDD = LMP + 280 days (40 weeks)
    const eddDate = new Date(lmpDate);
    eddDate.setDate(eddDate.getDate() + 280);

    // Calculate pregnancy weeks
    const today = new Date();
    const diffInMs = today - lmpDate;
    const weeks = Math.floor(diffInMs / (7 * 24 * 60 * 60 * 1000));

    // Update fields
    document.getElementById('pregnancy_weeks_day').value = weeks >= 0 ? weeks : 0;
    document.getElementById('edd').value = eddDate.toISOString().split('T')[0];
  });

  document.addEventListener("DOMContentLoaded", function() {
    const ultrasoundSelect = document.getElementById("ultrasound");
    const ultrasoundSection = document.getElementById("ultrasound-section");
    const fhrSelect = document.getElementById("fhr_present");
    const fhrValueSection = document.getElementById("fhr-value-section");

    // Show/hide ultrasound section
    ultrasoundSelect.addEventListener("change", function() {
      if (this.value === "Yes") {
        ultrasoundSection.style.display = "block";
      } else {
        ultrasoundSection.style.display = "none";
      }
    });

    // Show/hide FHR value field
    fhrSelect.addEventListener("change", function() {
      if (this.value === "Yes") {
        fhrValueSection.style.display = "block";
      } else {
        fhrValueSection.style.display = "none";
      }
    });

    const heightInput = document.getElementById("height_cm");
    const weightInput = document.getElementById("weight_kg");
    const bmiInput = document.getElementById("bmi");
    const bmiStatusInput = document.getElementById("bmi_status");
    const bpInput = document.getElementById("bp");
    const bpStatusInput = document.getElementById("bp_status");

    // Calculate BMI and Status
    function calculateBMI() {
      const height = parseFloat(heightInput.value);
      const weight = parseFloat(weightInput.value);
      if (height > 0 && weight > 0) {
        const bmi = weight / Math.pow(height / 100, 2);
        bmiInput.value = bmi.toFixed(1);

        let status = "";
        if (bmi < 18.5) status = "Underweight";
        else if (bmi < 25) status = "Normal";
        else if (bmi < 30) status = "Overweight";
        else status = "Obese";
        bmiStatusInput.value = status;
      } else {
        bmiInput.value = "";
        bmiStatusInput.value = "";
      }
    }

    heightInput.addEventListener("input", calculateBMI);
    weightInput.addEventListener("input", calculateBMI);

    // Calculate Blood Pressure Status
    function calculateBPStatus() {
      const bp = bpInput.value.trim();
      if (bp.includes("/")) {
        const [systolic, diastolic] = bp.split("/").map(v => parseInt(v));
        if (systolic && diastolic) {
          let status = "";
          if (systolic < 90 || diastolic < 60) status = "Low Blood Pressure";
          else if (systolic < 120 && diastolic < 80) status = "Normal";
          else if (systolic < 140 && diastolic < 90) status = "Pre-hypertension";
          else status = "High Blood Pressure";
          bpStatusInput.value = status;
        } else {
          bpStatusInput.value = "";
        }
      } else {
        bpStatusInput.value = "";
      }
    }

    bpInput.addEventListener("input", calculateBPStatus);
  });
</script>