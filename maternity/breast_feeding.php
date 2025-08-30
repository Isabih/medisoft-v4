<?php
$client_id = $_GET['client_id'] ?? null;
$service   = $_GET['service'] ?? 5;
$date      = $_GET['date'] ?? date('Y-m-d');
?>
<link rel="stylesheet" href="styles.css">

<div class="main-container">
  <div class="form-wrapper">
    <div class="form-container">
      <form id="dischargeInfoForm" action="##" method="post">
        <input type="hidden" id="client_id_discharge" value="<?= htmlspecialchars($client_id ?? '') ?>">
        <input type="hidden" id="service_discharge" value="<?= htmlspecialchars($service ?? '') ?>">
        <input type="hidden" id="record_date_discharge" value="<?= htmlspecialchars($date ?? date('Y-m-d')) ?>">

        <h5 class="text-primary mb-3">Post-Delivery & Discharge Info</h5>
        <div class="form-grid">
          <div class="form-group">
            <label>Congenital malformations</label>
            <select id="malformations" required>
              <option value="">-- Select --</option>
              <option value="Y">Yes</option>
              <option value="N">No</option>
            </select>
          </div>

          <div class="form-group">
            <label>Breastfed within 1 hour</label>
            <select id="breastfed" required>
              <option value="">-- Select --</option>
              <option value="Y">Yes</option>
              <option value="N">No</option>
            </select>
          </div>

          <div class="form-group">
            <label>Observed 24hr</label>
            <select id="observation" required>
              <option value="">-- Select --</option>
              <option value="Y">Yes</option>
              <option value="N">No</option>
            </select>
          </div>

          <div class="form-group">
            <label>Newborn Discharge Date</label>
            <input type="date" id="discharge_newborn">
          </div>

          <div class="form-group">
            <label>Mother Discharge Date</label>
            <input type="date" id="discharge_mother">
          </div>
        </div>
      </form>

      <div id="feedback-discharge" class="mt-3"></div>
      <div class="border border-secondary mt-4 rounded p-3 bg-white shadow">
        <?php require __DIR__ . '/../app/views/manage_invoice.php'; ?>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
  const form=document.getElementById("dischargeInfoForm");
  const fb=document.getElementById("feedback-discharge");
  const API="http://localhost/hie/medisoft/app/api/maternity/save_maternity_record.php";
  const debounce=(fn,w=400)=>{let t;return(...a)=>{clearTimeout(t);t=setTimeout(()=>fn(...a),w)}};
  const show=(m,t="info")=>{fb.innerHTML=`<div class="alert alert-${t}">${m}</div>`;clearTimeout(show._t);show._t=setTimeout(()=>fb.innerHTML="",3000)};

  function getData(){
    return {
      client_id:document.getElementById("client_id_discharge").value,
      service:document.getElementById("service_discharge").value,
      record_date:document.getElementById("record_date_discharge").value,
      congenital_malformations:form.malformations.value,
      breastfed_within_hour:form.breastfed.value,
      observation_24hr:form.observation.value,
      discharge_date_newborn:form.discharge_newborn.value,
      discharge_date_mother:form.discharge_mother.value
    };
  }
  async function submit(){
    const p=getData();if(!p.client_id)return show("❌ Client ID required","danger");
    try{const r=await fetch(API,{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(p)});
      const txt=await r.text();let j=null;try{j=JSON.parse(txt);}catch{}
      if(r.ok&&j?.success)show("✅ "+(j.message||"Saved"),"success");else show("❌ "+(j?.message||txt),"danger");
    }catch(e){console.error(e);show("❌ Network error","danger");}
  }
  const deb=debounce(submit,400);
  form.querySelectorAll("input,select").forEach(el=>el.addEventListener("change",deb));
})();
</script>
