<?php // anc_vaccination_td.php — TD grid per pregnancy ?>
<div class="card shadow-sm">
  <div class="card-header"><i class="fas fa-syringe me-2"></i><strong>TD Vaccination</strong></div>
  <div class="card-body">
    <form id="form-td-vacc">
      <input type="hidden" name="pregnancy_id" id="td_pregnancy_id" value="">
      <div class="row g-3">
        <div class="col-md-3">
          <label class="form-label">Date Taken</label>
          <input type="date" class="form-control" name="taken_date" value="<?= htmlspecialchars($date) ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Dosage</label>
          <select class="form-select" name="td_dosage">
            <?php foreach(['TD1','TD2','TD3','TD4','TD5','full_completed'] as $d): ?>
              <option value="<?= $d ?>"><?= $d ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Practitioner</label>
          <input class="form-control" name="practitioner_name" placeholder="optional">
        </div>
        <div class="col-md-3">
          <label class="form-label">Dispensed?</label>
          <div class="btn-group w-100">
            <input class="btn-check" type="radio" name="dispensed" id="td_disp_no" value="no" checked>
            <label class="btn btn-outline-secondary" for="td_disp_no">No</label>
            <input class="btn-check" type="radio" name="dispensed" id="td_disp_yes" value="yes">
            <label class="btn btn-outline-primary" for="td_disp_yes">Yes</label>
          </div>
        </div>
      </div>
      <div class="mt-3 d-flex gap-2">
        <button type="button" class="btn btn-primary" id="save-td"><i class="fas fa-save me-2"></i>Add Dose</button>
        <button type="button" class="btn btn-outline-secondary" id="new-td"><i class="fas fa-plus me-2"></i>New</button>
      </div>
    </form>

    <hr class="my-4">
    <h6 class="text-uppercase text-muted"><i class="fas fa-list me-2"></i>Recorded Doses</h6>
    <div class="table-responsive">
      <table class="table table-sm">
        <thead class="table-light"><tr><th>Date</th><th>Dosage</th><th>Practitioner</th><th>Dispensed</th></tr></thead>
        <tbody id="td-rows"></tbody>
      </table>
    </div>
  </div>
</div>

<script>
(function(){
  const form = document.getElementById('form-td-vacc');
  const pregEl = document.getElementById('td_pregnancy_id');

  function j(){ const fd=new FormData(form),o={}; fd.forEach((v,k)=>o[k]=v); o.client_id=CLIENT_ID; return o; }

  async function ensurePregnancy(){
    const res = await fetch(`${BASE_URL}APIs/anc/get_or_create_pregnancy.php?client=${CLIENT_ID}`);
    const d = await res.json().catch(()=>({}));
    if (d && d.pregnancy_id) pregEl.value = d.pregnancy_id;
  }

  async function save(){
    const res = await fetch(`${BASE_URL}APIs/anc/save_td.php`,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(j())});
    const out = await res.json().catch(()=>({}));
    if (res.ok && out.status==='success'){ Swal.fire({icon:'success',title:'Dose saved',timer:1200,showConfirmButton:false}); list(); form.reset(); }
    else Swal.fire({icon:'error',title:'Failed',text:out.message||'Unknown error'});
  }

  async function list(){
    const res = await fetch(`${BASE_URL}APIs/anc/list_td.php?client=${CLIENT_ID}`);
    const data = await res.json().catch(()=>({rows:[]}));
    const tb = document.getElementById('td-rows'); tb.innerHTML='';
    (data.rows||[]).forEach(r=>{
      const tr=document.createElement('tr');
      tr.innerHTML = `<td>${r.taken_date||''}</td><td>${r.td_dosage||''}</td><td>${r.practitioner_name||''}</td><td>${r.dispensed||''}</td>`;
      tb.appendChild(tr);
    });
  }

  document.getElementById('save-td').addEventListener('click', save);
  document.getElementById('new-td').addEventListener('click', ()=>form.reset());
  ensurePregnancy().then(list);
})();
</script>
