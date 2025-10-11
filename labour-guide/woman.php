<?php

error_reporting(1 | 0);
ini_set('display_errors', '1');

$db = (new Database())->connect();
$rows = $db->query("SELECT * FROM labour_care_entries ORDER BY id DESC LIMIT 25")->fetchAll();

$entry = $db->prepare("SELECT * FROM labour_care_entries WHERE patient_id = :pid ORDER BY id DESC LIMIT 1");
$entry->execute([':pid' => $patient_id]);
$entry = $entry->fetch(PDO::FETCH_ASSOC);

// Assumes $entry is defined
$radio_groups = [
    'hiv_status_admission' => ['label' => 'HIV Status', 'options' => ['P' => 'Positive', 'N' => 'Negative']],
    'syphilis_status' => ['label' => 'Syphilis Status', 'options' => ['N' => 'Negative', 'P' => 'Positive']],
    'danger_signs' => ['label' => 'Presence of Danger Signs?', 'options' => ['Y' => 'Yes', 'N' => 'No']],
    'under_treatment' => ['label' => 'Under treatment for a complication?', 'options' => ['Y' => 'Yes', 'N' => 'No']],
    'condition_stabilized' => ['label' => 'Condition stabilized?', 'options' => ['Y' => 'Yes', 'N' => 'No']],
    'pallor' => ['label' => 'Conjunctival / palmar pallor', 'options' => ['Y' => 'Yes', 'N' => 'No']],
    'breasts' => ['label' => 'Breasts', 'options' => ['Y' => 'Yes', 'N' => 'No']],
    'uterine_tenderness' => ['label' => 'Uterine tenderness', 'options' => ['Y' => 'Yes', 'N' => 'No']],
    'voiding_difficulty' => ['label' => 'Voiding without difficulty?', 'options' => ['y' => 'Yes', 'n' => 'No']],
    'urinary_incontinence' => ['label' => 'Urinary incontinence?', 'options' => ['y' => 'Yes', 'n' => 'No']],
    'bowel_function' => ['label' => 'Bowel function normal?', 'options' => ['y' => 'Yes', 'n' => 'No']],
    'fecal_incontinence' => ['label' => 'Fecal incontinence?', 'options' => ['y' => 'Yes', 'n' => 'No']]
];
?>
<div class="col-12 form-section-title text-primary fw-bold"> Woman</div>

<div class="row m-3 p-3 border border-dark rounded shadow-sm">
    <input type="hidden" id="entry_id" value="">
    <input type="hidden" id="patient_id" value="<?= htmlspecialchars($patient_id ?? '') ?>">
    <!-- <input type="hidden" id="fosaid" value="<?= htmlspecialchars($fosaid ?? '') ?>"> -->
    <div id="saveBadge" class="position-fixed top-0 end-0 m-3 badge bg-success text-white" style="display:none;">Saved
    </div>
    <div id="toastContainer" class="toast-container position-fixed top-0 start-50 translate-middle-x mt-3 z-3"></div>

    <!-- Radio Groups -->
    <?php foreach ($radio_groups as $field => $group): ?>
        <div class="col-md-3">
            <label class="form-label"><?= $group['label'] ?></label>
            <div>
                <?php foreach ($group['options'] as $value => $label): ?>
                    <label class="<?= $value !== 'P' && $value !== 'Y' && $value !== 'y' ? 'ms-2' : '' ?>">
                        <input class="autosave" type="radio" name="<?= $field ?>" data-field="<?= $field ?>"
                            value="<?= $value ?>" <?= (isset($entry[$field]) && $entry[$field] === $value) ? 'checked' : '' ?>>
                        <?= $label ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <!-- Dates / Text Fields -->
    <div class="col-md-3">
        <label class="form-label">Date of HIV Test</label>
        <input class="form-control autosave" data-field="hiv_status_date" type="date"
            value="<?= htmlspecialchars($entry['hiv_status_date'] ?? '') ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label">Date of Syphilis Test</label>
        <input class="form-control autosave" data-field="syphilis_status_date" type="date"
            value="<?= htmlspecialchars($entry['syphilis_status_date'] ?? '') ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label">Haemoglobin (g/dL)</label>
        <input class="form-control autosave" data-field="haemoglobin" type="text" placeholder="e.g., 11.5"
            value="<?= htmlspecialchars($entry['haemoglobin'] ?? '') ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label">Date of Haemoglobin Test</label>
        <input class="form-control autosave" data-field="haemoglobin_date" type="date"
            value="<?= htmlspecialchars($entry['haemoglobin_date'] ?? '') ?>">
    </div>

    <!-- Danger Signs List -->
    <div class="col-md-9">
        <label class="form-label">If yes, list:</label>
        <input class="form-control autosave" data-field="danger_signs_list" type="text"
            value="<?= htmlspecialchars($entry['danger_signs_list'] ?? '') ?>">
    </div>

    <!-- Other Physical Exam / Vitals -->
    <div class="col-md-3">
        <label class="form-label">Temperature (°C)</label>
        <input class="form-control autosave" data-field="temperature" type="text" placeholder="e.g., 37.5"
            value="<?= htmlspecialchars($entry['temperature'] ?? '') ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label">Pulse (bpm)</label>
        <input class="form-control autosave" data-field="pulse" type="text" placeholder="e.g., 80"
            value="<?= htmlspecialchars($entry['pulse'] ?? '') ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label">Uterine height</label>
        <input class="form-control autosave" data-field="uterine_height" type="text" placeholder="e.g., 20 cm"
            value="<?= htmlspecialchars($entry['uterine_height'] ?? '') ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label">Uterine tone</label>
        <input class="form-control autosave" data-field="uterine_tone" type="text" placeholder="e.g., Firm"
            value="<?= htmlspecialchars($entry['uterine_tone'] ?? '') ?>">
    </div>
    <br>
    <!-- Incisions / Tears / Lochia -->
    <div class="col-md-3">
        <div class="form-text">Caesarean incision / genital tears</div>
        <input class="form-control autosave" data-field="caesarean_incision" type="text"
            placeholder="Caesarean incision" value="<?= htmlspecialchars($entry['caesarean_incision'] ?? '') ?>">

    </div>
    <div class="col-md-3">
        <label class="form-label">Lochia</label>
        <input class="form-control autosave mt-1" data-field="lochia_colour" type="text" placeholder="Colour"
            value="<?= htmlspecialchars($entry['lochia_colour'] ?? '') ?>">
        <input class="form-control autosave mt-1" data-field="lochia_odour" type="text" placeholder="Odour"
            value="<?= htmlspecialchars($entry['lochia_odour'] ?? '') ?>">
        <input class="form-control autosave mt-1" data-field="lochia_amount" type="text" placeholder="Amount"
            value="<?= htmlspecialchars($entry['lochia_amount'] ?? '') ?>">
    </div><br>
    <br>
    <div class="col-md-6">
        <div class="form-text">Condition of the perineum</div>
        <input class="form-control autosave" data-field="perineum_condition" type="text"
            placeholder="Perineum condition" value="<?= htmlspecialchars($entry['perineum_condition'] ?? '') ?>">
        <br>
        <div class="form-text">Any genital tears</div>
        <input class="form-control autosave mt-1" data-field="genital_tears" type="text" placeholder="Genital tears"
            value="<?= htmlspecialchars($entry['genital_tears'] ?? '') ?>">

    </div>

</div>
<script>
    (function () {
        const entryIdEl = document.getElementById('entry_id');
        const patientIdEl = document.getElementById('patient_id');
        const fosaidEl = document.getElementById('fosaid');
        const saveBadge = document.getElementById('saveBadge');
        const toastsEl = document.getElementById('toastContainer');

        const ENDPOINT = new URL('../labour-guide/save_field.php', window.location.href).toString();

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
            const t = new bootstrap.Toast(wrap, { delay: 2000 });
            t.show();
            wrap.addEventListener('hidden.bs.toast', () => wrap.remove());
        }

        function showSavedBadge() {
            saveBadge?.classList.add('show');
            setTimeout(() => saveBadge?.classList.remove('show'), 800);
        }

        async function saveField(field, value, prettyValue = null) {
            const form = new FormData();
            form.append('id', entryIdEl?.value || '');
            form.append('patient_id', patientIdEl?.value || '');
            form.append('fosaid', fosaidEl?.value || '');
            form.append('field', field);
            form.append('value', value);

            try {
                const res = await fetch(ENDPOINT, {
                    method: 'POST',
                    body: form
                });

                if (!res.ok) {
                    const txt = await res.text();
                    showToast(`Save failed (${res.status}): ${txt.slice(0, 120)}…`, 'danger');
                    return;
                }

                const contentType = res.headers.get('content-type')?.toLowerCase() || '';
                if (!contentType.includes('application/json')) {
                    const txt = await res.text();
                    showToast(`Non-JSON response: ${txt.slice(0, 120)}…`, 'danger');
                    return;
                }

                const data = await res.json();
                if (data.ok) {
                    if (data.id && !entryIdEl.value) entryIdEl.value = data.id;
                    const opText = data.op === 'insert' ? 'inserted' : 'updated';
                    const suffix = (prettyValue ?? value) ? ` → <strong>${prettyValue ?? value}</strong>` : '';
                    showToast(`${field} ${opText}${suffix ? ' ' + suffix : ''}`, 'success');
                    showSavedBadge();
                } else {
                    showToast(`Save failed: ${data.error || 'Unknown error'}`, 'danger');
                }
            } catch (err) {
                showToast(`Network/parse error: ${err.message}`, 'danger');
            }
        }

        // For text, date, number inputs
        document.querySelectorAll('.autosave:not([type=radio])').forEach(el => {
            el.addEventListener('blur', e => {
                const field = el.dataset.field;
                if (!field) return;
                saveField(field, el.value);
            });
        });

        // For radio buttons
        document.querySelectorAll('.autosave[type=radio]').forEach(el => {
            el.addEventListener('change', e => {
                const field = el.dataset.field;
                if (!field) return;

                // Get selected value of this group
                const checked = document.querySelector(`input[name="${el.name}"]:checked`);
                if (!checked) return;

                saveField(field, checked.value);
            });
        });
    })();
</script>