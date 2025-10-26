<?php // anc_health_education.php — checkbox flags per visit ?>
<div class="card shadow-sm">
  <div class="card-header"><i class="fas fa-chalkboard-teacher me-2"></i><strong>Health Education</strong></div>
  <div class="card-body">
    <form id="form-anc-edu">
      <input type="hidden" name="visit_id" id="edu_visit_id" value="">
      <?php
        $flags = [
          'family_planning'=>'Family Planning','post_partum_family_planning'=>'Post-partum FP',
          'malaria_prevention'=>'Malaria Prevention','hiv_prevention'=>'HIV Prevention',
          'nutrition'=>'Nutrition','birth_preparedness'=>'Birth Preparedness','anc_calendar'=>'ANC Calendar',
          'pregnancy_complications'=>'Pregnancy Complications','danger_signs'=>'Danger Signs',
          'mental_health'=>'Mental Health','avoid_domestic_violence'=>'Avoid Domestic Violence',
          'avoid_tobacco_alcohol_unprescribed_meds'=>'Avoid tobacco/alcohol/unprescribed meds',
          'cafeine_prevention'=>'Caffeine intake','hygiene'=>'Hygiene','vital_signs_fetched'=>'Vitals discussed'
        ];
      ?>
      <div class="row g-2">
        <?php foreach($flags as $name=>$label): ?>
          <div class="col-md-4">
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" id="<?= $name ?>" name="<?= $name ?>" value="yes">
              <label class="form-check-label" for="<?= $name ?>"><?= $label ?></label>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="mt-3">
        <button type="button" class="btn btn-primary" id="save-edu"><i class="fas fa-save me-2"></i>Save</button>
      </div>
    </form>
  </div>
</div>

<script>
(function(){
  const form = document.getElementById('form-anc-edu');
  const visitIdEl = document.getElementById('edu_visit_id');

  function toJSON(){
    const o = {client_id: CLIENT_ID, visit_id: visitIdEl.value};
    form.querySelectorAll('input[type="checkbox"]').forEach(chk=>{
      o[chk.name] = chk.checked ? 'yes' : 'no';
    });
    return o;
  }

  async function ensureVisit(){
    const res = await fetch(`${BASE_URL}APIs/anc/get_active_visit.php?client=${CLIENT_ID}&date=${VISIT_DATE}`);
    const out = await res.json().catch(()=>({}));
    if (out && out.visit_id) visitIdEl.value = out.visit_id;
  }

  async function load(){
    const res = await fetch(`${BASE_URL}APIs/anc/get_education.php?client=${CLIENT_ID}`);
    const d = await res.json().catch(()=>({}));
    if (!d || !d.row) return;
    Object.entries(d.row).forEach(([k,v])=>{
      const el = form.querySelector(`#${k}`); if (!el) return;
      el.checked = (v==='yes');
    });
  }

  async function save(){
    const res = await fetch(`${BASE_URL}APIs/anc/save_education.php`,{
      method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(toJSON())
    });
    const out = await res.json().catch(()=>({}));
    if (res.ok && out.status==='success') Swal.fire({icon:'success',title:'Saved',timer:1200,showConfirmButton:false});
    else Swal.fire({icon:'error',title:'Failed',text:out.message||'Unknown error'});
  }

  document.getElementById('save-edu').addEventListener('click', save);
  ensureVisit().then(load);
})();
</script>
