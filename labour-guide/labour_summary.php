<?php
// lnr_index.php
session_start();
require __DIR__ . '/../link2.php'; // your Database class

$db = (new Database())->connect();
$rows = $db->query("SELECT id, patient_name, blood_loss_ml, discharge_date, discharge_time, created_at FROM labour_newborn_records ORDER BY id DESC LIMIT 25")->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Labour & Newborn Record – Auto-save</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
  body{font-size:14px}
  .form-section-title{font-weight:600;margin-top:1rem;border-left:4px solid #0d6efd;padding-left:.5rem}
  .save-badge{opacity:0;transition:opacity .25s;font-size:.85rem}
  .save-badge.show{opacity:1}
  .toast-container{position:fixed;top:12px;right:12px;z-index:1080}
</style>
</head>
<body class="bg-light">
<div class="container py-4">
  <h1 class="h4 mb-3">Labour & Newborn Record – Auto-save (on blur)</h1>

  <!-- keeps the current row id once first field is saved -->
  <input type="hidden" id="entry_id" value="">

  <div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
      <span>Data Entry (auto-saves when a field loses focus)</span>
      <span id="saveBadge" class="badge text-bg-success save-badge">Saved</span>
    </div>
    <div class="card-body">
      <div class="row g-3">

        <!-- LABOUR SUMMARY (from your form) -->
        <div class="col-12 form-section-title">Labour Summary</div>
        <div class="col-md-3">
          <label class="form-label">Patient id</label>
          <input class="form-control autosave" data-field="patient_id" type="text">
        </div>
        <div class="col-md-3">
          <label class="form-label">Date</label>
          <input class="form-control autosave" data-field="labour_date" type="date">
        </div>
        <div class="col-md-3">
          <label class="form-label">Time</label>
          <input class="form-control autosave" data-field="labour_time" type="time">
        </div>
        <div class="col-md-6">
          <label class="form-label">Mode of childbirth</label>
          <select class="form-select autosave" data-field="mode_childbirth">
            <option value="">— choose —</option>
            <option value="Spontaneous_vaginal_birth">Spontaneous vaginal birth</option>
            <option value="Cesarean_birth">Cesarean birth</option>
            <option value="Vacuum_assisted_birth">Vacuum-assisted birth</option>
            <option value="Other">Other</option>
          </select>
        </div>

        <div class="col-md-6">
          <label class="form-label">Conducted by</label>
          <!-- <input class="form-control autosave" data-field="conducted_by" type="text" placeholder="Obstetrician / Midwife / Nurse / Other"> -->
        <select class="form-select autosave" data-field="conducted_by">
            <option value="">— choose —</option>
            <option value="Obstetrician">Obstetrician</option>
            <option value="Midwife">Midwife</option>
            <option value="Nurse">Nurse</option>
            <option value="Other">Other</option>
          </select>
        </div>

        <div class="col-12">
          <label class="form-label">Uterotonics for AMTSL</label>
          <input class="form-control autosave" data-field="uterotonics" type="text" placeholder="oxytocin / misoprostol / carbetocin">
        </div>
        <div class="col-md-3">
          <label class="form-label">Dose</label>
          <input class="form-control autosave" data-field="dose" type="text" placeholder="e.g., 10 IU">
        </div>
        <div class="col-md-3">
          <label class="form-label">Placenta delivery time</label>
          <input class="form-control autosave" data-field="placenta_time" type="time">
        </div>
        <div class="col-md-3">
          <label class="form-label">Placenta delivery mode</label>
          <select class="form-select autosave" data-field="placenta_mode">
            <option value="">— choose —</option>
            <option value="Spontaneous">Spontaneous</option>
            <option value="Manual_removal">Manual removal</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Time of administration</label>
          <input class="form-control autosave" data-field="administration_time" type="time">
        </div>

        <div class="col-md-3">
          <label class="form-label">Placenta completeness</label>
          <select class="form-select autosave" data-field="placenta_complete">
            <option value="">— choose —</option>
            <option value="complete">Complete</option>
            <option value="Incomplete">Incomplete</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Fundus firmly contracted</label>
          <select class="form-select autosave" data-field="fundus_contracted">
            <option value="">— choose —</option>
            <option value="Y">Yes</option>
            <option value="N">No</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Blood loss (mL)</label>
          <input class="form-control autosave" data-field="blood_loss_ml" type="number" min="0">
        </div>
        <div class="col-md-3">
          <label class="form-label">Perineum</label>
          <select class="form-select autosave" data-field="perineum">
            <option value="">— choose —</option>
            <option value="">Intact</option>
            <option value="1st_degree">1st degree</option>
            <option value="2nd_degree">2nd degree</option>
            <option value="3rd_degree">3rd degree</option>
            <option value="4th_degree">4th degree</option>
            <option value="episiotomy">Episiotomy</option>
          </select>
        </div>

        <div class="col-md-6">
          <label class="form-label">Repaired by</label>
          <input class="form-control autosave" data-field="repaired_by" type="text">
        </div>
        <div class="col-md-6">
          <label class="form-label">Complications</label>
          <input class="form-control autosave" data-field="complications" type="text" placeholder="Tight cord / Nuchal cord / Shoulder dystocia / Other">
        </div>

        <!-- PPH -->
        <div class="col-12 form-section-title">PPH Diagnosis</div>
        <div class="col-md-4">
          <label class="form-label">PPH present?</label>
          <select class="form-select autosave" data-field="pph_present">
            <option value="">— choose —</option>
            <option value="N">No</option>
            <option value="Y">Yes</option>
          </select>
        </div>
        <div class="col-md-8">
          <label class="form-label">PPH management</label>
          <input class="form-control autosave" data-field="pph_management" type="text">
        </div>
        <div class="col-md-4">
          <label class="form-label">PPH blood loss (mL)</label>
          <input class="form-control autosave" data-field="pph_blood_loss_ml" type="number" min="0">
        </div>
        <div class="col-md-4">
          <label class="form-label">PPH Date</label>
          <input class="form-control autosave" data-field="pph_date" type="date">
        </div>
        <div class="col-md-4">
          <label class="form-label">PPH Time</label>
          <input class="form-control autosave" data-field="pph_time" type="time">
        </div>

        <!-- NEWBORN (right column in your form) -->
        <div class="col-12 form-section-title">Newborn</div>
        <div class="col-md-4">
          <label class="form-label">LMP (date)</label>
          <input class="form-control autosave" data-field="lmp_date" type="date">
        </div>
        <div class="col-md-2">
          <label class="form-label">GA (weeks)</label>
          <input class="form-control autosave" data-field="ga_weeks" type="number" min="0">
        </div>
        <div class="col-md-6">
          <label class="form-label">Outcome</label>
          <select class="form-select autosave" data-field="newborn_outcome">
            <option value="">— choose —</option>
            <option value="bornalive">Born alive</option>
            <option value="Stillbirth">Stillbirth</option>
            <option value="dead<24h">Dead &lt;24h</option>
            <option value="dead>24h">Dead &gt;24h</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Cord cut at (time)</label>
          <input class="form-control autosave" data-field="cord_cut_time" type="time">
        </div>
        <div class="col-md-3">
          <label class="form-label">APGAR 1 min</label>
          <input class="form-control autosave" data-field="apgar_1min" type="number" min="0" max="10">
        </div>
        <div class="col-md-3">
          <label class="form-label">APGAR 5 min</label>
          <input class="form-control autosave" data-field="apgar_5min" type="number" min="0" max="10">
        </div>
        <div class="col-md-3">
          <label class="form-label">APGAR 10 min</label>
          <input class="form-control autosave" data-field="apgar_10min" type="number" min="0" max="10">
        </div>
        <div class="col-md-3">
          <label class="form-label">Resuscitation</label>
          <select class="form-select autosave" data-field="resuscitation">
            <option value="">— choose —</option>
            <option value="none">None</option>
            <option value="Stimulation">Stimulation</option>
            <option value="Bag&mask">Bag & mask</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Gender</label>
          <select class="form-select autosave" data-field="gender">
            <option value="">— choose —</option>
            <option value="M">Male</option>
            <option value="F">Female</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Weight (kg)</label>
          <input class="form-control autosave" data-field="weight_kg" type="number" min="0" step="0.01">
        </div>
        <div class="col-md-3">
          <label class="form-label">Skin-to-skin ≥1h</label>
          <select class="form-select autosave" data-field="skin_to_skin">
            <option value="">— choose —</option>
            <option value="y">Yes</option>
            <option value="n">No</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Breastfeeding within 1h</label>
          <select class="form-select autosave" data-field="bf_within_1h">
            <option value="">— choose —</option>
            <option value="yes">Y</option>
            <option value="no">N</option>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label">Congenital malformation(s)</label>
          <!-- <input class="form-control autosave" data-field="congenital_malformations" type="text"> -->
          <select class="form-select autosave" data-field="congenital_malformations">
            <option value="">— choose —</option>
            <option value="y">Y</option>
            <option value="n">N</option>
          </select>
        </div>

        <!-- DISCHARGE -->
        <div class="col-12 form-section-title">Discharge</div>
        <div class="col-md-3">
          <label class="form-label">Date</label>
          <input class="form-control autosave" data-field="discharge_date" type="date">
        </div>
        <div class="col-md-3">
          <label class="form-label">Time</label>
          <input class="form-control autosave" data-field="discharge_time" type="time">
        </div>
        <div class="col-md-6">
          <label class="form-label">Patient Name</label>
          <input class="form-control autosave" data-field="patient_name" type="text" placeholder="Used for list context">
        </div>

      </div>
    </div>
  </div>

  <!-- RECENT ENTRIES -->
  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <span>Recent Entries</span>
      <a class="btn btn-sm btn-outline-secondary" href="labour_summary.php">Refresh</a>
    </div>
    <div class="table-responsive">
      <table class="table table-sm table-striped table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>#</th>
            <th>Patient</th>
            <th>Blood loss (mL)</th>
            <th>Discharge</th>
            <th>Created</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$rows): ?>
            <tr><td colspan="5" class="text-center text-muted">No data.</td></tr>
          <?php else: foreach ($rows as $r): ?>
            <tr>
              <td><?=htmlspecialchars($r['id'])?></td>
              <td><?=htmlspecialchars($r['patient_id'])?></td> 
              <td><?=htmlspecialchars($r['patient_name'] ?: '-')?></td>
              <td><?=htmlspecialchars($r['blood_loss_ml'] ?: '-')?></td>
              <td><?=htmlspecialchars(($r['discharge_date'] ?: '-') . ' ' . ($r['discharge_time'] ?: ''))?></td>
              <td><span class="small text-muted"><?=htmlspecialchars($r['created_at'])?></span></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Toasts -->
<div class="toast-container" id="toastContainer"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function(){
  const entryIdEl = document.getElementById('entry_id');
  const saveBadge  = document.getElementById('saveBadge');
  const toastsEl   = document.getElementById('toastContainer');
  const pidInput   = document.querySelector('[data-field="patient_id"]'); // the Patient id input

  // Same-folder endpoint
  const ENDPOINT = new URL('lnr_save_field.php', window.location.href).toString();

  const LABELS = {
    patient_id:'patient_id',labour_date:'Labour date', labour_time:'Labour time', mode_childbirth:'Mode of childbirth',
    conducted_by:'Conducted by', uterotonics:'Uterotonics', dose:'Dose',
    placenta_time:'Placenta time', placenta_mode:'Placenta delivery', administration_time:'Admin time',
    placenta_complete:'Placenta completeness', fundus_contracted:'Fundus contracted',
    blood_loss_ml:'Blood loss (mL)', perineum:'Perineum', repaired_by:'Repaired by', complications:'Complications',
    pph_present:'PPH present', pph_management:'PPH management', pph_blood_loss_ml:'PPH blood loss (mL)',
    pph_date:'PPH date', pph_time:'PPH time',
    lmp_date:'LMP', ga_weeks:'GA (weeks)', newborn_outcome:'Newborn outcome',
    cord_cut_time:'Cord cut time', apgar_1min:'APGAR 1 min', apgar_5min:'APGAR 5 min',
    resuscitation:'Resuscitation', gender:'Gender', weight_kg:'Weight (kg)',
    skin_to_skin:'Skin-to-skin ≥1h', bf_within_1h:'Breastfeeding within 1h',
    congenital_malformations:'Congenital malformation(s)',
    discharge_date:'Discharge date', discharge_time:'Discharge time', patient_name:'Patient name'
  };

  function showToast(msg, variant='success'){
    const color = variant==='success' ? 'text-bg-success' : (variant==='warning' ? 'text-bg-warning' : 'text-bg-danger');
    const wrap = document.createElement('div');
    wrap.className = `toast ${color}`;
    wrap.innerHTML = `
      <div class="d-flex">
        <div class="toast-body">${msg}</div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
      </div>`;
    toastsEl.appendChild(wrap);
    const t = new bootstrap.Toast(wrap, { delay: 2200 });
    t.show();
    wrap.addEventListener('hidden.bs.toast', ()=> wrap.remove());
  }

  const showSavedBadge = () => {
    saveBadge.classList.add('show');
    setTimeout(()=> saveBadge.classList.remove('show'), 700);
  };

  function getPatientId(){
    return (pidInput?.value || '').trim();
  }
  function isValidPid(pid){
    return /^\d+$/.test(pid) && Number(pid) > 0;
  }

  async function saveField(field, value, prettyValue=null){
    const pid = getPatientId();

    // Block saving other fields until we have a valid patient_id
    if (field !== 'patient_id' && !isValidPid(pid)) {
      showToast('Please enter a valid Patient ID before saving other fields.', 'warning');
      return;
    }

    const form = new FormData();
    form.append('id', entryIdEl.value);         // harmless for backend, kept if you need it later
    form.append('patient_id', field === 'patient_id' ? value.trim() : pid); // REQUIRED by backend
    form.append('field', field);
    form.append('value', value);

    // If this save is specifically for patient_name, also include patient_name for the optional override logic
    if (field === 'patient_name') {
      form.append('patient_name', value);
    } else {
      // If you want to also send a filled patient_name on other saves so backend can fill it on first insert:
      const nameEl = document.querySelector('[data-field="patient_name"]');
      if (nameEl && nameEl.value.trim() !== '') {
        form.append('patient_name', nameEl.value.trim());
      }
    }

    let res, text, data;
    try {
      res = await fetch(ENDPOINT, { method: 'POST', body: form });
      if (!res.ok) {
        text = await res.text();
        showToast(`Save failed (${res.status}): ${text.slice(0,120)}…`, 'danger');
        return;
      }
      const ct = (res.headers.get('content-type') || '').toLowerCase();
      if (!ct.includes('application/json')) {
        text = await res.text();
        showToast(`Non-JSON response: ${text.slice(0,120)}…`, 'danger');
        return;
      }
      data = await res.json();
    } catch (err) {
      showToast(`Network/parse error: ${err.message}`, 'danger');
      return;
    }

    if (data && data.ok) {
      if (data.id && !entryIdEl.value) entryIdEl.value = data.id;
      const label  = LABELS[field] || field;
      const opText = data.op === 'insert' ? 'inserted' : 'updated';
      const vText  = (prettyValue ?? value);
      const suffix = (vText !== '' && vText != null) ? ` → <strong>${vText}</strong>` : '';
      showToast(`${label} ${opText} for record #${data.id}${suffix ? ' ' + suffix : ''}`, 'success');
      showSavedBadge();
    } else {
      showToast(`Save failed: ${data && data.error ? data.error : 'Unknown error'}`, 'danger');
    }
  }

  // text/date/number/time/select → blur/change
  document.querySelectorAll('.autosave').forEach(el => {
    const handler = e => {
      const field = e.target.dataset.field;
      if (!field) return;
      saveField(field, e.target.value);
    };
    el.addEventListener('blur', handler);
    el.tagName === 'SELECT' && el.addEventListener('change', handler);
  });

})();
</script>

</body>
</html>
