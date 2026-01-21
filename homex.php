<?php
// homex.php — FINAL
// - MMI: success text ONLY in SweetAlert loader, then open modal with an inline OTP box
// - No separate “Verify OTP (MMI)” tab
// - RSSB/RAMA/CBHI unchanged (members modal)
// - No inline status message in the left panel

error_reporting(1|0);
$title = "Register Patient";

/* ===== session ===== */
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }

/* ===== includes ===== */

/* ===== session ===== */
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }

/* ===== includes ===== */
include __DIR__ . '/app/views/layouts/header.php';
include __DIR__ . '/link.php';
include __DIR__ . '/encounters/hie_credential.php';
include_once __DIR__ . '/app/api/get_one_client_info.php';

/* ===== guard auth ===== */
if (!($_SESSION['name'] ?? null)) { header("Location: login.php"); exit; }

/* ===== idle timeout ===== */
$idletime = 900;
if (isset($_SESSION['timeout'])) {
  $session_life = time() - $_SESSION['timeout'];
  if ($session_life > $idletime) { header("Location: logout.php"); exit; }
}
$_SESSION['timeout'] = time();

/* ===== data ===== */

/* ===== data ===== */
$insurances = $link->query("SELECT id, insurance FROM insurances");
$services   = $link->query("SELECT id, service FROM services");
$stations    = $link->query("SELECT sector_id, sector FROM sectors_client");
$sections   = $link->query("SELECT fosaid FROM address");
$section    = $sections->fetch_assoc() ?: [];
$user       = $_SESSION['user_id'] ?? '';
$offline    = getOffline();
$online     = (int)($offline['offline'] ?? 0);

/* ===== robust BASE URL ===== */
$doc = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
$dir = realpath(__DIR__);
if ($doc && $dir && strpos($dir, $doc) === 0) {
  $rel = str_replace(DIRECTORY_SEPARATOR, '/', substr($dir, strlen($doc)));
  $PHP_BASE = rtrim($rel, '/') . '/';
  if ($PHP_BASE === '//' || $PHP_BASE === '') $PHP_BASE = '/';
} else {
  $dirFromScript = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
  $PHP_BASE = ($dirFromScript === '' || $dirFromScript === '.') ? '/' : $dirFromScript . '/';
}

/* ===== origin ===== */
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : ($_SERVER['REQUEST_SCHEME'] ?? 'http');
$host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
$ORIGIN = $scheme . '://' . $host;

/* ===== RHIP Origin ===== */
$RHIP_ORIGIN = defined('RHIP_ORIGIN') ? RHIP_ORIGIN : ($_SERVER['RHIP_ORIGIN'] ?? 'http://localhost');
$services   = $link->query("SELECT id, service FROM services");
$stations    = $link->query("SELECT sector_id, sector FROM sectors_client");
$sections   = $link->query("SELECT fosaid FROM address");
$section    = $sections->fetch_assoc() ?: [];
$user       = $_SESSION['user_id'] ?? '';
$offline    = getOffline();
$online     = (int)($offline['offline'] ?? 0);

/* ===== robust BASE URL ===== */
$doc = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
$dir = realpath(__DIR__);
if ($doc && $dir && strpos($dir, $doc) === 0) {
  $rel = str_replace(DIRECTORY_SEPARATOR, '/', substr($dir, strlen($doc)));
  $PHP_BASE = rtrim($rel, '/') . '/';
  if ($PHP_BASE === '//' || $PHP_BASE === '') $PHP_BASE = '/';
} else {
  $dirFromScript = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
  $PHP_BASE = ($dirFromScript === '' || $dirFromScript === '.') ? '/' : $dirFromScript . '/';
}

/* ===== origin ===== */
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : ($_SERVER['REQUEST_SCHEME'] ?? 'http');
$host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
$ORIGIN = $scheme . '://' . $host;

/* ===== RHIP Origin ===== */
$RHIP_ORIGIN = defined('RHIP_ORIGIN') ? RHIP_ORIGIN : ($_SERVER['RHIP_ORIGIN'] ?? 'http://localhost');
?>
<script>
(function(){
  const ORIGIN = <?= json_encode($ORIGIN) ?>;
  const BASE   = <?= json_encode($PHP_BASE) ?>;
  const ROOT   = ORIGIN + (BASE.startsWith('/') ? BASE : ('/' + BASE));

  window.API = {
    rssbLookup  : ROOT + 'app/api/rssb_lookup.php',
    mmiLookup   : ROOT + 'app/api/mmi_lookup.php',
    mmiVerify   : ROOT + 'app/api/mmi_verify_otp.php',
    mmiReception: ROOT + 'app/api/mmi_patient_reception.php',
    getServices : ROOT + 'app/api/get_services.php',
    nidaLookup1 : ROOT + 'app/api/nida_lookup.php',
    nidaLookup2 : ROOT + 'app/api/get_one_client_info.php',
    nidaLookup3 : ROOT + 'app/api/nida_by_nid.php',
    ROOT,
    rhipOrigin  : <?= json_encode($RHIP_ORIGIN) ?>
  };
  window.base_url = BASE;
})();
</script>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
(function(){
  const ORIGIN = <?= json_encode($ORIGIN) ?>;
  const BASE   = <?= json_encode($PHP_BASE) ?>;
  const ROOT   = ORIGIN + (BASE.startsWith('/') ? BASE : ('/' + BASE));

  window.API = {
    rssbLookup  : ROOT + 'app/api/rssb_lookup.php',
    mmiLookup   : ROOT + 'app/api/mmi_lookup.php',
    mmiVerify   : ROOT + 'app/api/mmi_verify_otp.php',
    mmiReception: ROOT + 'app/api/mmi_patient_reception.php',
    getServices : ROOT + 'app/api/get_services.php',
    nidaLookup1 : ROOT + 'app/api/nida_lookup.php',
    nidaLookup2 : ROOT + 'app/api/get_one_client_info.php',
    nidaLookup3 : ROOT + 'app/api/nida_by_nid.php',
    ROOT,
    rhipOrigin  : <?= json_encode($RHIP_ORIGIN) ?>
  };
  window.base_url = BASE;
})();
</script>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<body>
  <div class="container-fluid bg-info" style="overflow-y:auto;">
    <div class="container pb-3">
      <?php
        require __DIR__ . "/php/header.php";
        createHeaderHome('home', 'Home', 'Insurance & UPID generate');
        $file = __DIR__ . '/scrape_login/assets/familyInfo.json';
        $familyInfo = json_decode(@file_get_contents($file));
      ?>

      <!-- ===== Top card: login ===== -->
      <div class="card-header border border-primary">
        <div class="row">
          <div class="col-12 col-md-3 col-lg-4">
            <h4 class="text-left mx-3 text-primary">Register Patient</h4>
          </div>

          <div class="col-12 col-md-5">
            <form class="row" method="POST" action=""
                  onsubmit="senddata(event);alert('You are logged in..!')">
              <div class="col-sm-8 d-flex">
                <label class="mt-2 mx-2">Kwivuza</label>
                <input type="text" class="form-control" placeholder="Tel" name="username" id="username" value="">
                <input type="password" class="form-control ms-2" placeholder="Enter password" name="pswd" id="pswd" value="">
              </div>
              <div class="col-sm-1">
                <button type="submit" id="login_btn" class="btn btn-primary">Login</button>
              </div>
            </form>
          </div>

          <div class="col-12 col-md-12 col-lg-12">
            <ul class="nav nav-tabs my-2" id="patientTabs" role="tablist">


              <li class="nav-item">
                <a class="nav-link active text-primary border border-primary mx-1 bg-light" id="add-patient-tab" data-bs-toggle="tab"
                <a class="nav-link active text-primary border border-primary mx-1 bg-light" id="add-patient-tab" data-bs-toggle="tab"
                  href="#addPatient" role="tab" aria-controls="addPatient" aria-selected="false">
                  Add New Patient
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link text-primary border border-primary mx-1 bg-light" id="existing-tab" data-bs-toggle="tab"
                  href="#existing" role="tab" aria-controls="existing" aria-selected="true">
                  Existing
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link text-primary border border-primary mx-1 bg-light" id="existing-tab" data-bs-toggle="tab"
                  href="#existing" role="tab" aria-controls="existing" aria-selected="true">
                  Existing
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link text-primary border border-primary mx-1 bg-light" id="new-service-tab" data-bs-toggle="tab"
                  href="#newService" role="tab" aria-controls="newService" aria-selected="false">
                  Get New Service
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link text-primary border border-primary mx-1 bg-light" id="ncds-tab" data-bs-toggle="tab" href="#ncds" role="tab"
                  aria-controls="ncds" aria-selected="false">
                  NCDS Patients
                </a>
              </li>
              <!-- ANC PATIENTS -->
              <li class="nav-item">
                <a class="nav-link text-primary border border-primary mx-1 bg-light" id="anc-tab" data-bs-toggle="tab" href="#anc" role="tab"
                  aria-controls="anc" aria-selected="false">
                  ANC Patients
                </a>
              </li>
              <!-- Triage Tab -->
              <li class="nav-item">
                <a class="nav-link text-primary border border-primary mx-1 bg-light" id="triage-tab" data-bs-toggle="tab" href="#triage"
                  role="tab" aria-controls="triage" aria-selected="false">
                  Triage
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link text-primary border border-primary mx-1 bg-light" id="tp-nida-tab" data-bs-toggle="tab" href="#tpNida"
                  role="tab" aria-controls="tpNida" aria-selected="false">
                  Update UPID
                </a>
            </ul>
            <div class="tab-content w-100 p-2 bg-light border border-secondary m-1 rounded" id="patientTabContent">

              <!-- Add New Patient  onmousemove="compareInputs()" -->
              <div class="tab-pane fade show active " id="addPatient" role="tabpanel" aria-labelledby="add-patient-tab">
                <div id="addPatientForm">
                  <?php include __DIR__ . '/app/views/forms/registration.php'; ?>
                </div>
              </div>

              <!-- Add New Patient  onmousemove="compareInputs()" -->
              <div class="tab-pane fade show active " id="addPatient" role="tabpanel" aria-labelledby="add-patient-tab">
                <div id="addPatientForm">
                  <?php include __DIR__ . '/app/views/forms/registration.php'; ?>
                </div>
              </div>

              <!-- Existing Patients -->
              <div class="tab-pane fade" id="existing" role="tabpanel" aria-labelledby="existing-tab">
              <div class="tab-pane fade" id="existing" role="tabpanel" aria-labelledby="existing-tab">
                <div class="col-12" id="existingPatientList">
                  <?php include __DIR__ . '/app/views/list_patients.php'; ?>
                </div>
              </div>

              <!-- New Service -->
              <div class="tab-pane fade" id="newService" role="tabpanel" aria-labelledby="new-service-tab">
                <div class="p-3">
                  <h5>New Service</h5>
                  <div class="col-12" id="newServicePatientList">
                    <?php include __DIR__ . '/app/views/new_service.php'; ?>
                  </div>
                </div>
              </div>

              <!-- NCDS Patients -->
              <div class="tab-pane fade" id="ncds" role="tabpanel" aria-labelledby="ncds-tab">
                <div class="p-3">
                  <h5>NCDS Patients</h5>
                  <div class="col-12" id="ncdsPatientList">
                    <?php include __DIR__ . '/app/views/ncds_patients.php'; ?>
                  </div>
                </div>
              </div>
            </div>

            <!-- Verify OTP tab removed -->

            <div class="tab-pane fade" id="receptionMMI">
              <div class="p-3">
                <h5>MMI Patient Reception</h5>
                <form class="row g-3" onsubmit="return submitMMIReception(event)">
                  <div class="col-md-2">
                    <label class="form-label">FOSA ID</label>
                    <input type="number" id="mmiReception_fosaid" class="form-control" value="<?= htmlspecialchars($section['fosaid'] ?? '') ?>" placeholder="1337" required>
                  </div>
                  <div class="col-md-3">
                    <label class="form-label">MMI Number</label>
                    <input type="text" id="mmiReception_mmiNo" class="form-control" placeholder="9484205-87" required>
                  </div>
                  <div class="col-md-2">
                    <label class="form-label">OTP Code</label>
                    <input type="text" id="mmiReception_otp" class="form-control" placeholder="123456" required>
                  </div>
                  <div class="col-md-3">
                    <label class="form-label">Patient Type</label>
                    <select id="mmiReception_typeNum" class="form-control" required>
                      <option value="1">1 — Normal Illness (15% patient / 85% MMI)</option>
                      <option value="2">2 — Road Accident (0% patient / 100% MMI)</option>
                      <option value="3">3 — Professional Disease (0% patient / 100% MMI)</option>
                    </select>
                    <div class="form-text">Rules will auto-set the split.</div>
                  </div>
                  <div class="col-md-1">
                    <label class="form-label">% Patient</label>
                    <input type="number" id="mmiReception_patientPct" class="form-control" value="15" min="0" max="100" readonly>
                  </div>
                  <div class="col-md-1">
                    <label class="form-label">% MMI</label>
                    <input type="number" id="mmiReception_mmiPct" class="form-control" value="85" min="0" max="100" readonly>
                  </div>
                  <div class="col-md-12">
                    <label class="form-check"><input type="checkbox" id="mmiReception_rx" class="form-check-input"><span class="form-check-label">Prescription required</span></label>
                  </div>
                  <div class="col-md-12 d-flex align-items-center gap-2">
                    <button class="btn btn-success" id="mmiReceptionBtn" type="submit">Submit Reception</button>
                    <div id="mmiReceptionMsg" class="small text-muted"></div>
                    <span id="mmiRuleChip" class="chip info" style="display:none;"></span>
                  </div>
                </form>
                <div id="mmiReceptionResult" class="mt-3"></div>
              </div>
            </div>

          </div>
        </div>
      </div>

      <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= $error ?></div>
      <?php endif; ?>

    </div>
  </div>

  <?php include __DIR__ . '/app/views/layouts/footer.php'; ?>

<!-- ===== Modal: Household (+ inline OTP box for MMI) ===== -->
<div class="modal fade" id="eligibilityModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-3 flex-wrap">
          <h5 class="modal-title mb-0">Select Patient from Household</h5>
          <span id="famStatusChip" class="chip">-</span>
          <div class="small">Is Government Sponsored: <span id="famGovChip" class="chip info">-</span></div>
        </div>
        <button type="button" class="btn-close" id="eligibilityCloseX" aria-label="Close"></button>
      </div>

      <div class="modal-body">
        <!-- Inline OTP (visible only for provider MMI) -->
        <div id="mmiInlineOtpBox" class="alert alert-light border rounded-3 mb-3" style="display:none;">
          <div class="d-flex align-items-end gap-2 flex-wrap">
            <div>
              <label class="form-label mb-1">MMI Number</label>
              <input type="text" id="mmiOtp_mmiNo_inline" class="form-control" readonly>
            </div>
            <div>
              <label class="form-label mb-1">OTP Code</label>
              <input type="text" id="mmiOtp_code_inline" class="form-control" placeholder="123456">
            </div>
            <div class="pb-1">
              <button class="btn btn-primary mt-4" id="mmiOtpBtn_inline" onclick="verifyMMIOTPInline()">Verify OTP</button>
            </div>
            <div id="mmiOtpMsg_inline" class="small text-muted mt-4"></div>
          </div>
          <div id="mmiOtpResult_inline" class="mt-3"></div>
        </div>

        <div id="householdGrid" class="hh-grid"></div>
      </div>

      <div class="modal-footer">
        <button type="button" id="eligibilityCloseBtn" class="btn btn-secondary">Close</button>
      </div>
    </div>
  </div>
</div>

<style>
  #eligibilityModal .modal-content{ border-radius:12px; position: relative; right:35rem; }
  #eligibilityModal .modal-body{ max-height: calc(100vh - 9rem); overflow-y: auto; -webkit-overflow-scrolling: touch; }
  .hh-grid{ display:grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap:16px; }
  .hh-card{ border:1px solid #e5e7eb;border-radius:12px;padding:14px;background:#fff; box-shadow:0 4px 10px rgba(0,0,0,.04); cursor:pointer; transition:transform .15s ease, box-shadow .15s ease; }
  .hh-card:hover{ box-shadow:0 12px 24px rgba(0,0,0,.08); transform:translateY(-2px) }
  .chip{font-size:.78rem;padding:.15rem .55rem;border-radius:999px;border:1px solid transparent;display:inline-block}
  .chip.ok{background:#e6ffed;color:#065f46;border-color:#a7f3d0}
  .chip.no{background:#fde2e2;color:#991b1b;border-color:#fecaca}
  .chip.info{background:#eef2ff;color:#3730a3;border-color:#c7d2fe}
  .chip.head{background:#e0f2fe;color:#075985;border-color:#bae6fd}
</style>

<!-- ===== Utilities ===== -->
<script>
  function escapeHtml(s){return String(s??'').replace(/[&<>]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;'}[c]));}
  function updateMMIRule(){
    var sel=document.getElementById('mmiReception_typeNum');
    var pt=document.getElementById('mmiReception_patientPct');
    var mp=document.getElementById('mmiReception_mmiPct');
    var chip=document.getElementById('mmiRuleChip');
    if(!(sel&&pt&&mp))return;
    var n=Number(sel.value); var r={patient:15,mmi:85,label:'Normal Illness — 15% / 85%'};
    if (n===2||n===3) r={patient:0,mmi:100,label:(n===2?'Road Accident':'Professional Disease')+' — 0% / 100%'};
    pt.value=r.patient; mp.value=r.mmi; if(chip){chip.textContent=r.label; chip.style.display='inline-block';}
  }
  document.getElementById('mmiReception_typeNum')?.addEventListener('change', updateMMIRule);
  document.addEventListener('DOMContentLoaded', updateMMIRule);
</script>

<!-- ===== Keep modal as body child & load services ===== -->
<script>
  document.addEventListener('DOMContentLoaded', () => {
    const m = document.getElementById('eligibilityModal');
    if (m && m.parentNode !== document.body) document.body.appendChild(m);

    document.getElementById('eligibilityCloseX')?.addEventListener('click', closeEligibilityModal);
    document.getElementById('eligibilityCloseBtn')?.addEventListener('click', closeEligibilityModal);

    fetch(window.API.getServices)
      .then(r=>r.json()).then(d=>{
        if (d?.status==='success' && Array.isArray(d.data)){
          const sel=document.getElementById('services');
          if (sel){ d.data.forEach(s=>{ const o=document.createElement('option'); o.value=s.id; o.textContent=s.service; sel.appendChild(o); }); }
        }
      }).catch(()=>{});
  });

  function openEligibilityModal(){
    const el = document.getElementById('eligibilityModal');
    if (window.bootstrap?.Modal){ bootstrap.Modal.getOrCreateInstance(el).show(); }
    else { el.classList.add('show','d-block'); document.body.classList.add('modal-open'); }
  }
  function closeEligibilityModal(){
    const el = document.getElementById('eligibilityModal');
    if (window.bootstrap?.Modal){ bootstrap.Modal.getOrCreateInstance(el).hide(); }
    else { el.classList.remove('show','d-block'); document.body.classList.remove('modal-open'); }
  }
</script>

<!-- ===== Household renderer (with MMI OTP box trigger) ===== -->
<script>
  function installEligTools(members, eligible, raw){
    try{
      window.__elig = {
        raw, members, eligible,
        copy(){ const txt=JSON.stringify(eligible,null,2); navigator.clipboard?.writeText(txt); },
        download(){ const blob=new Blob([JSON.stringify({members, eligible, raw},null,2)],{type:'application/json'}); const a=document.createElement('a'); a.href=URL.createObjectURL(blob); a.download='eligibility.json'; document.body.appendChild(a); a.click(); a.remove(); setTimeout(()=>URL.revokeObjectURL(a.href),1000); }
      };
    }catch(_){}
  }

  function openEligibilityModalWithMembers(members, meta){
    const modalEl = document.getElementById('eligibilityModal');
    const grid    = document.getElementById('householdGrid');
    const famChip = document.getElementById('famStatusChip');
    const govChip = document.getElementById('famGovChip');
    const otpBox  = document.getElementById('mmiInlineOtpBox');
    if (!modalEl || !grid) return;

    const famStatus = (meta?.famStatus || 'ELIGIBLE').toUpperCase();
    const gov = meta?.gov;

    if (famChip){ famChip.textContent = (meta?.provider ? (meta.provider+': '+famStatus) : famStatus); famChip.className='chip ' + (famStatus==='ELIGIBLE'?'ok':'no'); }
    if (govChip){ govChip.textContent = (gov==null ? '-' : String(!!gov)); }

    // Show inline OTP ONLY for MMI provider
    if (meta?.provider === 'MMI') {
      otpBox.style.display = '';
      const mmiNo = (members?.[0]?.mmiNo || '') || '';
      const mmiField = document.getElementById('mmiOtp_mmiNo_inline');
      if (mmiField) mmiField.value = mmiNo;
    } else {
      otpBox.style.display = 'none';
    }

    grid.innerHTML = (members||[]).map((m, i) => `
      <div class="hh-card" data-i="${i}">
        <div class="title-up fw-bold mb-1">${escapeHtml(m.name || '—')}</div>
        <div class="muted">Id: ${escapeHtml(m.id || '—')}</div>
        <div class="muted">Gender: ${escapeHtml(m.gender||'—')}</div>
        <div class="muted">D.O.B: ${escapeHtml(m.dob||'—')}</div>
        <div class="muted">Is Eligible: ${m.isEligible ? 'true' : 'false'}</div>
        <div class="mt-2"><span class="chip ${m.type==='HEAD'?'head':'info'}">${escapeHtml(m.type||'BENEFICIARY')}</span></div>
      </div>
    `).join('');

    grid.querySelectorAll('.hh-card').forEach(card => {
      card.addEventListener('click', () => {
        const idx = Number(card.getAttribute('data-i')||'0');
        const m = members[idx] || {};
        const nidEl  = document.getElementById('nida');
        const beneSel = document.getElementById('benes_select');
        const beneNameInput = document.getElementById('benes_name') || document.getElementById('bene');

        if (nidEl && m.id && /^\d{16}$/.test(String(m.id).replace(/\D+/g,''))) {
          nidEl.value = String(m.id).replace(/\D+/g,'');
          nidEl.dispatchEvent(new Event('input', {bubbles:true}));
        }

        if (beneSel && m.name) {
          let matched = false;
          for (let i=0;i<beneSel.options.length;i++){
            if (beneSel.options[i].value === m.name){ beneSel.selectedIndex = i; matched = true; break; }
          }
          if (!matched) {
            const opt = new Option(m.name, m.name);
            opt.setAttribute('data-nid', m.id || '');
            beneSel.appendChild(opt);
            beneSel.value = m.name;
          }
          beneSel.dispatchEvent(new Event('change', {bubbles:true}));
        } else if (beneNameInput && m.name) {
          beneNameInput.value = m.name;
          beneNameInput.dispatchEvent(new Event('input', {bubbles:true}));
        }

        closeEligibilityModal();
      });
    });

    openEligibilityModal();
  }

  function openEligibilityModalWith(json){
    const info = json?.data?.details || {};
    const famStatus = String(info.status || (json?.data?.is_eligible ? 'ELIGIBLE' : 'NOT_ELIGIBLE')).toUpperCase();
    const gov = (info.isGovermentSponsored ?? info.isGovernmentSponsored ?? null);
    const members = normalizeMembersFromRSSB(json);
    openEligibilityModalWithMembers(members, { famStatus, gov, provider: 'RSSB' });
    window.__populateBeneFromEligibility?.(members);
  }
</script>

<!-- ===== Eligibility flow (checks; shows OTP box for MMI) ===== -->
<script>
  function normalizeMembersFromRSSB(json){
    const d = json?.data?.details || json?.data || {};
    let arr = Array.isArray(d.members) ? d.members
            : Array.isArray(d.householdMembers) ? d.householdMembers
            : Array.isArray(d.results) ? d.results
            : [];
    if ((!arr || arr.length === 0) && (d.firstName || d.lastName || d.nationalId || d.cardId)) {
      arr = [{ firstName:d.firstName||'', lastName:d.lastName||'', dateOfBirth:d.dateOfBirth||d.dob||d.birthDate||'', gender:d.gender||'',
               isEligible:(typeof d.isEligible==='boolean')?d.isEligible:(json?.data?.is_eligible===true),
               documentNumber:d.nationalId||d.cardId||d.mainAffiliateId||'', type:'BENEFICIARY', upid:d.upid||d.UPID||'' }];
    }
    return arr.map(m => {
      const name = [m.firstName,m.middleName,m.lastName].filter(Boolean).join(' ').trim() || (m.name||'').trim();
      const nid  = m.documentNumber || m.nationalId || m.nid || m.id || '';
      const elig = (typeof m.isEligible === 'boolean') ? m.isEligible : (String(m.status||'').toUpperCase()==='ELIGIBLE');
      return { name: name||'—', id: nid||'—', upid: m.upid||'', gender:(m.gender||'').toUpperCase(), dob:m.dateOfBirth||m.dob||m.birthDate||'—', type:(m.type||m.role||'').toUpperCase(), isEligible: !!elig, _raw:m };
    });
  }

  function normalizeMembersFromMMI(json){
    const p = json?.data?.data?.patient || {};
    const nm = [p.fnames, p.lnames].filter(Boolean).join(' ').trim();
    const member = { name: nm||'—', id: (p.nid||'').toString(), gender:(p.sex||'').toUpperCase(), dob:p.dob||'—',
                     type:'BENEFICIARY', isEligible:true, mmiNo:p.mmiNo||'', tel:p.tel||'', status:p.activeStatus||'', _raw:p };
    return member.name || member.id ? [member] : [];
  }

  document.addEventListener('DOMContentLoaded', function(){
    const btn = document.getElementById('checkEligibilityBtn');
    const ins = document.getElementById('insurance_id');
    if (ins && ins.disabled) ins.disabled = false;

    // Hide inline status line entirely
    const inlineLine = document.getElementById('benes_eligibility');
    if (inlineLine){ inlineLine.textContent=''; inlineLine.style.display='none'; }

    if (!btn || window.__eligHooked) return;
    window.__eligHooked = true;

    btn.addEventListener('click', async () => {
      const scheme = deriveSchemeFromSelect();
      const affiliation = (document.getElementById('affiliationInput')?.value || '').trim();
      const fosaField   = document.getElementById('mmiFosa');
      const defaultFosa = "<?= htmlspecialchars($section['fosaid'] ?? '') ?>";
      const fosaid = (fosaField && fosaField.style.display !== 'none' && fosaField.value.trim())
        ? fosaField.value.trim() : defaultFosa;

      if (!document.getElementById('insurance_id')?.value) { Swal.fire({icon:'warning',title:'Select Insurance',text:'Please select Insurance first.'}); return; }
      if (!affiliation) { Swal.fire({icon:'warning',title:'Missing number',text:'Enter the affiliation / insurance number.'}); return; }

      const prev = btn.innerHTML;
      btn.disabled = true; btn.innerText = 'Checking…';

      Swal.fire({ title:'Checking eligibility…', html:'Please wait while we contact the provider.', allowOutsideClick:false, allowEscapeKey:false, didOpen: () => { Swal.showLoading(); } });

      try {
        if (scheme === 'mmi') {
          const payload = { mmiNumber: affiliation, fosaid, sendOTP: true };
          const res = await fetch(window.API.mmiLookup, { method:'POST', headers:{'Content-Type':'application/json','Accept':'application/json'}, body: JSON.stringify(payload) });
          const json = await res.json().catch(()=>({}));
          installEligTools([], [], json);

          const ok = !!(json && (json.success === true || json?.data?.success === true || json?.data?.mmiNo || json?.data?.valid === true));
          if (ok) {
            const mmiMembers = normalizeMembersFromMMI(json);
            Swal.hideLoading();
            Swal.update({ icon:'success', title:'Patient found', html:'OTP processing completed', showConfirmButton:false });
            setTimeout(() => {
              Swal.close();
              if (mmiMembers.length){
                // Prefill inline OTP box with mmiNo before opening
                const mmiNo = json?.data?.data?.patient?.mmiNo || json?.data?.mmiNo || affiliation || '';
                const fld = document.getElementById('mmiOtp_mmiNo_inline'); if (fld) fld.value = mmiNo;
                openEligibilityModalWithMembers(mmiMembers, { famStatus:'ELIGIBLE', gov:null, provider:'MMI' });
              }
            }, 1400);
          } else {
            Swal.hideLoading();
            Swal.update({ icon:'error', title:'Not eligible', html: escapeHtml(json?.message || 'MMI did not return an eligible member.'), showConfirmButton:true });
          }
          return;
        }

        // RSSB/CBHI/RAMA
        const payload = { scheme, identifier: affiliation, origin: (window.API?.rhipOrigin || location.origin) };
        const res = await fetch(window.API.rssbLookup, { method:'POST', headers:{'Content-Type':'application/json','Accept':'application/json'}, body: JSON.stringify(payload) });

        const text = await res.text(); let json = {}; try { json = text ? JSON.parse(text) : {}; } catch {}
        const members = normalizeMembersFromRSSB(json);
        const eligible = members.filter(m => m.isEligible === true);
        installEligTools(members, eligible, json);

        const httpOk = (res.ok || json?.http === 200 || json?.status === 'success');
        const likelyOk = httpOk || (json?.data?.is_eligible === true) || !!eligible.length;

        Swal.close();
        if (likelyOk) {
          Swal.fire({ icon:'success', title:'Eligibility verified', text:(json?.data?.message || json?.message || 'Member eligibility confirmed.'), timer:2000, showConfirmButton:false });
        } else {
          Swal.fire({ icon:'error', title:'Not eligible / no match', text: json?.message || 'No eligible member found.' });
        }

        if ((json?.data?.details && (Array.isArray(json.data.details.members) ? json.data.details.members.length : true)) || members.length) {
          openEligibilityModalWith(json);
        }
      } catch (e) {
        Swal.close(); Swal.fire({ icon:'error', title:'Eligibility check failed', text:'Please try again.' });
      } finally {
        btn.disabled = false; btn.innerHTML = prev;
      }
    });
  });

  function deriveSchemeFromSelect(){
    const sel=document.getElementById('insurance_id');
    const txt=(sel && sel.options[sel.selectedIndex]) ? String(sel.options[sel.selectedIndex].text||'') : '';
    const s=txt.toLowerCase();
    if (s.includes('mmi')) return 'mmi';
    if (s.includes('rssb') || s.includes('rama')) return 'rama';
    if (s.includes('musa') || s.includes('cbhi') || s.includes('mutuel')) return 'cbhi';
    return 'cbhi';
  }
</script>

<!-- ===== MMI: inline OTP verify + Reception ===== -->
<script>
  function renderMMIVerificationCard(resp, targetId){
    const data = resp?.data || {};
    const html = `
      <div class="card" style="border:1px solid #e5e7eb;border-radius:12px;">
        <div class="card-header d-flex align-items-center gap-2">
          <span class="chip ${resp?.success===true?'ok':'no'}">${resp?.success===true?'OTP VERIFIED':'FAILED'}</span>
          <span class="chip info">MMI</span>
        </div>
        <div class="card-body">
          <div class="fw-bold mb-2">Verification Details</div>
          <div class="muted">MMI No: ${escapeHtml(data.mmiNo||'-')}</div>
          <div class="muted">Verified At: ${escapeHtml(data.verifiedAt||'-')}</div>
          <div class="muted">Verified By: ${escapeHtml(data.verifiedBy||'-')}</div>
          <div class="muted">Notes: ${escapeHtml(data.verificationNotes||'-')}</div>
          <div class="muted">Provider: ${escapeHtml(data.provider||'-')}</div>
        </div>
      </div>`;
    const box = document.getElementById(targetId);
    if (box) box.innerHTML = html;
  }

  async function verifyMMIOTPInline(){
    const mmiNumber = (document.getElementById('mmiOtp_mmiNo_inline')?.value || '').trim();
    const theOtp    = (document.getElementById('mmiOtp_code_inline')?.value || '').trim();
    const btn       = document.getElementById('mmiOtpBtn_inline');
    const msg       = document.getElementById('mmiOtpMsg_inline');
    const outId     = 'mmiOtpResult_inline';

    if (!mmiNumber){ Swal.fire({icon:'warning',title:'Missing MMI number',text:'Please enter the MMI Number.'}); return false; }
    if (!theOtp){ Swal.fire({icon:'warning',title:'Missing OTP',text:'Please enter the OTP code.'}); return false; }
    if (btn) btn.disabled = true; if (msg) msg.textContent = 'Verifying...';

    const r = await fetch(window.API.mmiVerify, {
      method: 'POST', headers: {'Content-Type':'application/json','Accept':'application/json'},
      body: JSON.stringify({ mmiNumber, otpCode: theOtp })
    }).then(x=>x.json()).catch(()=>null);

    if (btn) btn.disabled = false;
    if (!r) { if (msg) msg.textContent = 'Verification failed.'; return false; }
    if (msg) msg.textContent = r.message || (r.success ? 'OTP verified' : 'Verification completed.');
    try { localStorage.setItem('mmi_last_patient', JSON.stringify({ mmiNo: r.data?.data?.mmiNo || mmiNumber })); localStorage.setItem('mmi_last_otp', theOtp); } catch(_){}
    renderMMIVerificationCard(r || {}, outId);
    return false;
  }

  function renderMMIReceptionCard(resp){
    const d = resp?.data || {};
    const html = `
      <div class="card" style="border:1px solid #e5e7eb;border-radius:12px;">
        <div class="card-header d-flex align-items-center gap-2">
          <span class="chip ${resp?.success===true?'ok':'no'}">${resp?.success===true?'SUBMITTED':'FAILED'}</span>
          <span class="chip info">MMI</span>
        </div>
        <div class="card-body">
          <div class="fw-bold mb-2">Reception Details</div>
          <div class="muted">Reception No: ${escapeHtml(d.receptionNo||'-')}</div>
          <div class="muted">FOSA ID: ${escapeHtml(d.fosaid||'-')}</div>
          <div class="muted">BP Code: ${escapeHtml(d.bpCode||'-')}</div>
          <div class="muted">MMI No: ${escapeHtml(d.mmiNo||'-')}</div>
          <div class="muted">Patient Type #: ${escapeHtml(d.patientTypeNo||'-')}</div>
          <div class="muted">Date: ${escapeHtml(d.receptionDate||'-')}</div>
          <div class="muted">Status: ${escapeHtml(d.status||'-')}</div>
        </div>
      </div>`;
    const box = document.getElementById('mmiReceptionResult');
    if (box) box.innerHTML = html;
  }

  async function submitMMIReception(e){
    e.preventDefault();
    const fosa   = document.getElementById('mmiReception_fosaid');
    const mmi    = document.getElementById('mmiReception_mmiNo');
    const otp    = document.getElementById('mmiReception_otp');
    const typeNo = document.getElementById('mmiReception_typeNum');
    const pctPt  = document.getElementById('mmiReception_patientPct');
    const pctMMI = document.getElementById('mmiReception_mmiPct');
    const rx     = document.getElementById('mmiReception_rx');
    const btn    = document.getElementById('mmiReceptionBtn');
    const msg    = document.getElementById('mmiReceptionMsg');
    const out    = document.getElementById('mmiReceptionResult');

    if (out) out.innerHTML = '';
    if (msg) msg.textContent = '';

    const payload = {
      fosaid: Number((fosa?.value || '').trim()),
      mmiNumber: (mmi?.value || '').trim(),
      otpCode: (otp?.value || '').trim(),
      patientTypeNumber: Number((typeNo?.value || '0').trim()),
      patientPercent: Number((pctPt?.value || '0').trim()),
      mmiPercent: Number((pctMMI?.value || '0').trim()),
      prescriptionRequired: !!(rx?.checked)
    };

    if (!payload.fosaid){ Swal.fire({icon:'warning',title:'FOSA ID required'}); return false; }
    if (!payload.mmiNumber){ Swal.fire({icon:'warning',title:'MMI Number required'}); return false; }
    if (!payload.otpCode){ Swal.fire({icon:'warning',title:'OTP Code required'}); return false; }
    if (!payload.patientTypeNumber){ Swal.fire({icon:'warning',title:'Select patient type'}); return false; }
    if (payload.patientPercent + payload.mmiPercent !== 100){ Swal.fire({icon:'warning',title:'Percentages must sum to 100'}); return false; }

    if (btn) btn.disabled = true;
    if (msg) msg.textContent = 'Submitting reception...';

    const r = await fetch(window.API.mmiReception, {
      method: 'POST', headers: {'Content-Type':'application/json','Accept':'application/json'},
      body: JSON.stringify(payload)
    }).then(x=>x.json()).catch(()=>null);

    if (btn) btn.disabled = false;
    if (!r) { if (msg) msg.textContent = 'Reception failed.'; return false; }

    if (msg) msg.textContent = r.message || (r.success ? 'Reception submitted successfully' : 'Reception completed.');
    Swal.fire({ icon: r.success ? 'success' : 'error', title: r.success ? 'Reception submitted' : 'Reception failed', text: r.message || (r.success ? 'MMI reception created.' : 'Please check your inputs.') });
    try { localStorage.setItem('mmi_last_patient', JSON.stringify({ mmiNo: payload.mmiNumber })); localStorage.setItem('mmi_last_otp', payload.otpCode); } catch(_){}
    renderMMIReceptionCard(r || {});
    return false;
  }
</script>

<!-- ===== Bootstrap fallbacks ===== -->
<script>
  (function ensureBSCSS(){
    if (!document.querySelector('link[href*="bootstrap"],link[href*="cdn.jsdelivr.net"][href*="bootstrap"]')) {
      var l=document.createElement('link'); l.rel='stylesheet';
      l.href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css';
      l.crossOrigin='anonymous'; document.head.appendChild(l);
    }
  })();
  (function ensureBSJS(){
    if (!window.bootstrap) {
      var s=document.createElement('script');
      s.src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js";
      s.crossOrigin="anonymous";
      document.body.appendChild(s);
    }
  })();
</script>
</body>
