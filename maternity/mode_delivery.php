<?php
$client_id = $_GET['client_id'] ?? null;
$service   = $_GET['service'] ?? 5;
$date      = $_GET['date'] ?? date('Y-m-d');
?>
<link rel="stylesheet" href="styles.css">
<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">

<div class="main-container">
  <div class="form-wrapper">
    <div class="header">
      <h1>Maternal Health Record</h1>
      <p>Delivery Information</p>
    </div>

    <div class="form-container">
      <form id="deliveryInfoForm" action="##" method="post">
        <input type="hidden" id="client_id_delivery" value="<?= htmlspecialchars($client_id ?? '') ?>">
        <input type="hidden" id="service_delivery" value="<?= htmlspecialchars($service ?? '') ?>">
        <input type="hidden" id="record_date_delivery" value="<?= htmlspecialchars($date ?? date('Y-m-d')) ?>">

        <div class="form-grid">
          <div class="form-group">
            <label for="delivery_mode">Mode of delivery:</label>
            <input type="text" id="delivery_mode" name="delivery_mode" required>
          </div>

          <div class="form-group">
            <label>Delivery location (H = Home, F = Facility)</label>
            <div>
              <label><input type="radio" name="delivery_location" value="H" required> Home</label>
              <label><input type="radio" name="delivery_location" value="F" required> Facility</label>
            </div>
          </div>

          <div class="form-group">
            <label for="complications">Complications</label>
            <input type="text" id="complications" name="complications">
          </div>

          <div class="form-group">
            <label>Episiotomy?</label>
            <div>
              <label><input type="radio" name="episiotomy" value="Y" required> Yes</label>
              <label><input type="radio" name="episiotomy" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label>Provider</label>
            <div>
              <label><input type="radio" name="provider" value="D" required> Doctor</label>
              <label><input type="radio" name="provider" value="M" required> Midwife</label>
              <label><input type="radio" name="provider" value="N" required> Nurse</label>
            </div>
          </div>

          <div class="form-group">
            <label>Oxytocin after birth?</label>
            <div>
              <label><input type="radio" name="oxytocin_post_birth" value="Y" required> Yes</label>
              <label><input type="radio" name="oxytocin_post_birth" value="N" required> No</label>
            </div>
          </div>
        </div>
      </form>

      <div id="feedback-delivery" class="mt-3"></div>
      <div class="border border-secondary mt-4 rounded p-3 bg-white shadow">
        <?php require __DIR__ . '/../app/views/manage_invoice.php'; ?>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
  const form = document.getElementById("deliveryInfoForm");
  const fb   = document.getElementById("feedback-delivery");
  const API  = "http://localhost/hie/medisoft/app/api/maternity/save_maternity_record.php";
  const debounce=(fn,w=400)=>{let t;return(...a)=>{clearTimeout(t);t=setTimeout(()=>fn(...a),w)}};
  const show=(m,t="info")=>{fb.innerHTML=`<div class="alert alert-${t}">${m}</div>`;clearTimeout(show._t);show._t=setTimeout(()=>fb.innerHTML="",3000)};

  function getData(){
    return {
      client_id: document.getElementById("client_id_delivery").value,
      service:   document.getElementById("service_delivery").value,
      record_date: document.getElementById("record_date_delivery").value,
      delivery_mode: form.delivery_mode.value,
      delivery_location: form.querySelector('input[name="delivery_location"]:checked')?.value || null,
      complications: form.complications.value,
      episiotomy: form.querySelector('input[name="episiotomy"]:checked')?.value || null,
      provider: form.querySelector('input[name="provider"]:checked')?.value || null,
      oxytocin_post_birth: form.querySelector('input[name="oxytocin_post_birth"]:checked')?.value || null
    };
  }

  async function submit(){
    const payload = getData();
    if(!payload.client_id) return show("❌ Client ID missing","danger");
    try{
      const res=await fetch(API,{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(payload)});
      const txt=await res.text();let j=null;try{j=JSON.parse(txt);}catch{}
      if(res.ok && j?.success) show("✅ "+(j.message||"Saved"),"success"); else show("❌ "+(j?.message||txt),"danger");
    }catch(e){console.error(e);show("❌ Network error","danger");}
  }
  const deb=debounce(submit,400);
  form.querySelectorAll("input,select").forEach(el=>el.addEventListener("change",deb));
})();
</script>
