<?php // anc_labs.php — lab requests + results (generic) ?>
<div class="card shadow-sm">
  <div class="card-header"><i class="fas fa-vials me-2"></i><strong>Laboratory Exams</strong></div>
  <div class="card-body">
    <!-- REQUEST -->
    <form id="form-anc-lab-req" class="mb-3">
      <input type="hidden" name="visit_id" id="lab_visit_id" value="">
      <div class="row g-3">
        <div class="col-md-3">
          <label class="form-label">Request Date/Time</label>
          <input type="datetime-local" class="form-control" name="request_datetime" value="<?= date('Y-m-d\TH:i') ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Reason</label>
          <select class="form-select" name="lab_request_reason">
            <option value="">—</option>
            <?php foreach(['diagnostic','urgent','control','check_up'] as $r): ?>
              <option value="<?= $r ?>"><?= ucfirst(str_replace('_',' ',$r)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Billable?</label>
          <div class="btn-group w-100">
            <input class="btn-check" type="radio" name="is_billable" id="bill_no" value="no" checked>
            <label class="btn btn-outline-secondary" for="bill_no">No</label>
            <input class="btn-check" type="radio" name="is_billable" id="bill_yes" value="yes">
            <label class="btn btn-outline-primary" for="bill_yes">Yes</label>
          </div>
        </div>
        <div class="col-md-3">
          <label class="form-label">Clinical Info</label>
          <input type="text" class="form-control" name="clinical_info" placeholder="optional">
        </div>
        <div class="col-12 d-flex gap-2">
          <button type="button" class="btn btn-primary" id="save-lab-req"><i class="fas fa-file-medical me-2"></i>Create Request</button>
          <button type="button" class="btn btn-outline-secondary" id="new-lab-req"><i class="fas fa-plus me-2"></i>New</button>
        </div>
      </div>
    </form>

    <!-- RESULT -->
    <form id="form-anc-lab-res">
      <input type="hidden" name="lab_request_id" id="lab_request_id" value="">
      <div class="row g-3">
        <div class="col-md-3"><label class="form-label">Analyte</label><input class="form-control" name="analyte_name" placeholder="e.g., Hemoglobin"></div>
        <div class="col-md-2"><label class="form-label">Code</label><input class="form-control" name="analyte_code" placeholder="HB"></div>
        <div class="col-md-2"><label class="form-label">Text Result</label><input class="form-control" name="result_text" placeholder="Negative / Trace"></div>
        <div class="col-md-2"><label class="form-label">Numeric</label><input type="number" step="0.001" class="form-control" name="result_numeric"></div>
        <div class="col-md-1"><label class="form-label">Unit</label><input class="form-control" name="unit" placeholder="g/dL"></div>
        <div class="col-md-2"><label class="form-label">Normal Range</label><input class="form-control" name="normal_range" placeholder="11.5-15.5"></div>
        <div class="col-md-3">
          <label class="form-label">Status</label>
          <select class="form-select" name="result_status">
            <?php foreach(['preliminary','final','corrected'] as $s): ?><option value="<?= $s ?>"><?= ucfirst($s) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Result Date/Time</label>
          <input type="datetime-local" class="form-control" name="result_datetime" value="<?= date('Y-m-d\TH:i') ?>">
        </div>
        <div class="col-12 d-flex gap-2">
          <button type="button" class="btn btn-success" id="save-lab-res"><i class="fas fa-save me-2"></i>Add Result</button>
          <button type="button" class="btn btn-outline-secondary" id="new-lab-res"><i class="fas fa-plus me-2"></i>New</button>
        </div>
      </div>
    </form>

    <hr class="my-4">
    <h6 class="text-uppercase text-muted"><i class="fas fa-folder-open me-2"></i>Requests & Results</h6>
    <div id="lab-requests"></div>
  </div>
</div>

<script>
(function(){
  const reqForm = document.getElementById('form-anc-lab-req');
  const resForm = document.getElementById('form-anc-lab-res');
  const visitIdEl = document.getElementById('lab_visit_id');
  const reqIdEl = document.getElementById('lab_request_id');
  const listWrap = document.getElementById('lab-requests');

  const j = f => { const fd=new FormData(f),o={}; fd.forEach((v,k)=>o[k]=v); o.client_id=CLIENT_ID; return o; };

  async function ensureVisit(){
    const res = await fetch(`${BASE_URL}APIs/anc/get_active_visit.php?client=${CLIENT_ID}&date=${VISIT_DATE}`);
    const out = await res.json().catch(()=>({}));
    if (out && out.visit_id) visitIdEl.value = out.visit_id;
  }

  async function createReq(){
    const body = j(reqForm);
    const res = await fetch(`${BASE_URL}APIs/anc/lab_create_request.php`,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});
    const out = await res.json().catch(()=>({}));
    if (res.ok && out.status==='success'){ reqIdEl.value = out.lab_request_id; Swal.fire({icon:'success',title:'Request created',timer:1200,showConfirmButton:false}); list(); }
    else Swal.fire({icon:'error',title:'Failed',text:out.message||'Unknown error'});
  }

  async function addResult(){
    const body = j(resForm);
    const res = await fetch(`${BASE_URL}APIs/anc/lab_add_result.php`,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});
    const out = await res.json().catch(()=>({}));
    if (res.ok && out.status==='success'){ Swal.fire({icon:'success',title:'Result added',timer:1200,showConfirmButton:false}); list(); resForm.reset(); }
    else Swal.fire({icon:'error',title:'Failed',text:out.message||'Unknown error'});
  }

  async function list(){
    const res = await fetch(`${BASE_URL}APIs/anc/lab_list_requests.php?client=${CLIENT_ID}`);
    const data = await res.json().catch(()=>({rows:[]}));
    listWrap.innerHTML = '';
    (data.rows||[]).forEach(r=>{
      const card = document.createElement('div');
      card.className = 'card mb-2';
      card.innerHTML = `
        <div class="card-header d-flex justify-content-between align-items-center">
          <div><i class="fas fa-file-medical me-2"></i>Request #${r.id} · ${r.request_datetime||''} · ${r.lab_request_reason||''}</div>
          <button class="btn btn-sm btn-outline-primary" data-id="${r.id}"><i class="fas fa-plus-circle me-1"></i>Use for Results</button>
        </div>
        <div class="card-body p-0">
          <table class="table table-sm m-0">
            <thead class="table-light"><tr><th>Analyte</th><th>Text</th><th>Numeric</th><th>Unit</th><th>Range</th><th>Status</th><th>Datetime</th></tr></thead>
            <tbody>${(r.results||[]).map(x=>`
              <tr><td>${x.analyte_name||''}</td><td>${x.result_text||''}</td><td>${x.result_numeric||''}</td><td>${x.unit||''}</td><td>${x.normal_range||''}</td><td>${x.result_status||''}</td><td>${x.result_datetime||''}</td></tr>
            `).join('')}</tbody>
          </table>
        </div>`;
      card.querySelector('button').addEventListener('click', ()=>{ reqIdEl.value = r.id; });
      listWrap.appendChild(card);
    });
  }

  document.getElementById('save-lab-req').addEventListener('click', createReq);
  document.getElementById('new-lab-req').addEventListener('click', ()=>{ reqForm.reset(); reqIdEl.value=''; });
  document.getElementById('save-lab-res').addEventListener('click', addResult);
  document.getElementById('new-lab-res').addEventListener('click', ()=>resForm.reset());
  ensureVisit().then(list);
})();
</script>
