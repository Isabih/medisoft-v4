<?php // anc_screening.php — baseline screening per pregnancy ?>
<div class="card shadow-sm">
  <div class="card-header"><i class="fas fa-clipboard-check me-2"></i><strong>Baseline Screening</strong></div>
  <div class="card-body">
    <form id="form-anc-screening">
      <input type="hidden" name="pregnancy_id" id="screen_pregnancy_id" value="">

      <div class="row g-3">
        <div class="col-md-3">
          <label class="form-label">HIV Result</label>
          <select class="form-select" name="hiv_result">
            <option value="">—</option>
            <?php foreach(['negative','positive','unknown','not_done'] as $s): ?>
              <option value="<?= $s ?>"><?= ucfirst(str_replace('_',' ',$s)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">STI Screening</label>
          <select class="form-select" name="sti_screening">
            <option value="">—</option>
            <?php foreach(['negative','positive','not_done','not_applicable'] as $s): ?>
              <option value="<?= $s ?>"><?= ucfirst(str_replace('_',' ',$s)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">TORCH</label>
          <select class="form-select" name="torch_screening">
            <option value="">—</option>
            <?php foreach(['toxoplasmosis','rubella','cytomegalovirus','herpes','hepatitis'] as $s): ?>
              <option value="<?= $s ?>"><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-3">
          <label class="form-label">2nd HIV Test?</label>
          <div class="btn-group w-100">
            <input class="btn-check" type="radio" name="hiv_second_test" id="h2_no" value="no" checked>
            <label class="btn btn-outline-secondary" for="h2_no">No</label>
            <input class="btn-check" type="radio" name="hiv_second_test" id="h2_yes" value="yes">
            <label class="btn btn-outline-primary" for="h2_yes">Yes</label>
          </div>
        </div>
        <div class="col-md-3 d-none" id="wrap-hiv-second-date">
          <label class="form-label">2nd Test Date</label>
          <input type="date" class="form-control" name="hiv_second_test_date">
        </div>

        <div class="col-md-3">
          <label class="form-label">3rd HIV Test?</label>
          <div class="btn-group w-100">
            <input class="btn-check" type="radio" name="hiv_third_test" id="h3_no" value="no" checked>
            <label class="btn btn-outline-secondary" for="h3_no">No</label>
            <input class="btn-check" type="radio" name="hiv_third_test" id="h3_yes" value="yes">
            <label class="btn btn-outline-primary" for="h3_yes">Yes</label>
          </div>
        </div>
        <div class="col-md-3 d-none" id="wrap-hiv-third-date">
          <label class="form-label">3rd Test Date</label>
          <input type="date" class="form-control" name="hiv_third_test_date">
        </div>
      </div>

      <div class="mt-3 d-flex gap-2">
        <button type="button" class="btn btn-primary" id="save-screening"><i class="fas fa-save me-2"></i>Save Screening</button>
        <button type="button" class="btn btn-outline-secondary" id="reload-screening"><i class="fas fa-sync me-2"></i>Reload</button>
      </div>
    </form>
  </div>
</div>

<script>
(function(){
  const form = document.getElementById('form-anc-screening');
  const preg = document.getElementById('screen_pregnancy_id');

  function yesShow(name, wrap){
    document.querySelectorAll(`input[name="${name}"]`).forEach(x=>x.addEventListener('change',()=>{
      const yes = form.querySelector(`[name="${name}"][value="yes"]`);
      document.getElementById(wrap)?.classList.toggle('d-none', !yes.checked);
    }));
    const yes = form.querySelector(`[name="${name}"][value="yes"]`);
    document.getElementById(wrap)?.classList.toggle('d-none', !(yes && yes.checked));
  }
  yesShow('hiv_second_test', 'wrap-hiv-second-date');
  yesShow('hiv_third_test', 'wrap-hiv-third-date');

  async function ensurePregnancy(){
    const res = await fetch(`${BASE_URL}APIs/anc/get_or_create_pregnancy.php?client=${CLIENT_ID}`);
    const j = await res.json().catch(()=>({}));
    if (j && j.pregnancy_id) preg.value = j.pregnancy_id;
  }

  async function load(){
    const res = await fetch(`${BASE_URL}APIs/anc/get_screening.php?client=${CLIENT_ID}`);
    const d = await res.json().catch(()=>({}));
    if (d && d.row){
      for (const [k,v] of Object.entries(d.row)){
        const el = form.querySelector(`[name="${k}"]`);
        if(!el) continue;
        if (el.type==='radio'){
          const r = form.querySelector(`[name="${k}"][value="${v}"]`); r && (r.checked=true);
        } else { el.value = v ?? ''; }
      }
    }
  }

  async function save(){
    const fd = new FormData(form), o={}; fd.forEach((v,k)=>o[k]=v); o.client_id=CLIENT_ID;
    const res = await fetch(`${BASE_URL}APIs/anc/save_screening.php`,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(o)});
    const out = await res.json().catch(()=>({}));
    if (res.ok && out.status==='success') Swal.fire({icon:'success',title:'Saved',timer:1200,showConfirmButton:false});
    else Swal.fire({icon:'error',title:'Failed',text:out.message||'Unknown error'});
  }

  document.getElementById('save-screening').addEventListener('click', save);
  document.getElementById('reload-screening').addEventListener('click', load);
  ensurePregnancy().then(load);
})();
</script>
