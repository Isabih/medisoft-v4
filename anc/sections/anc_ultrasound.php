<?php // anc_ultrasound.php — anc_ultrasound per visit ?>
<div class="card shadow-sm">
  <div class="card-header"><i class="fas fa-wave-square me-2"></i><strong>Ultrasound</strong></div>
  <div class="card-body">
    <form id="form-anc-ultrasound" data-section="anc_ultrasound">
      <input type="hidden" name="visit_id" id="us_visit_id" value="">

      <div class="row g-3">
        <div class="col-md-3">
          <label class="form-label">Done?</label>
          <div class="btn-group w-100">
            <input class="btn-check" type="radio" name="done" id="us_done_no" value="no" checked>
            <label class="btn btn-outline-secondary" for="us_done_no">No</label>
            <input class="btn-check" type="radio" name="done" id="us_done_yes" value="yes">
            <label class="btn btn-outline-primary" for="us_done_yes">Yes</label>
          </div>
        </div>
        <div class="col-md-9">
          <label class="form-label">Results (summary)</label>
          <input class="form-control" type="text" name="results" placeholder="Short summary">
        </div>

        <div class="col-md-3">
          <label class="form-label">Pregnancy Location</label>
          <select class="form-select" name="pregnancy_location">
            <option value="">—</option>
            <?php foreach(['intrauterine','ectopic','not_visualized'] as $v): ?>
              <option value="<?= $v ?>"><?= ucfirst(str_replace('_',' ',$v)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-3">
          <label class="form-label">Fetal Heart Activity</label>
          <div class="btn-group w-100">
            <input class="btn-check" type="radio" name="fetal_heart_activity" id="fha_no" value="no" checked>
            <label class="btn btn-outline-secondary" for="fha_no">No</label>
            <input class="btn-check" type="radio" name="fetal_heart_activity" id="fha_yes" value="yes">
            <label class="btn btn-outline-primary" for="fha_yes">Yes</label>
          </div>
        </div>

        <div class="col-md-2">
          <label class="form-label"># Fetuses</label>
          <input type="number" class="form-control" name="number_of_fetuses" min="1">
        </div>

        <div class="col-md-4">
          <label class="form-label">Fetal Presentation</label>
          <select class="form-select" name="fetal_presentation">
            <option value="">—</option>
            <?php foreach(['cephalic','breech','transverse','oblique','unknown'] as $v): ?>
              <option value="<?= $v ?>"><?= ucfirst($v) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-4">
          <label class="form-label">Placental Location</label>
          <select class="form-select" name="placental_location">
            <option value="">—</option>
            <?php foreach(['fundal','anterior','posterior','low_lying','placenta_previa'] as $v): ?>
              <option value="<?= $v ?>"><?= ucfirst(str_replace('_',' ',$v)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-3">
          <label class="form-label">EFW (grams)</label>
          <input type="number" class="form-control" name="estimated_fetal_weight_grams" min="0">
        </div>

        <div class="col-md-3">
          <label class="form-label">CRL (mm)</label>
          <input type="number" step="0.1" class="form-control" name="crown_rump_length_mm" min="0">
        </div>

        <div class="col-md-3">
          <label class="form-label">AFI (cm)</label>
          <input type="number" step="0.1" class="form-control" name="amniotic_fluid_index_cm" min="0">
        </div>

        <div class="col-md-3">
          <label class="form-label">US Estimated GA</label>
          <input type="text" class="form-control" name="estimated_gestational_age" placeholder="e.g., 32w + 4d">
        </div>

        <div class="col-md-3">
          <label class="form-label">US EDD</label>
          <input type="date" class="form-control" name="ultrasound_edd">
        </div>
      </div>

      <div class="mt-3 d-flex gap-2">
        <button type="button" class="btn btn-primary" id="save-anc-ultrasound"><i class="fas fa-save me-2"></i>Save Ultrasound</button>
        <button type="button" class="btn btn-outline-secondary" id="new-anc-ultrasound"><i class="fas fa-plus me-2"></i>New Row</button>
      </div>
    </form>

    <hr class="my-4">
    <h6 class="text-uppercase text-muted"><i class="fas fa-list me-2"></i>Ultrasound History</h6>
    <div class="table-responsive">
      <table class="table table-sm">
        <thead class="table-light">
          <tr><th>Date</th><th>Summary</th><th>EFW</th><th>GA</th><th>EDD</th><th></th></tr>
        </thead>
        <tbody id="us-rows"></tbody>
      </table>
    </div>
  </div>
</div>

<script>
(function(){
  const form = document.getElementById('form-anc-ultrasound');
  const visitIdEl = document.getElementById('us_visit_id');

  function formJSON(){
    const fd = new FormData(form), o={};
    fd.forEach((v,k)=>o[k]=v);
    o.client_id = CLIENT_ID;
    return o;
  }

  async function ensureVisit(){
    // get the latest/active visit context for this patient & date
    const res = await fetch(`${BASE_URL}APIs/anc/get_active_visit.php?client=${CLIENT_ID}&date=${VISIT_DATE}`);
    const out = await res.json().catch(()=>({}));
    if (out && out.visit_id) visitIdEl.value = out.visit_id;
  }

  async function saveUS(){
    const res = await fetch(`${BASE_URL}APIs/anc/save_ultrasound.php`, {
      method:'POST', headers:{'Content-Type':'application/json'},
      body: JSON.stringify(formJSON())
    });
    const j = await res.json().catch(()=>({}));
    if (res.ok && j.status==='success'){
      Swal.fire({icon:'success', title:'Saved', timer:1200, showConfirmButton:false});
      listUS();
      form.reset();
    } else {
      Swal.fire({icon:'error', title:'Save failed', text:j.message||'Unknown error'});
    }
  }

  async function listUS(){
    const res = await fetch(`${BASE_URL}APIs/anc/list_ultrasound.php?client=${CLIENT_ID}`);
    const data = await res.json().catch(()=>({rows:[]}));
    const tbody = document.getElementById('us-rows'); tbody.innerHTML='';
    (data.rows||[]).forEach(r=>{
      const tr=document.createElement('tr');
      tr.innerHTML = `<td>${r.created_at?.slice(0,10)||''}</td>
                      <td>${r.results||''}</td>
                      <td>${r.estimated_fetal_weight_grams||''}</td>
                      <td>${r.estimated_gestational_age||''}</td>
                      <td>${r.ultrasound_edd||''}</td>
                      <td><button class="btn btn-sm btn-outline-primary" data-id="${r.id}"><i class="fas fa-edit"></i></button></td>`;
      // add edit loader if you wish
      tbody.appendChild(tr);
    });
  }

  document.getElementById('save-anc-ultrasound').addEventListener('click', saveUS);
  document.getElementById('new-anc-ultrasound').addEventListener('click', ()=>form.reset());
  ensureVisit().then(listUS);
})();
</script>
