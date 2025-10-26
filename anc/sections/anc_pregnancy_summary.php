<?php
// anc_pregnancy_summary.php
// One row per pregnancy (anc_pregnancy)

?>
<div class="card shadow-sm">
  <div class="card-header d-flex align-items-center">
    <i class="fas fa-baby-carriage me-2"></i>
    <strong>Pregnancy Summary</strong>
    <span class="ms-2 badge bg-info">Baseline + Outcome</span>
  </div>
  <div class="card-body">
    <form id="form-anc-pregnancy" data-section="anc_pregnancy">
      <input type="hidden" name="patient_id" value="<?= htmlspecialchars($code) ?>">
      <input type="hidden" name="pregnancy_id" id="pregnancy_id" value="">

      <div class="row g-3">
        <div class="col-md-3">
          <label class="form-label">Registration Date</label>
          <input type="date" class="form-control" name="registration_date" value="<?= htmlspecialchars($date) ?>">
        </div>

        <div class="col-md-3">
          <label class="form-label">Marital Status <i class="far fa-question-circle text-muted" data-bs-toggle="tooltip" title="Current civil status."></i></label>
          <select class="form-select" name="marital_status">
            <option value="">—</option>
            <?php foreach (['single','married','separated','widowed','divorced','cohabitant'] as $opt): ?>
              <option value="<?= $opt ?>"><?= ucfirst(str_replace('_',' ',$opt)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-3">
          <label class="form-label">Religion</label>
          <select class="form-select" name="religion" id="religion">
            <option value="">—</option>
            <?php foreach (['catholic','protestant','adventist','muslim','traditional','jehovahs_witness','other','no_religion'] as $opt): ?>
              <option value="<?= $opt ?>"><?= ucfirst(str_replace('_',' ',$opt)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-3 d-none" id="wrap-specify-religion">
          <label class="form-label">Specify Religion</label>
          <input type="text" class="form-control" name="specify_religion" placeholder="If 'Other'">
        </div>

        <div class="col-md-2">
          <label class="form-label">Gravida (G)</label>
          <input type="number" min="0" class="form-control" name="gravida_g" value="0">
        </div>
        <div class="col-md-2">
          <label class="form-label">Parity (P)</label>
          <input type="number" min="0" class="form-control" name="parity_p" value="0">
        </div>
        <div class="col-md-2">
          <label class="form-label">Abortions</label>
          <input type="number" min="0" class="form-control" name="abortions" value="0">
        </div>
        <div class="col-md-2">
          <label class="form-label">Living Children</label>
          <input type="number" min="0" class="form-control" name="living_children" value="0">
        </div>

        <div class="col-md-3">
          <label class="form-label">Last Menstrual Period (LMP)</label>
          <input type="date" class="form-control" name="lmp">
        </div>
        <div class="col-md-3">
          <label class="form-label">EDD (Estimated)</label>
          <input type="date" class="form-control" name="edd">
        </div>
        <div class="col-md-2">
          <label class="form-label">GA (weeks) at Booking</label>
          <input type="number" min="0" class="form-control" name="gest_age_weeks">
        </div>

        <div class="col-md-3">
          <label class="form-label">Blood Group</label>
          <select class="form-select" name="blood_group">
            <option value="">—</option>
            <?php foreach (['A+','A-','AB+','AB-','B+','B-','O+','O-'] as $bg): ?>
              <option value="<?= $bg ?>"><?= $bg ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-3">
          <label class="form-label">Accompanied by Partner?</label>
          <div class="btn-group w-100" role="group" data-yesno="accompanied_by_partner">
            <input type="radio" class="btn-check" name="accompanied_by_partner" id="acc_no" value="no" checked>
            <label class="btn btn-outline-secondary" for="acc_no">No</label>
            <input type="radio" class="btn-check" name="accompanied_by_partner" id="acc_yes" value="yes">
            <label class="btn btn-outline-primary" for="acc_yes">Yes</label>
          </div>
        </div>

        <div class="col-md-3">
          <label class="form-label">Partner HIV Status</label>
          <select class="form-select" name="partner_hiv_status">
            <option value="">—</option>
            <?php foreach (['negative','positive','unknown','not_done'] as $opt): ?>
              <option value="<?= $opt ?>"><?= ucfirst(str_replace('_',' ',$opt)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-3">
          <label class="form-label">Partner FP Acceptance</label>
          <div class="btn-group w-100" role="group">
            <input type="radio" class="btn-check" name="partner_fp_acceptance" id="pfp_no" value="no" checked>
            <label class="btn btn-outline-secondary" for="pfp_no">No</label>
            <input type="radio" class="btn-check" name="partner_fp_acceptance" id="pfp_yes" value="yes">
            <label class="btn btn-outline-primary" for="pfp_yes">Yes</label>
          </div>
        </div>
      </div>

      <hr class="my-4">

      <h6 class="text-uppercase text-muted"><i class="fas fa-notes-medical me-2"></i>Medical & Obstetric History</h6>
      <div class="row g-3">
        <?php
          $yn_fields = [
            'surgical_history_or_cervical_trauma_or_cerclage' => 'Surgical/Cervical trauma/Cerclage',
            'history_of_gynecological_problem'                => 'Gynecological problems',
            'history_lung_disease'                            => 'Lung disease',
            'alcohol_consumption'                             => 'Alcohol use',
            'tobacco_use'                                     => 'Tobacco use',
            'medical_allergies'                               => 'Medical allergies',
            'mental_illness'                                  => 'Mental illness',
            'history_of_diabetes'                             => 'Diabetes history',
            'current_diabetes_med'                            => 'On diabetes medication',
            'history_hypertension_or_current'                 => 'Hypertension (history/current)',
            'current_hypertension_med'                        => 'On hypertension medication',
            'history_kidney_problems'                         => 'Kidney problems',
            'heart_disease_history'                           => 'Heart disease history',
          ];
        ?>
        <?php foreach ($yn_fields as $name => $label): ?>
          <div class="col-md-3">
            <label class="form-label">
              <?= $label ?>
              <i class="far fa-question-circle text-muted" data-bs-toggle="tooltip" title="<?= $label ?>"></i>
            </label>
            <div class="btn-group w-100" role="group">
              <input type="radio" class="btn-check" name="<?= $name ?>" id="<?= $name ?>_no" value="no" checked>
              <label class="btn btn-outline-secondary" for="<?= $name ?>_no">No</label>
              <input type="radio" class="btn-check" name="<?= $name ?>" id="<?= $name ?>_yes" value="yes">
              <label class="btn btn-outline-primary" for="<?= $name ?>_yes">Yes</label>
            </div>
          </div>
        <?php endforeach; ?>

        <div class="col-md-4 d-none" id="wrap-specified_diabetes_med">
          <label class="form-label">Specify Diabetes Medication</label>
          <input type="text" class="form-control" name="specified_diabetes_med" placeholder="e.g., Metformin 500mg">
        </div>
        <div class="col-md-4 d-none" id="wrap-specified_hypertension_med">
          <label class="form-label">Specify Hypertension Medication</label>
          <input type="text" class="form-control" name="specified_hypertension_med" placeholder="e.g., Methyldopa 250mg">
        </div>
        <div class="col-md-4 d-none" id="wrap-clarified_heart_disease">
          <label class="form-label">Clarify Heart Disease</label>
          <input type="text" class="form-control" name="clarified_heart_disease" placeholder="e.g., Rheumatic valvular disease">
        </div>
      </div>

      <hr class="my-4">

      <h6 class="text-uppercase text-muted"><i class="fas fa-exclamation-triangle me-2"></i>Previous Pregnancy Risk Flags</h6>
      <div class="row g-2">
        <?php
          $prev = [
            'history_premature_delivery' => 'Premature delivery',
            'history_macrosomic_baby' => 'Macrosomic baby',
            'history_fetal_malformations' => 'Fetal malformations',
            'history_pregnancy_hypertension' => 'Pregnancy hypertension',
            'previous_c_section' => 'Previous C-section',
            'multiple_pregnancy_history' => 'Multiple pregnancy',
            'history_stillbirth_or_neonatal_death' => 'Stillbirth / neonatal death',
            'history_bleeding' => 'Antepartum bleeding',
            'recurrent_pregnancy_loss' => 'Recurrent pregnancy loss',
            'used_family_planning' => 'Used family planning',
            'low_birthweight_delivery' => 'Low birth weight delivery',
          ];
        ?>
        <?php foreach ($prev as $name => $label): ?>
          <div class="col-md-3">
            <small class="text-muted"><?= $label ?></small>
            <div class="btn-group w-100" role="group">
              <input type="radio" class="btn-check" name="<?= $name ?>" id="<?= $name ?>_no" value="no" checked>
              <label class="btn btn-outline-secondary btn-sm" for="<?= $name ?>_no">No</label>
              <input type="radio" class="btn-check" name="<?= $name ?>" id="<?= $name ?>_yes" value="yes">
              <label class="btn btn-outline-primary btn-sm" for="<?= $name ?>_yes">Yes</label>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <hr class="my-4">

      <h6 class="text-uppercase text-muted"><i class="fas fa-door-open me-2"></i>Discharge / Outcome</h6>
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Patient Status</label>
          <select class="form-select" name="patient_status">
            <option value="">—</option>
            <?php foreach (['discharged','following','on_antiretrovirals','patient_cured','patient_defaulted','patient_died','patient_transferred_out','patient_lost_to_follow_up'] as $opt): ?>
              <option value="<?= $opt ?>"><?= ucfirst(str_replace('_',' ',$opt)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Discharge Date</label>
          <input type="date" class="form-control" name="discharge_date">
        </div>
        <div class="col-md-5">
          <label class="form-label">Clinical Summary</label>
          <textarea class="form-control" rows="2" name="clinical_summary" placeholder="Key notes for discharge/outcome"></textarea>
        </div>
      </div>

      <div class="mt-4 d-flex gap-2">
        <button type="button" class="btn btn-primary" id="save-anc-pregnancy"><i class="fas fa-save me-2"></i>Save Pregnancy</button>
        <button type="button" class="btn btn-outline-secondary" id="refresh-anc-pregnancy"><i class="fas fa-sync me-2"></i>Reload</button>
      </div>
    </form>
  </div>
</div>

<script>
// Tooltips
document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el));

// Conditional fields for "other"/"yes"
(function(){
  const rel = document.getElementById('religion');
  const wrapOther = document.getElementById('wrap-specify-religion');
  const toggleOther = () => {
    wrapOther.classList.toggle('d-none', rel.value !== 'other');
  };
  rel?.addEventListener('change', toggleOther);
  toggleOther();

  function yesShow(groupName, wrapperId){
    document.querySelectorAll(`input[name="${groupName}"]`).forEach(r => {
      r.addEventListener('change', () => {
        const yes = document.getElementById(`${groupName}_yes`);
        document.getElementById(wrapperId)?.classList.toggle('d-none', !yes.checked);
      });
    });
    const yes = document.getElementById(`${groupName}_yes`);
    document.getElementById(wrapperId)?.classList.toggle('d-none', !(yes && yes.checked));
  }

  yesShow('current_diabetes_med','wrap-specified_diabetes_med');
  yesShow('current_hypertension_med','wrap-specified_hypertension_med');
  yesShow('heart_disease_history','wrap-clarified_heart_disease');
})();

// Save & Load
(function(){
  const form = document.getElementById('form-anc-pregnancy');
  const saveBtn = document.getElementById('save-anc-pregnancy');
  const reloadBtn = document.getElementById('refresh-anc-pregnancy');
  const pregIdEl = document.getElementById('pregnancy_id');

  async function loadPregnancy(){
    const res = await fetch(`${BASE_URL}APIs/anc/get_pregnancy.php?client=${encodeURIComponent(CLIENT_ID)}`);
    if(!res.ok) return;
    const data = await res.json();
    if (data && data.pregnancy) {
      // fill fields
      pregIdEl.value = data.pregnancy.id || '';
      for (const [k,v] of Object.entries(data.pregnancy)) {
        const el = form.querySelector(`[name="${k}"]`);
        if(!el) continue;
        if (el.type === 'radio') {
          const radio = form.querySelector(`[name="${k}"][value="${v}"]`);
          radio && (radio.checked = true);
        } else {
          el.value = v ?? '';
        }
      }
      // trigger conditional rendering
      const evt = new Event('change');
      document.getElementById('religion')?.dispatchEvent(evt);
      ['current_diabetes_med','current_hypertension_med','heart_disease_history'].forEach(n=>{
        form.querySelector(`[name="${n}"]:checked`)?.dispatchEvent(evt);
      });
    }
  }

  function formToJSON(form){
    const fd = new FormData(form);
    const obj = {};
    fd.forEach((v,k)=>{
      if (obj[k] !== undefined) {
        if (!Array.isArray(obj[k])) obj[k] = [obj[k]];
        obj[k].push(v);
      } else {
        obj[k] = v;
      }
    });
    obj.patient_id = CLIENT_ID;
    return obj;
  }

  async function savePregnancy(){
    const payload = formToJSON(form);
    const res = await fetch(`${BASE_URL}APIs/anc/save_pregnancy.php`, {
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify(payload)
    });
    const out = await res.json().catch(()=>({}));
    if (res.ok && out.status === 'success') {
      pregIdEl.value = out.pregnancy_id || pregIdEl.value;
      Swal.fire({icon:'success', title:'Saved', timer:1200, showConfirmButton:false});
    } else {
      Swal.fire({icon:'error', title:'Save failed', text: out.message || 'Unknown error'});
    }
  }

  saveBtn.addEventListener('click', savePregnancy);
  reloadBtn.addEventListener('click', loadPregnancy);
  loadPregnancy();
})();
</script>
