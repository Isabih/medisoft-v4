<?php // anc_visits.php — anc_visit rows ?>
<div class="card shadow-sm">
  <div class="card-header d-flex align-items-center">
    <i class="fas fa-calendar-check me-2"></i><strong>ANC Contacts / Visits</strong>
    <span class="ms-2 badge bg-secondary">Per-visit details</span>
  </div>
  <div class="card-body">
    <form id="form-anc-visit" data-section="anc_visit">
      <input type="hidden" name="pregnancy_id" id="visit_pregnancy_id" value="">
      <input type="hidden" name="visit_id" id="visit_id" value="">

      <div class="row g-3">
        <div class="col-md-3">
          <label class="form-label">Visit Date</label>
          <input type="date" class="form-control" name="visit_date" value="<?= htmlspecialchars($date) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Visit Type</label>
          <select class="form-select" name="visit_type">
            <?php foreach (['routine_anc_standard','health_concern_non_standard','continuing_care_non_standard'] as $v): ?>
              <option value="<?= $v ?>"><?= ucfirst(str_replace('_',' ',$v)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label">GA (weeks)</label>
          <input type="number" class="form-control" name="gest_age_weeks" min="0">
        </div>
        <div class="col-md-3">
          <label class="form-label">Pregnancy Risky?</label>
          <div class="btn-group w-100">
            <input class="btn-check" type="radio" name="pregnancy_risky" id="risk_no" value="no" checked>
            <label class="btn btn-outline-secondary" for="risk_no">No</label>
            <input class="btn-check" type="radio" name="pregnancy_risky" id="risk_yes" value="yes">
            <label class="btn btn-outline-danger" for="risk_yes">Yes</label>
          </div>
        </div>
        <div class="col-md-12 d-none" id="wrap-risk-notes">
          <label class="form-label">Risk Notes</label>
          <textarea name="risk_notes" rows="2" class="form-control" placeholder="Explain risk"></textarea>
        </div>
        <div class="col-md-3">
          <label class="form-label">Next Appointment</label>
          <input type="date" class="form-control" name="rendezvous_date">
        </div>
        <div class="col-md-3">
          <label class="form-label">Practitioner</label>
          <input type="text" class="form-control" name="practitioner_name" placeholder="Name or select">
        </div>
        <div class="col-md-6">
          <label class="form-label">Additional Information</label>
          <input type="text" class="form-control" name="additional_information" placeholder="Optional note">
        </div>
      </div>

      <div class="mt-3 d-flex gap-2">
        <button type="button" class="btn btn-primary" id="save-anc-visit"><i class="fas fa-save me-2"></i>Save/Update Visit</button>
        <button type="button" class="btn btn-outline-secondary" id="new-anc-visit"><i class="fas fa-plus me-2"></i>New Visit</button>
      </div>
    </form>

    <hr class="my-4">

    <h6 class="text-uppercase text-muted"><i class="fas fa-list me-2"></i>Previous Visits</h6>
    <div id="visit-list" class="table-responsive">
      <table class="table table-sm align-middle">
        <thead class="table-light">
          <tr>
            <th>Date</th><th>Type</th><th>GA</th><th>Risk</th><th>Next</th><th>Practitioner</th><th></th>
          </tr>
        </thead>
        <tbody id="visit-rows"></tbody>
      </table>
    </div>
  </div>
</div>

<script>
(function(){
  const form = document.getElementById('form-anc-visit');
  const pregIdOut = document.getElementById('visit_pregnancy_id');
  const visitIdEl = document.getElementById('visit_id');
  const riskYes = document.getElementById('risk_yes');
  const riskWrap = document.getElementById('wrap-risk-notes');

  function toggleRisk() {
    riskWrap.classList.toggle('d-none', !riskYes.checked);
  }
  document.querySelectorAll('input[name="pregnancy_risky"]').forEach(r=>r.addEventListener('change', toggleRisk));
  toggleRisk();

  function formToJSON(f){
    const fd = new FormData(f), o = {};
    fd.forEach((v,k)=>o[k]=v);
    o.patient_id = CLIENT_ID;
    return o;
  }

  async function ensurePregnancy(){
    // fetch or create pregnancy context for patient
    const res = await fetch(`${BASE_URL}APIs/anc/get_or_create_pregnancy.php?client=${encodeURIComponent(CLIENT_ID)}`);
    const data = await res.json().catch(()=>({}));
    if (data && data.status === 'success') {
      document.getElementById('pregnancy_id').value = data.pregnancy_id; // also fills other section
      pregIdOut.value = data.pregnancy_id;
    }
  }

  async function saveVisit(){
    const body = formToJSON(form);
    const res = await fetch(`${BASE_URL}APIs/anc/save_visit.php`,{
      method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(body)
    });
    const out = await res.json().catch(()=>({}));
    if (res.ok && out.status==='success'){
      visitIdEl.value = out.visit_id;
      Swal.fire({icon:'success', title:'Visit saved', timer:1200, showConfirmButton:false});
      loadVisits();
    } else {
      Swal.fire({icon:'error', title:'Save failed', text:out.message||'Unknown error'});
    }
  }

  async function loadVisits(){
    const res = await fetch(`${BASE_URL}APIs/anc/list_visits.php?client=${encodeURIComponent(CLIENT_ID)}`);
    const data = await res.json().catch(()=>({visits:[]}));
    const tbody = document.getElementById('visit-rows');
    tbody.innerHTML = '';
    (data.visits||[]).forEach(v=>{
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>${v.visit_date||''}</td>
        <td>${(v.visit_type||'').replaceAll('_',' ')}</td>
        <td>${v.gest_age_weeks||''}</td>
        <td>${v.pregnancy_risky||''}</td>
        <td>${v.rendezvous_date||''}</td>
        <td>${v.practitioner_name||''}</td>
        <td><button class="btn btn-sm btn-outline-primary" data-id="${v.id}"><i class="fas fa-edit"></i></button></td>
      `;
      tr.querySelector('button').addEventListener('click', ()=> loadOneVisit(v.id));
      tbody.appendChild(tr);
    });
  }

  async function loadOneVisit(id){
    const res = await fetch(`${BASE_URL}APIs/anc/get_visit.php?id=${id}`);
    const v = await res.json().catch(()=>null);
    if (!v) return;
    visitIdEl.value = v.id || '';
    for (const [k,val] of Object.entries(v)){
      const el = form.querySelector(`[name="${k}"]`);
      if(!el) continue;
      if (el.type === 'radio'){
        const rd = form.querySelector(`[name="${k}"][value="${val}"]`);
        rd && (rd.checked=true);
      } else {
        el.value = val ?? '';
      }
    }
    toggleRisk();
  }

  document.getElementById('save-anc-visit').addEventListener('click', saveVisit);
  document.getElementById('new-anc-visit').addEventListener('click', ()=>{
    form.reset();
    visitIdEl.value='';
  });

  ensurePregnancy().then(loadVisits);
})();
</script>
