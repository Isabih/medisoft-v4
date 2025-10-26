<?php // anc_discharge.php — discharge / outcome fields on anc_pregnancy ?>
<div class="card shadow-sm">
  <div class="card-header"><i class="fas fa-door-open me-2"></i><strong>Discharge / Outcome</strong></div>
  <div class="card-body">
    <form id="form-anc-discharge">
      <input type="hidden" name="pregnancy_id" id="disc_pregnancy_id" value="">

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
          <input type="date" class="form-control" name="discharge_date" value="<?= htmlspecialchars($date) ?>">
        </div>
        <div class="col-md-5">
          <label class="form-label">Clinical Summary</label>
          <textarea class="form-control" rows="2" name="clinical_summary" placeholder="Outcome summary, follow-up notes"></textarea>
        </div>
      </div>

      <div class="mt-3 d-flex gap-2">
        <button type="button" class="btn btn-primary" id="save-disc"><i class="fas fa-save me-2"></i>Save</button>
        <button type="button" class="btn btn-outline-secondary" id="reload-disc"><i class="fas fa-sync me-2"></i>Reload</button>
      </div>
    </form>
  </div>
</div>

<script>
(function(){
  const form = document.getElementById('form-anc-discharge');
  const pregEl = document.getElementById('disc_pregnancy_id');

  function j(){ const fd=new FormData(form),o={}; fd.forEach((v,k)=>o[k]=v); o.client_id=CLIENT_ID; return o; }

  async function ensurePregnancy(){
    const res = await fetch(`${BASE_URL}APIs/anc/get_or_create_pregnancy.php?client=${CLIENT_ID}`);
    const d = await res.json().catch(()=>({}));
    if (d && d.pregnancy_id) pregEl.value = d.pregnancy_id;
  }

  async function load(){
    const res = await fetch(`${BASE_URL}APIs/anc/get_pregnancy.php?client=${CLIENT_ID}`);
    const d = await res.json().catch(()=>({}));
    if (d && d.pregnancy){
      for (const [k,v] of Object.entries(d.pregnancy)){
        const el = form.querySelector(`[name="${k}"]`);
        if(!el) continue;
        el.value = v ?? '';
      }
    }
  }

  async function save(){
    const res = await fetch(`${BASE_URL}APIs/anc/save_discharge.php`,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(j())});
    const out = await res.json().catch(()=>({}));
    if (res.ok && out.status==='success') Swal.fire({icon:'success',title:'Saved',timer:1200,showConfirmButton:false});
    else Swal.fire({icon:'error',title:'Failed',text:out.message||'Unknown error'});
  }

  document.getElementById('save-disc').addEventListener('click', save);
  document.getElementById('reload-disc').addEventListener('click', load);
  ensurePregnancy().then(load);
})();
</script>
