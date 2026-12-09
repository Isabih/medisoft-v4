<?php session_start(); ?>
<!doctype html>
<meta charset="utf-8">
<title>Eden test</title>
<body style="font-family:sans-serif;max-width:720px;margin:30px auto">
<p>Logged in as user_id: <b><?= htmlspecialchars((string)($_SESSION['user_id'] ?? 'NOT LOGGED IN')) ?></b></p>

<h3>1. Send OTP</h3>
<input id="m" value="1523900"> <button onclick="send()">Send OTP</button>

<h3>2. Verify OTP</h3>
<input id="sid" placeholder="session_id" size="40"><br>
<input id="otp" placeholder="OTP"> 
<select id="vt"><option>Outpatient</option><option>Inpatient</option><option>Dental</option><option>Optical</option><option>Maternity</option></select>
<button onclick="verify()">Verify</button>

<h3>3. Start visit</h3>
<input id="auth" placeholder="auth_code" size="40"><br>
<select id="g"><option>Male</option><option>Female</option></select>
<button onclick="startv()">Start visit</button>

<pre id="out" style="background:#eee;padding:10px;white-space:pre-wrap"></pre>
<script>
const base='app/api/eden/';
async function call(f,b){
  const r=await fetch(base+f+'.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(b)});
  const t=await r.text();
  document.getElementById('out').textContent='HTTP '+r.status+'\n'+t;
  try{const j=JSON.parse(t); if(j.session_id) sid.value=j.session_id; if(j.auth_code) auth.value=j.auth_code;}catch(e){}
}
function send(){call('send_otp',{member_number:m.value})}
function verify(){call('verify_otp',{session_id:sid.value,otp:otp.value,visit_type:vt.value,member_number:m.value})}
function startv(){call('start_visit',{auth_code:auth.value,registered_gender:g.value,cause_of_visit:'Illness'})}
</script>
