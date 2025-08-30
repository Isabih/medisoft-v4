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
      <h1>Pregnancy and Delivery Info</h1>
      <p>Labor and Delivery Details</p>
    </div>

    <div class="form-container">
      <form id="laborDeliveryForm" action="##" method="post">
        <!-- Hidden context (UNIQUE IDs) -->
        <input type="hidden" id="client_id_labor" value="<?= htmlspecialchars($client_id ?? '') ?>">
        <input type="hidden" id="service_labor" value="<?= htmlspecialchars($service ?? '') ?>">
        <input type="hidden" id="record_date_labor" value="<?= htmlspecialchars($date ?? date('Y-m-d')) ?>">

        <div class="form-grid">
          <div class="form-group">
            <label class="radio-group-label">Companion of choice during labor and delivery (Y/N)</label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="accompany" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="accompany" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label for="onset_labour">Description du début du travail d’accouchement</label>
            <input type="text" id="onset_labour" name="onset_labour" required>
          </div>

          <div class="form-group">
            <label class="radio-group-label">Prolonged or obstructed labour (Y/N)</label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="prolonged_labour" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="prolonged_labour" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label class="radio-group-label">Use of Oxytocin for labour augmentation (Y/N)</label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="oxytocin_use" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="oxytocin_use" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label for="delivery_date">Date and time of delivery<br><small>En haut date, En bas heure</small></label>
            <input type="datetime-local" id="delivery_date" name="delivery_date" required>
          </div>
        </div>
      </form>

      <div id="feedback-labor" class="mt-3"></div>

      <div class="border border-secondary mt-4 rounded p-3 bg-white shadow">
        <?php require __DIR__ . '/../app/views/manage_invoice.php'; ?>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
  const form = document.getElementById("laborDeliveryForm");
  const feedback = document.getElementById("feedback-labor");

  function debounce(fn, wait=400){let t;return(...a)=>{clearTimeout(t);t=setTimeout(()=>fn(...a),wait)}}
  function show(msg,type="info"){feedback.innerHTML=`<div class="alert alert-${type}">${msg}</div>`;clearTimeout(show._t);show._t=setTimeout(()=>feedback.innerHTML="",3000)}
  function toSqlDatetime(val){ if(!val) return null; return val.replace('T',' ')+':00'; }

  function getData(){
    const accompany = form.querySelector('input[name="accompany"]:checked');
    const prolonged = form.querySelector('input[name="prolonged_labour"]:checked');
    const oxyUse    = form.querySelector('input[name="oxytocin_use"]:checked');
    return {
      client_id:  document.getElementById("client_id_labor")?.value || "",
      service:    document.getElementById("service_labor")?.value || null,
      record_date:document.getElementById("record_date_labor")?.value || null,

      companion_during_labor: accompany ? accompany.value : null,     // Y/N
      onset_labour_description: form.onset_labour.value || null,
      prolonged_labour: prolonged ? prolonged.value : null,          // Y/N
      oxytocin_labour: oxyUse ? oxyUse.value : null,                  // Y/N
      delivery_datetime: toSqlDatetime(form.delivery_date.value)      // YYYY-MM-DD HH:MM:SS
      // Add later if you create inputs: delivery_mode, delivery_location, complications, episiotomy, provider, oxytocin_post_birth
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
