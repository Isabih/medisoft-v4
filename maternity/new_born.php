<?php
$client_id = $_GET['client_id'] ?? null;
$service   = $_GET['service'] ?? 5;
$date      = $_GET['date'] ?? date('Y-m-d');
?>
<link rel="stylesheet" type="text/css" href="styles.css">
<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">

<div class="main-container">
  <div class="form-wrapper">
    <div class="header">
      <h1>Newborn Information</h1>
      <p>Please fill out newborn details carefully</p>
    </div>

    <div class="form-container">
      <form id="newbornForm" action="##" method="post">
        <!-- Hidden context -->
        <input type="hidden" id="client_id_newborn" value="<?= htmlspecialchars($client_id ?? '') ?>">
        <input type="hidden" id="service_newborn" value="<?= htmlspecialchars($service ?? '') ?>">
        <input type="hidden" id="record_date_newborn" value="<?= htmlspecialchars($date ?? date('Y-m-d')) ?>">

        <div class="form-grid">
          <div class="form-group">
            <label for="newborn_name">Nom du nouveau-né / Name of newborn</label>
            <input type="text" id="newborn_name" name="newborn_name" required>
          </div>

          <div class="form-group">
            <label for="sex">Sexe / Sex (M/F)</label>
            <select id="sex" name="sex" required>
              <option value="" disabled selected>-- Select Sex --</option>
              <option value="M">M</option>
              <option value="F">F</option>
            </select>
          </div>

          <div class="form-group">
            <label for="status">État du nouveau-né / Newborn status</label>
            <input type="text" id="status" name="status" required>
          </div>

          <div class="form-group">
            <label for="apgar1">APGAR M1</label>
            <input type="number" id="apgar1" name="apgar1" min="0" max="10" required>
          </div>
          <div class="form-group">
            <label for="apgar5">APGAR 5 M</label>
            <input type="number" id="apgar5" name="apgar5" min="0" max="10" required>
          </div>
          <div class="form-group">
            <label for="apgar10">APGAR 10 M</label>
            <input type="number" id="apgar10" name="apgar10" min="0" max="10" required>
          </div>

          <div class="form-group">
            <label for="live_outcome">Issue du bébé né vivant / Outcome of live newborn</label>
            <input type="text" id="live_outcome" name="live_outcome" required>
          </div>

          <div class="form-group">
            <label class="radio-group-label">Newborns placed to skin after birth</label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="skin_contact" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="skin_contact" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label class="radio-group-label">Cri à la naissance / Cry at birth (Y/N)</label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="cry_at_birth" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="cry_at_birth" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label class="radio-group-label">Réanimé / Resuscitation actions taken (Y/N)</label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="resuscitated" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="resuscitated" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label class="radio-group-label">Réanimé et cri dans 5 min / Cried within 5 min (Y/N)</label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="cry_5min" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="cry_5min" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label for="head_circumference">Périmètre crânien / Head circumference (cm)</label>
            <input type="number" id="head_circumference" name="head_circumference" min="10" max="50" required>
          </div>

          <div class="form-group">
            <label for="height">Height (cm)</label>
            <input type="number" id="height" name="height" min="20" max="70" required>
          </div>

          <div class="form-group">
            <label for="weight">Weight at birth (kg)</label>
            <input type="number" step="0.01" id="weight" name="weight" min="0.5" max="6" required>
          </div>
        </div>
      </form>
      <div id="feedback-newborn" class="mt-3"></div>

      <div class="border border-secondary mt-4 rounded p-3 bg-white shadow">
        <?php require __DIR__ . '/../app/views/manage_invoice.php'; ?>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
  const form = document.getElementById("newbornForm");
  const feedback = document.getElementById("feedback-newborn");

  function debounce(fn, wait=400){let t;return(...a)=>{clearTimeout(t);t=setTimeout(()=>fn(...a),wait)}}
  function show(msg,type="info"){feedback.innerHTML=`<div class="alert alert-${type}">${msg}</div>`;clearTimeout(show._t);show._t=setTimeout(()=>feedback.innerHTML="",3000)}

  function getData(){
    const skin = form.querySelector('input[name="skin_contact"]:checked');
    const cry = form.querySelector('input[name="cry_at_birth"]:checked');
    const resus = form.querySelector('input[name="resuscitated"]:checked');
    const cry5 = form.querySelector('input[name="cry_5min"]:checked');

    return {
      client_id: document.getElementById("client_id_newborn")?.value || "",
      service: document.getElementById("service_newborn")?.value || null,
      record_date: document.getElementById("record_date_newborn")?.value || null,

      newborn_name: form.newborn_name.value || null,
      newborn_sex: form.sex.value || null,
      newborn_status: form.status.value || null,
      apgar1: form.apgar1.value || null,
      apgar5: form.apgar5.value || null,
      apgar10: form.apgar10.value || null,
      newborn_outcome: form.live_outcome.value || null,
      skin_to_skin: skin ? skin.value : null,
      cry_at_birth: cry ? cry.value : null,
      resuscitated: resus ? resus.value : null,
      cry_within_5min: cry5 ? cry5.value : null,
      head_circumference: form.head_circumference.value || null,
      newborn_height: form.height.value || null,
      birth_weight: form.weight.value || null
      // Optional if you add inputs later:
      // congenital_malformations, breastfed_within_hour, observation_24hr, discharge_date_newborn, discharge_date_mother
    };
  }

  async function submit(){
    const payload = getData();
    if(!payload.client_id) return show("❌ Client ID is required.","danger");
    try{
      const res = await fetch("http://localhost/hie/medisoft/app/api/maternity/save_maternity_record.php",{
        method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(payload)
      });
      const text = await res.text(); let json=null; try{json=JSON.parse(text)}catch{}
      if(!res.ok) return show(`❌ Server error (${res.status}). ${json?.message||text||"Unexpected response."}`,"danger");
      if(json?.success){show("✅ "+(json.message||"Saved."),"success")}else{show("❌ "+(json?.message||"Save failed."),"danger")}
    }catch(e){console.error(e);show("❌ Network error or CORS blocked.","danger")}
  }

  const debounced = debounce(submit,400);
  form.querySelectorAll("input, select").forEach(el=>el.addEventListener("change",debounced));
})();
</script>
