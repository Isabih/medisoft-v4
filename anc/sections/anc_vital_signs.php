<?php // anc_vital_signs.php — vitals per visit ?>
<div class="card shadow-sm">
  <div class="card-header"><i class="fas fa-heartbeat me-2"></i><strong>Vital Signs</strong></div>
  <div class="card-body">
    <form id="form-anc-vitals" data-section="anc_vital_signs">
      <input type="hidden" name="visit_id" id="vs_visit_id" value="">

      <div class="row g-3">
        <div class="col-md-2"><label class="form-label">Temp (°C)</label><input type="number" step="0.1" class="form-control" name="temperature_c"></div>
        <div class="col-md-2"><label class="form-label">Height (cm)</label><input type="number" step="0.1" class="form-control" name="height_cm"></div>
        <div class="col-md-2"><label class="form-label">Weight (kg)</label><input type="number" step="0.1" class="form-control" name="weight_kg"></div>
        <div class="col-md-2"><label class="form-label">MUAC (cm)</label><input type="number" step="0.1" class="form-control" name="muac_cm"></div>
        <div class="col-md-2"><label class="form-label">Resp Rate</label><input type="number" class="form-control" name="respiratory_rate"></div>
        <div class="col-md-2"><label class="form-label">HR (bpm)</label><input type="number" class="form-control" name="heart_rate"></div>

        <div class="col-md-2"><label class="form-label">BP (e.g. 120/80)</label><input type="text" class="form-control" name="blood_pressure"></div>
        <div class="col-md-2"><label class="form-label">Fundal Height (cm)</label><input type="number" step="0.1" class="form-control" name="fundal_height_cm"></div>
        <div class="col-md-2">
          <label class="form-label">Fetal Presentation</label>
          <select class="form-select" name="fetal_presentation">
            <option value="">—</option>
            <?php foreach(['cephalic','breech','transverse','unknown'] as $v): ?>
              <option value="<?= $v ?>"><?= ucfirst($v) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2"><label class="form-label">Fetal Heart (bpm)</label><input type="number" class="form-control" name="fetal_heart_beat_bpm"></div>
        <div class="col-md-2">
          <label class="form-label">Fetal Movement</label>
          <div class="btn-group w-100">
            <input class="btn-check" type="radio" name="fetal_movement" id="fm_no" value="no" checked>
            <label class="btn btn-outline-secondary" for="fm_no">No</label>
            <input class="btn-check" type="radio" name="fetal_movement" id="fm_yes" value="yes">
            <label class="btn btn-outline-primary" for="fm_yes">Yes</label>
          </div>
        </div>
      </div>

      <div class="mt-3 d-flex gap-2">
        <button type="button" class="btn btn-primary" id="save-anc-vitals"><i class="fas fa-save me-2"></i>Save Vitals</button>
        <button type="button" class="btn btn-outline-secondary" id="new-anc-vitals"><i class="fas fa-plus me-2"></i>New Row</button>
      </div>
    </form>

    <hr class="my-4">
    <h6 class="text-uppercase text-muted"><i class="fas fa-list me-2"></i>Last Records</h6>
    <div class="table-responsive">
      <table class="table table-sm">
        <thead class="table-light"><tr><th>Date</th><th>BP</th><th>T (°C)</th><th>HR</th><th>Fundal</th><th>FHR</th></tr></thead>
        <tbody id="vs-rows"></tbody>
      </table>
    </div>
  </div>
</div>

<script>
(function(){
  const form = document.getElementById('form-anc-vitals');
  const visitIdEl = document.getElementById('vs_visit_id');

  function j(){ const fd=new FormData(form),o={}; fd.forEach((v,k)=>o[k]=v); o.client_id=CLIENT_ID; return o; }

  async function ensureVisit(){
    const res = await fetch(`${BASE_URL}APIs/anc/get_active_visit.php?client=${CLIENT_ID}&date=${VISIT_DATE}`);
    const out = await res.json().catch(()=>({}));
    if (out && out.visit_id) visitIdEl.value = out.visit_id;
  }

  async function save(){
    const res = await fetch(`${BASE_URL}APIs/anc/save_vitals.php`,{
      method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(j())
    });
    const d = await res.json().catch(()=>({}));
    if (res.ok && d.status==='success'){ Swal.fire({icon:'success',title:'Saved',timer:1200,showConfirmButton:false}); list(); form.reset(); }
    else Swal.fire({icon:'error',title:'Save failed',text:d.message||'Unknown error'});
  }

  async function list(){
    const res = await fetch(`${BASE_URL}APIs/anc/list_vitals.php?client=${CLIENT_ID}`);
    const data = await res.json().catch(()=>({rows:[]}));
    const tb = document.getElementById('vs-rows'); tb.innerHTML='';
    (data.rows||[]).forEach(r=>{
      const tr=document.createElement('tr');
      tr.innerHTML = `<td>${r.created_at?.slice(0,10)||''}</td><td>${r.blood_pressure||''}</td>
                      <td>${r.temperature_c||''}</td><td>${r.heart_rate||''}</td><td>${r.fundal_height_cm||''}</td><td>${r.fetal_heart_beat_bpm||''}</td>`;
      tb.appendChild(tr);
    });
  }

  document.getElementById('save-anc-vitals').addEventListener('click', save);
  document.getElementById('new-anc-vitals').addEventListener('click', ()=>form.reset());
  ensureVisit().then(list);
})();
</script>
