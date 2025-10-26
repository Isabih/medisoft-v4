<?php // anc_danger_signs.php — now dropdowns per sign ?>
<div class="card shadow-sm">
  <div class="card-header"><i class="fas fa-exclamation-circle me-2"></i><strong>Danger Signs</strong></div>

  <div class="card-body">
    <form id="form-anc-danger" class="row row-cols-1 row-cols-md-2 g-3">
      <input type="hidden" name="visit_id" id="ds_visit_id" value="">
      <?php
        $signs = [
          'severe_vaginal_bleeding' => 'Severe vaginal bleeding',
          'convulsions' => 'Convulsions',
          'severe_headache_blurred_vision' => 'Severe headache / blurred vision',
          'severe_abdominal_pain' => 'Severe abdominal pain',
          'reduced_fetal_movement' => 'Reduced fetal movement',
          'swelling_hands_face' => 'Swelling of hands/face'
        ];
      ?>
      <?php foreach($signs as $code=>$label): ?>
        <div>
          <label class="form-label"><?= $label ?></label>
          <select class="form-select" name="sign_<?= $code ?>" data-sign="<?= $code ?>">
            <option value="no" selected>No</option>
            <option value="yes">Yes</option>
          </select>
        </div>
      <?php endforeach; ?>

      <div class="col-12 mt-2">
        <button type="button" class="btn btn-primary" id="save-ds"><i class="fas fa-save me-2"></i>Save</button>
      </div>
    </form>
  </div>
</div>

<script>
(function(){
  const form = document.getElementById('form-anc-danger');
  const visitIdEl = document.getElementById('ds_visit_id');

  function payload(){
    const signs = [];
    form.querySelectorAll('select[data-sign]').forEach(sel=>{
      signs.push({sign: sel.getAttribute('data-sign'), present: sel.value});
    });
    return {client_id: CLIENT_ID, visit_id: visitIdEl.value, signs};
  }

  async function ensureVisit(){
    const res = await fetch(`${BASE_URL}APIs/anc/get_active_visit.php?client=${CLIENT_ID}&date=${VISIT_DATE}`);
    const out = await res.json().catch(()=>({}));
    if (out && out.visit_id) visitIdEl.value = out.visit_id;
  }

  async function load(){
    const res = await fetch(`${BASE_URL}APIs/anc/get_danger_signs.php?client=${CLIENT_ID}`);
    const d = await res.json().catch(()=>({rows:[]}));
    (d.rows||[]).forEach(r=>{
      const el = form.querySelector(`select[data-sign="${r.sign}"]`); if (!el) return;
      el.value = r.present ?? 'no';
    });
  }

  async function save(){
    const res = await fetch(`${BASE_URL}APIs/anc/save_danger_signs.php`,{
      method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload())
    });
    const out = await res.json().catch(()=>({}));
    if (res.ok && out.status==='success') Swal.fire({icon:'success',title:'Saved',timer:1200,showConfirmButton:false});
    else Swal.fire({icon:'error',title:'Failed',text:out.message||'Unknown error'});
  }

  document.getElementById('save-ds').addEventListener('click', save);
  ensureVisit().then(load);
})();
</script>
