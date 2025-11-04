<?php // anc_pregnancy_summary.php — One row per pregnancy (anc_pregnancy) ?>
<div class="card shadow-sm">
  <div class="card-header d-flex align-items-center">
    <i class="fas fa-baby-carriage me-2"></i>
    <strong>Pregnancy Summary</strong>
    <span class="ms-2 badge bg-info">Baseline + Outcome</span>
  </div>

  <div class="card-body">
    <form id="form-anc-pregnancy" class="row row-cols-1 row-cols-md-2 g-3" data-section="anc_pregnancy">
      <input type="hidden" name="patient_id" value="<?= htmlspecialchars($code) ?>">
      <input type="hidden" name="pregnancy_id" id="pregnancy_id" value="">

      <div>
        <label class="form-label">Registration Date</label>
        <input type="date" class="form-control" name="registration_date" value="<?= htmlspecialchars($date) ?>">
      </div>

      <div>
        <label class="form-label">Marital Status</label>
        <select class="form-select" name="marital_status">
          <option value="">—</option>
          <?php foreach (['single','married','separated','widowed','divorced','cohabitant'] as $opt): ?>
            <option value="<?= $opt ?>"><?= ucfirst(str_replace('_',' ',$opt)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label class="form-label">Religion</label>
        <select class="form-select" name="religion" id="religion">
          <option value="">—</option>
          <?php foreach (['catholic','protestant','adventist','muslim','traditional','jehovahs_witness','other','no_religion'] as $opt): ?>
            <option value="<?= $opt ?>"><?= ucfirst(str_replace('_',' ',$opt)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div id="wrap-specify-religion" class="d-none">
        <label class="form-label">Specify Religion</label>
        <input type="text" class="form-control" name="specify_religion" placeholder="If 'Other'">
      </div>

      <div>
        <label class="form-label">Gravida (G)</label>
        <input type="number" min="0" class="form-control" name="gravida_g" value="0">
      </div>

      <div>
        <label class="form-label">Parity (P)</label>
        <input type="number" min="0" class="form-control" name="parity_p" value="0">
      </div>

      <div>
        <label class="form-label">Abortions</label>
        <input type="number" min="0" class="form-control" name="abortions" value="0">
      </div>

      <div>
        <label class="form-label">Living Children</label>
        <input type="number" min="0" class="form-control" name="living_children" value="0">
      </div>

      <div>
        <label class="form-label">Last Menstrual Period (LMP)</label>
        <input type="date" class="form-control" name="lmp">
      </div>

      <div>
        <label class="form-label">EDD (Estimated)</label>
        <input type="date" class="form-control" name="edd">
      </div>

      <div>
        <label class="form-label">GA (weeks) at Booking</label>
        <input type="number" min="0" class="form-control" name="gest_age_weeks">
      </div>

      <div>
        <label class="form-label">Blood Group</label>
        <select class="form-select" name="blood_group">
          <option value="">—</option>
          <?php foreach (['A+','A-','AB+','AB-','B+','B-','O+','O-'] as $bg): ?>
            <option value="<?= $bg ?>"><?= $bg ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label class="form-label">Accompanied by Partner?</label>
        <select class="form-select" name="accompanied_by_partner">
          <option value="no">No</option>
          <option value="yes">Yes</option>
        </select>
      </div>

      <div>
        <label class="form-label">Partner HIV Status</label>
        <select class="form-select" name="partner_hiv_status">
          <option value="">—</option>
          <?php foreach (['negative','positive','unknown','not_done'] as $opt): ?>
            <option value="<?= $opt ?>"><?= ucfirst(str_replace('_',' ',$opt)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label class="form-label">Partner FP Acceptance</label>
        <select class="form-select" name="partner_fp_acceptance">
          <option value="">—</option>
          <option value="no">No</option>
          <option value="yes">Yes</option>
        </select>
      </div>

      <?php
        // Yes/No dropdown fields with optional details
        $yn = [
          'surgical_history_or_cervical_trauma_or_cerclage' => 'Surgical/Cervical trauma/Cerclage',
          'history_of_gynecological_problem' => 'Gynecological problems',
          'history_lung_disease' => 'Lung disease',
          'alcohol_consumption' => 'Alcohol use',
          'tobacco_use' => 'Tobacco use',
          'medical_allergies' => 'Medical allergies',
          'mental_illness' => 'Mental illness',
          'history_of_diabetes' => 'Diabetes history',
          'current_diabetes_med' => 'On diabetes medication',
          'history_hypertension_or_current' => 'Hypertension (history/current)',
          'current_hypertension_med' => 'On hypertension medication',
          'history_kidney_problems' => 'Kidney problems',
          'heart_disease_history' => 'Heart disease history',
        ];
      ?>

      <?php foreach ($yn as $name => $label): ?>
        <div>
          <label class="form-label"><?= $label ?></label>
          <select class="form-select" name="<?= $name ?>" data-yes-toggle="<?= $name ?>">
            <option value="no" selected>No</option>
            <option value="yes">Yes</option>
          </select>
        </div>
      <?php endforeach; ?>

      <div id="wrap-specified_diabetes_med" class="d-none">
        <label class="form-label">Specify Diabetes Medication</label>
        <input type="text" class="form-control" name="specified_diabetes_med" placeholder="e.g., Metformin 500mg">
      </div>

      <div id="wrap-specified_hypertension_med" class="d-none">
        <label class="form-label">Specify Hypertension Medication</label>
        <input type="text" class="form-control" name="specified_hypertension_med" placeholder="e.g., Methyldopa 250mg">
      </div>

      <div id="wrap-clarified_heart_disease" class="d-none">
        <label class="form-label">Clarify Heart Disease</label>
        <input type="text" class="form-control" name="clarified_heart_disease" placeholder="e.g., Rheumatic valve disease">
      </div>

      <div class="col-12"><hr></div>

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
        <div>
          <label class="form-label"><?= $label ?></label>
          <select class="form-select" name="<?= $name ?>">
            <option value="no" selected>No</option>
            <option value="yes">Yes</option>
          </select>
        </div>
      <?php endforeach; ?>

      <div class="col-12"><hr></div>

      <div>
        <label class="form-label">Patient Status</label>
        <select class="form-select" name="patient_status">
          <option value="">—</option>
          <?php foreach (['discharged','following','on_antiretrovirals','patient_cured','patient_defaulted','patient_died','patient_transferred_out','patient_lost_to_follow_up'] as $opt): ?>
            <option value="<?= $opt ?>"><?= ucfirst(str_replace('_',' ',$opt)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label class="form-label">Discharge Date</label>
        <input type="date" class="form-control" name="discharge_date">
      </div>

      <div class="col-12">
        <label class="form-label">Clinical Summary</label>
        <textarea class="form-control" rows="2" name="clinical_summary" placeholder="Key notes for discharge/outcome"></textarea>
      </div>

      <div class="col-12 d-flex gap-2 mt-2">
        <button type="button" class="btn btn-primary" id="save-anc-pregnancy"><i class="fas fa-save me-2"></i>Save Pregnancy</button>
        <button type="button" class="btn btn-outline-secondary" id="refresh-anc-pregnancy"><i class="fas fa-sync me-2"></i>Reload</button>
      </div>
    </form>
  </div>
</div>

<script>
// Bootstrap tooltips
document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el));

// Toggle: religion "other"
(function(){
  const rel = document.getElementById('religion');
  const wrapOther = document.getElementById('wrap-specify-religion');
  function toggleOther(){ wrapOther.classList.toggle('d-none', rel.value !== 'other'); }
  rel?.addEventListener('change', toggleOther); toggleOther();
})();

// Toggle extra fields when Yes is selected in dropdowns
(function(){
  function bindYes(selectName, wrapperId){
    const sel = document.querySelector(`select[name="${selectName}"]`);
    const wrap = document.getElementById(wrapperId);
    if (!sel || !wrap) return;
    const update = ()=> wrap.classList.toggle('d-none', sel.value !== 'yes');
    sel.addEventListener('change', update); update();
  }
  bindYes('current_diabetes_med','wrap-specified_diabetes_med');
  bindYes('current_hypertension_med','wrap-specified_hypertension_med');
  bindYes('heart_disease_history','wrap-clarified_heart_disease');
})();

// Save & Load
(function(){
  const form = document.getElementById('form-anc-pregnancy');
  const saveBtn = document.getElementById('save-anc-pregnancy');
  const reloadBtn = document.getElementById('refresh-anc-pregnancy');
  const pregIdEl = document.getElementById('pregnancy_id');

  async function loadPregnancy(){
      if (!CLIENT_ID) {
          console.error('No client ID available');
          return;
      }
    const res = await fetch(`../php/get_pregnancy.php?client=${encodeURIComponent(CLIENT_ID)}`);
    if(!res.ok) return;
    const data = await res.json();
    if (data && data.pregnancy) {
      pregIdEl.value = data.pregnancy.id || '';
      for (const [k,v] of Object.entries(data.pregnancy)) {
        const el = form.querySelector(`[name="${k}"]`);
        if(!el) continue;
        if (el.tagName === 'SELECT') el.value = v ?? '';
        else if (el.type === 'date' || el.type === 'number' || el.type === 'text' || el.tagName==='TEXTAREA') el.value = v ?? '';
      }
      // trigger the conditional show
      document.querySelectorAll('select[data-yes-toggle]').forEach(s=>s.dispatchEvent(new Event('change')));
      document.getElementById('religion')?.dispatchEvent(new Event('change'));
    }
  }

  function toJSON(form){
    const fd = new FormData(form);
    const obj = {};
    fd.forEach((v,k)=>obj[k]=v);
    obj.patient_id = CLIENT_ID;
    return obj;
  }

  async function savePregnancy(){
    const payload = toJSON(form);
    const res = await fetch(`../phpsave_pregnancy.php`, {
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
