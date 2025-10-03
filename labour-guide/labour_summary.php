<?php
// index.php
// session_start();
error_reporting(1 | 0);
ini_set('display_errors', '1');
$patient_id = isset($_GET['client_id']) ? (int) $_GET['client_id'] : 3;

include __DIR__ . '/../link2.php'; // uses your Database class

$db = (new Database())->connect();
$rows = $db->query("SELECT * FROM labour_care_entries ORDER BY id DESC LIMIT 25")->fetchAll();

$entry = $db->prepare("SELECT * FROM labour_care_entries WHERE patient_id = :pid ORDER BY id DESC LIMIT 1");
$entry->execute([':pid' => $patient_id]);
$entry = $entry->fetch(PDO::FETCH_ASSOC);

?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <title>Labour & Newborn Record – Auto-save</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      font-size: 14px
    }

    .form-section-title {
      font-weight: 600;
      margin-top: 1rem;
      border-left: 4px solid #0d6efd;
      padding-left: .5rem
    }

    .save-badge {
      opacity: 0;
      transition: opacity .25s;
      font-size: .85rem
    }

    .save-badge.show {
      opacity: 1
    }

    .toast-container {
      position: fixed;
      top: 12px;
      right: 12px;
      z-index: 1080
    }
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
            <label class="form-label">Date</label>
            <input class="form-control autosave" data-field="labour_date" type="date" value="<?= htmlspecialchars($entry['labour_date'] ?? '') ?>">
						<input type="hidden" id="patient_id" value="<?= htmlspecialchars($patient_id) ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label">Time</label>
            <input class="form-control autosave" data-field="labour_time" type="time" value="<?= htmlspecialchars($entry['labour_time'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Mode of childbirth</label>
            <select class="form-select autosave" data-field="mode_childbirth">
              <option value="">— choose —</option>
              <option value="1">Spontaneous vaginal birth</option>
              <option value="2">Cesarean birth</option>
              <option value="3">Vacuum-assisted birth</option>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">Conducted by</label>
            <!-- <input class="form-control autosave" data-field="conducted_by" type="text" placeholder="Obstetrician / Midwife / Nurse / Other" value="<?= htmlspecialchars($entry['conducted_by'] ?? '') ?>"> -->
          <select class="form-select autosave" data-field="conducted_by">
              <option value="">— choose —</option>
              <option value="1">Obstetrician</option>
              <option value="2">Midwife</option>
              <option value="3">Nurse</option>
              <option value="4">Other</option>
            </select>
          </div>

          <div class="col-12">
            <label class="form-label">Uterotonics for AMTSL</label>
            <!-- <input class="form-control autosave" data-field="uterotonics" type="text" placeholder="oxytocin / misoprostol / carbetocin" value="<?= htmlspecialchars($entry['uterotonics'] ?? '') ?>"> -->
          <select class="form-select autosave" data-field="uterotonics">
              <option value="">— choose —</option>
              <option value="1">oxytocin</option>
              <option value="2">misoprostol</option>
              <option value="3">carbetocin</option>
            </select>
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
              <option value="1">Spontaneous</option>
              <option value="2">Manual removal</option>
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
              <option value="C">Complete</option>
              <option value="INC">Incomplete</option>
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
              <option value="In">Intact</option>
              <option value="1st">1st degree</option>
              <option value="2nd">2nd degree</option>
              <option value="3rd">3rd degree</option>
              <option value="4th">4th degree</option>
              <option value="Ep">Episiotomy</option>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">Repaired by</label>
            <input class="form-control autosave" data-field="repaired_by" type="text">
          </div>
          <div class="col-md-6">
            <label class="form-label">Complications</label>
            <!-- <input class="form-control autosave" data-field="complications" type="text" placeholder="Tight cord / Nuchal cord / Shoulder dystocia / Other"> -->
          <select class="form-select autosave" data-field="complications">
              <option value="">— choose —</option>
              <option value="1">Tight cord</option>
              <option value="2">Nuchal cord</option>
              <option value="3">Shoulder dystocia</option>
              <option value="4">Other</option>
            </select>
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
            <!-- <input class="form-control autosave" data-field="pph_blood_loss_ml" type="number" min="0"> -->
             <select class="form-select autosave" data-field="pph_blood_loss_ml">
              <option value="">— choose —</option>
              <option value="300">300 mL blood loss + warning signs</option>
              <option value="500">500 mL blood loss</option>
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
              <option value="1">Born alive</option>
              <option value="2">Stillbirth</option>
              <option value="3">Dead &lt;24h</option>
              <option value="4">Dead &gt;24h</option>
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
            <label class="form-label">Resuscitation</label>
            <select class="form-select autosave" data-field="resuscitation">
              <option value="">— choose —</option>
              <option value="none">None</option>
              <option value="stimulation">Stimulation</option>
              <option value="bag&mask">Bag &amp; mask</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Gender</label>
            <select class="form-select autosave" data-field="gender">
              <option value="">— choose —</option>
              <option  value="M">Male</option>
              <option  value="F">Female</option>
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
              <option  value="Y">Yes</option>
              <option  value="N">No</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Breastfeeding within 1h</label>
            <select class="form-select autosave" data-field="bf_within_1h">
              <option value="">— choose —</option>
              <option  value="Y">Yes</option>
              <option  value="N">No</option>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label">Congenital malformation(s)</label>
            <!-- <input class="form-control autosave" data-field="congenital_malformations" type="text"> -->
            <select class="form-select autosave" data-field="congenital_malformations">
              <option value="">— choose —</option>
              <option  value="Y">Yes</option>
              <option  value="N">No</option>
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
              <th>Active Labour Date</th>
              <th>Gravida</th>
              <th>Para</th>
              <th>FHR</th>
              <th>Contractions</th>
              <th>Created</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$rows): ?>
              <tr>
                <td colspan="8" class="text-center text-muted">No data.</td>
              </tr>
              <?php else:
              foreach ($rows as $r): ?>
                <tr>
                  <td><?= htmlspecialchars($r['id']) ?></td>
                  <td>
                    <div class="fw-semibold"><?= htmlspecialchars($r['patient_name']) ?></div>
                    <div class="small text-muted"><?= htmlspecialchars($r['patient_id'] ?: '-') ?></div>
                  </td>
                  <td><?= htmlspecialchars($r['active_labour_date'] ?: '-') ?></td>
                  <td><?= htmlspecialchars($r['gravida'] ?: '-') ?></td>
                  <td><?= htmlspecialchars($r['para'] ?: '-') ?></td>
                  <td><?= htmlspecialchars($r['baseline_fhr'] ?: '-') ?></td>
                  <td><?= htmlspecialchars($r['contractions_10min'] ?: '-') ?></td>
                  <td><span class="small text-muted"><?= htmlspecialchars($r['created_at']) ?></span></td>
                </tr>
            <?php endforeach;
            endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Toasts -->
  <div class="toast-container" id="toastContainer"></div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    (function() {
      const entryIdEl = document.getElementById('entry_id');
      const saveBadge = document.getElementById('saveBadge');
      const toastsEl = document.getElementById('toastContainer');

      // Same-folder endpoint
      const ENDPOINT = new URL('save_field.php', window.location.href).toString();

      const LABELS = {
        labour_date: 'Labour date',
        labour_time: 'Labour time',
        mode_childbirth: 'Mode of childbirth',
        conducted_by: 'Conducted by',
        uterotonics: 'Uterotonics',
        dose: 'Dose',
        placenta_time: 'Placenta time',
        placenta_mode: 'Placenta delivery',
        administration_time: 'Admin time',
        placenta_complete: 'Placenta completeness',
        fundus_contracted: 'Fundus contracted',
        blood_loss_ml: 'Blood loss (mL)',
        perineum: 'Perineum',
        repaired_by: 'Repaired by',
        complications: 'Complications',
        pph_present: 'PPH present',
        pph_management: 'PPH management',
        pph_blood_loss_ml: 'PPH blood loss (mL)',
        pph_date: 'PPH date',
        pph_time: 'PPH time',
        lmp_date: 'LMP',
        ga_weeks: 'GA (weeks)',
        newborn_outcome: 'Newborn outcome',
        cord_cut_time: 'Cord cut time',
        apgar_1min: 'APGAR 1 min',
        apgar_5min: 'APGAR 5 min',
        resuscitation: 'Resuscitation',
        gender: 'Gender',
        weight_kg: 'Weight (kg)',
        skin_to_skin: 'Skin-to-skin ≥1h',
        bf_within_1h: 'Breastfeeding within 1h',
        congenital_malformations: 'Congenital malformation(s)',
        discharge_date: 'Discharge date',
        discharge_time: 'Discharge time',
        patient_name: 'Patient name'
      };

      function showToast(msg, variant = 'success') {
        const color = variant === 'success' ? 'text-bg-success' : (variant === 'warning' ? 'text-bg-warning' : 'text-bg-danger');
        const wrap = document.createElement('div');
        wrap.className = `toast ${color}`;
        wrap.innerHTML = `
      <div class="d-flex">
        <div class="toast-body">${msg}</div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
      </div>`;
        toastsEl.appendChild(wrap);
        const t = new bootstrap.Toast(wrap, {
          delay: 2200
        });
        t.show();
        wrap.addEventListener('hidden.bs.toast', () => wrap.remove());
      }

      const showSavedBadge = () => {
        saveBadge.classList.add('show');
        setTimeout(() => saveBadge.classList.remove('show'), 700);
      };

      async function saveField(field, value, prettyValue = null) {
        const form = new FormData();
        form.append('id', entryIdEl.value);
        form.append('patient_id', document.getElementById('patient_id').value); // 🔑 add this
        form.append('field', field);
        form.append('value', value);


        let res, text, data;
        try {
          res = await fetch(ENDPOINT, {
            method: 'POST',
            body: form
          });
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
          const label = LABELS[field] || field;
          const opText = data.op === 'insert' ? 'inserted' : 'updated';
          const vText = (prettyValue ?? value);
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