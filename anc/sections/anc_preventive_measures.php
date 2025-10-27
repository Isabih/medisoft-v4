<?php // anc_preventive_measures.php ?>
<div class="card shadow-sm">
  <div class="card-header"><i class="fas fa-shield-alt me-2"></i><strong>Preventive Measures</strong></div>

  <div class="card-body">
    <form id="form-anc-prev" class="row row-cols-1 row-cols-md-2 g-3">
      <input type="hidden" name="visit_id" id="prev_visit_id" value="">
      <?php
        $flags = [
          'iron_folic_acid' => 'Iron + Folic Acid',
          'mebendazole' => 'Mebendazole',
          'treat_urinary_infection' => 'Treat UTI',
          'mms' => 'Multiple Micronutrient Supplement',
          'calcium' => 'Calcium',
          'mosquito_net' => 'Insecticide-treated net',
        ];
      ?>
      <?php foreach($flags as $name=>$label): ?>
        <div>
          <label class="form-label"><?= $label ?></label>
          <select class="form-select" name="<?= $name ?>">
            <option value="no" selected>No</option>
            <option value="yes">Yes</option>
          </select>
        </div>
      <?php endforeach; ?>

      <div class="col-12 mt-2">
        <button type="button" class="btn btn-primary" id="save-prev"><i class="fas fa-save me-2"></i>Save</button>
      </div>
    </form>
  </div>
</div>

<script>
(function(){
  const form = document.getElementById('form-anc-prev');
  const visitIdEl = document.getElementById('prev_visit_id');
  const j = f => { const fd=new FormData(f),o={}; fd.forEach((v,k)=>o[k]=v); o.client_id=CLIENT_ID; return o; };

  async function ensureVisit(){
    const res = await fetch(`${BASE_URL}APIs/anc/get_active_visit.php?client=${CLIENT_ID}&date=${VISIT_DATE}`);
    const out = await res.json().catch(()=>({}));
    if (out && out.visit_id) visitIdEl.value = out.visit_id;
  }

  async function load(){
    const res = await fetch(`${BASE_URL}APIs/anc/get_preventive.php?client=${CLIENT_ID}`);
    const d = await res.json().catch(()=>({}));
    if (!d || !d.row) return;
    for (const [k,v] of Object.entries(d.row)){
      const el = form.querySelector(`[name="${k}"]`); if (!el) continue; el.value = v ?? el.value;
    }
  }

  async function save(){
    const res = await fetch(`${BASE_URL}APIs/anc/save_preventive.php`,{
      method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(j(form))
    });
    const out = await res.json().catch(()=>({}));
    if (res.ok && out.status==='success') Swal.fire({icon:'success', title:'Saved', timer:1200, showConfirmButton:false});
    else Swal.fire({icon:'error', title:'Failed', text: out.message||'Unknown error'});
  }

  document.getElementById('save-prev').addEventListener('click', save);
  ensureVisit().then(load);
})();
</script>
