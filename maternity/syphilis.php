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
      <h1>Syphilis and HIV Information</h1>
      <p>Maternal HIV & Syphilis Info Entry</p>
    </div>

    <div class="form-container">
      <form id="hivSyphilisForm" action="##" method="post">
        <!-- Hidden context -->
        <input type="hidden" id="client_id_hiv" value="<?= htmlspecialchars($client_id ?? '') ?>">
        <input type="hidden" id="service_hiv" value="<?= htmlspecialchars($service ?? '') ?>">
        <input type="hidden" id="record_date_hiv" value="<?= htmlspecialchars($date ?? date('Y-m-d')) ?>">

        <div class="form-grid">
          <div class="form-group">
            <label for="rpr_result">Résultat RPR / RPR Result</label>
            <select id="rpr_result" name="rpr_result" required>
              <option value="" disabled selected>-- Select --</option>
              <option value="P">Positive</option>
              <option value="N">Negative</option>
              <option value="ND">Not done</option>
            </select>
          </div>

          <div class="form-group">
            <label for="hiv_status">Statut VIH à l'admission / HIV Status on Admission</label>
            <select id="hiv_status" name="hiv_status" required>
              <option value="" disabled selected>-- Select --</option>
              <option value="P">Positive</option>
              <option value="N">Negative</option>
            </select>
          </div>

          <div class="form-group">
            <label for="hiv_testing_labor">Test VIH pendant le travail / HIV Testing During Labor</label>
            <select id="hiv_testing_labor" name="hiv_testing_labor" required>
              <option value="" disabled selected>-- Select --</option>
              <option value="P">Positive</option>
              <option value="N">Negative</option>
              <option value="ND">Not done</option>
            </select>
          </div>

          <div class="form-group">
            <label for="tracnet">TRACNET de la mère / Mother's TracNet ID</label>
            <input type="text" id="tracnet" name="tracnet" placeholder="TracNet ID" required>
          </div>

          <div class="form-group">
            <label for="art_regimen">ARV Regimen (e.g., ABC+3TC/DTG)</label>
            <input type="text" id="art_regimen" name="art_regimen" placeholder="Regimen">
          </div>

          <div class="form-group">
            <label class="radio-group-label">ARV started during labor?</label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="arv_started" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="arv_started" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label for="arv_date">Date ARV Started</label>
            <input type="date" id="arv_date" name="arv_date">
          </div>

          <div class="form-group">
            <label class="radio-group-label">DTG 3D given during labor?</label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="dtg_given" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="dtg_given" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label for="azt_syrup_date">AZT+NVP syrup given</label>
            <input type="date" id="azt_syrup_date" name="azt_syrup_date">
            <input type="time" id="azt_syrup_time" name="azt_syrup_time" class="mt-2">
          </div>

          <div class="form-group">
            <label for="followup_location">Lieu de suivi postnatal / Infant follow-up location</label>
            <input type="text" id="followup_location" name="followup_location">
          </div>

          <div class="form-group">
            <label class="radio-group-label">Service de suivi notifié / Follow-up service notified?</label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="notified" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="notified" value="N" required> No</label>
            </div>
          </div>
        </div>
      </form>
      <div id="feedback-hiv" class="mt-3"></div>

      <div class="border border-secondary mt-4 rounded p-3 bg-white shadow">
        <?php require __DIR__ . '/../app/views/manage_invoice.php'; ?>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
  const form = document.getElementById("hivSyphilisForm");
  const feedback = document.getElementById("feedback-hiv");

  function debounce(fn, wait=400){let t;return(...a)=>{clearTimeout(t);t=setTimeout(()=>fn(...a),wait)}}
  function show(msg,type="info"){feedback.innerHTML=`<div class="alert alert-${type}">${msg}</div>`;clearTimeout(show._t);show._t=setTimeout(()=>feedback.innerHTML="",3000)}

  function getData(){
    const arv_started = form.querySelector('input[name="arv_started"]:checked');
    const dtg_given = form.querySelector('input[name="dtg_given"]:checked');
    const notified = form.querySelector('input[name="notified"]:checked');

    return {
      client_id: document.getElementById("client_id_hiv")?.value || "",
      service: document.getElementById("service_hiv")?.value || null,
      record_date: document.getElementById("record_date_hiv")?.value || null,

      rpr_result: form.rpr_result.value || null,
      hiv_status_admission: form.hiv_status.value || null,
      hiv_testing_during_labor: form.hiv_testing_labor.value || null,
      tracnet_id: form.tracnet.value || null,
      art_regimen: form.art_regimen.value || null,
      arv_started_labor: arv_started ? arv_started.value : null,
      arv_start_date: form.arv_date.value || null,
      dtg_given: dtg_given ? dtg_given.value : null,
      azt_syrup_date: form.azt_syrup_date.value || null,
      azt_syrup_time: form.azt_syrup_time.value || null,
      followup_location: form.followup_location.value || null,
      followup_notified: notified ? notified.value : null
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
