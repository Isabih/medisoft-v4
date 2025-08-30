<?php
$client_id = $_GET['client_id'] ?? null;
$service   = $_GET['service'] ?? 5;
$date      = $_GET['date'] ?? date('Y-m-d');
?>
<link rel="stylesheet" href="styles.css">

<div class="main-container">
  <div class="form-wrapper">
    <div class="header">
      <h1>Pregnancy Term</h1>
    </div>

    <div class="form-container">
      <form id="pregnancyTermForm" action="##" method="post">
        <input type="hidden" id="client_id_term" value="<?= htmlspecialchars($client_id ?? '') ?>">
        <input type="hidden" id="service_term" value="<?= htmlspecialchars($service ?? '') ?>">
        <input type="hidden" id="record_date_term" value="<?= htmlspecialchars($date ?? date('Y-m-d')) ?>">

        <div class="form-group">
          <label for="term">Term of Pregnancy</label>
          <select id="term" required>
            <option value="">-- Select Term --</option>
            <option value="Term delivery (37-42 weeks)">Term delivery (37-42 weeks)</option>
            <option value="Premature (<37 weeks)">Premature (&lt;37 weeks)</option>
            <option value="Post term (>42 weeks)">Post term (&gt;42 weeks)</option>
          </select>
        </div>
      </form>

      <div id="feedback-term" class="mt-3"></div>
      <div class="border border-secondary mt-4 rounded p-3 bg-white shadow">
        <?php require __DIR__ . '/../app/views/manage_invoice.php'; ?>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
  const form=document.getElementById("pregnancyTermForm");
  const fb=document.getElementById("feedback-term");
  const API="http://localhost/hie/medisoft/app/api/maternity/save_maternity_record.php";
  const debounce=(fn,w=400)=>{let t;return(...a)=>{clearTimeout(t);t=setTimeout(()=>fn(...a),w)}};
  const show=(m,t="info")=>{fb.innerHTML=`<div class="alert alert-${t}">${m}</div>`;clearTimeout(show._t);show._t=setTimeout(()=>fb.innerHTML="",3000)};

  function getData(){
    return {
      client_id:document.getElementById("client_id_term").value,
      service:document.getElementById("service_term").value,
      record_date:document.getElementById("record_date_term").value,
      pregnancy_term:form.term.value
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
  form.querySelectorAll("select").forEach(el=>el.addEventListener("change",deb));
})();
</script>
