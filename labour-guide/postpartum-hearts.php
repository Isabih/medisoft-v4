<?php
// postpartum-hearts.php — "After birth" sub-tab of the Maternity record (6 Oct 2026).
// Split out of newborn-hearts.php so the nurse finds what happens after the delivery in
// one place: the mother's postpartum checks (Table3 -> app/api/maternity/postpartum.php),
// the newborn's postnatal checks (Table4 -> app/api/maternity/postnatal.php) and the
// going-home questions (page autosave -> maternity row). Same data-field names, endpoints
// and behaviours as before; only the page they sit on changed.
error_reporting(1 | 0);
ini_set('display_errors', '1');
$db = (new Database())->connect();

$labor = $db->prepare("SELECT * FROM maternity WHERE patient_id = :pid ORDER BY id DESC LIMIT 1");
$labor->execute([':pid' => $patient_id]);
$labor = $labor->fetch(PDO::FETCH_ASSOC) ?: [];

$nsel = function ($field, $val) use ($labor) {
    return (isset($labor[$field]) && (string) $labor[$field] === (string) $val) ? 'selected' : '';
};
$yn = function ($id, $field, $label) use ($nsel) {
    return '<div class="anc-f"><label class="form-label" for="' . $id . '">' . $label . '</label>'
        . '<select id="' . $id . '" name="' . $field . '" class="form-control autosave" data-field="' . $field . '">'
        . '<option value="">-- Select --</option>'
        . '<option value="1" ' . $nsel($field, '1') . '>Yes</option>'
        . '<option value="2" ' . $nsel($field, '2') . '>No</option></select></div>';
};
$nb_insurance = $data['insurance'] ?? '';
?>
<div class="mat-form" id="postpartumTab">
    <input type="hidden" id="pp_patient_id" value="<?= htmlspecialchars($patient_id ?? '') ?>">

    <div class="card mb-3">
        <div class="card-header d-flex align-items-center justify-content-between">
            <span>After birth</span>
            <span class="mat-save-state"><small>checks save per row · questions save automatically</small></span>
        </div>
        <div class="card-body">

            <!-- 1. mother postpartum care -->
            <style>
                /* Phase 4 counselling chips: one tap = counselled (stored 1), tap again = clear */
                .mat-chips { display: flex; flex-wrap: wrap; gap: 4px; min-width: 300px; }
                .mat-chip { border: 1px solid #CBD5E1; background: #fff; color: #475569; border-radius: 999px; font-size: 11.5px; line-height: 1; padding: 6px 9px; cursor: pointer; white-space: nowrap; }
                .mat-chip.is-on { background: var(--anc-primary, #1D6FB8); border-color: var(--anc-primary, #1D6FB8); color: #fff; }
                .mat-chip:disabled { opacity: .6; cursor: default; }
                .anc-card table.mat-inline tr.mat-chips-row td { border-top: 0; padding-top: 0; padding-bottom: 8px; }
                .anc-card table.mat-inline tr.mat-chips-row + tr td { border-top: 1px solid #E5E7EB; }
                /* the mother's table has 11 columns: tighter inputs so Actions stays in view at 1366 px */
                .anc-card #Table3.mat-inline th { white-space: normal; line-height: 1.15; }
                .anc-card #Table3.mat-inline .form-control { min-width: 56px; }
                .anc-card #Table3.mat-inline input[type="date"].form-control { min-width: 128px; width: 128px; }
                .anc-card #Table3.mat-inline select.form-control { min-width: 92px; }
                .anc-card #Table3.mat-inline [data-field="uterine_height_tone"],
                .anc-card #Table3.mat-inline [data-field="obervation"] { min-width: 120px; }
                .mat-chips-l { font-size: 10.5px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #6B7280; margin-right: 4px; align-self: center; }
            </style>
            <div class="anc-grp">
                <div class="anc-grp-h">Mother — postpartum checks
                    <button type="button" id="addPostpartumBtn" class="btn btn-sm btn-primary mat-add add-row-btn"><i class="fas fa-plus"></i> Add check</button>
                </div>
                <div id="message-box"></div>
                <div class="mat-scroll">
                <table id="Table3" class="table table-sm mat-table mat-inline">
                    <thead>
                        <tr>
                            <th style="width:48px;">No.</th>
                            <th>Done on</th>
                            <th>Pulse</th>
                            <th>Temp (°C)</th>
                            <th>Breast</th>
                            <th>Resp. rate</th>
                            <th>Pale conjunctiva</th>
                            <th>Lochia</th>
                            <th>Bleeding</th>
                            <th>Uterus (height · tone)</th>
                            <th>Observation</th>
                            <th style="width:110px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
                </div>
            </div>

            <!-- 2. newborn postnatal care -->
            <div class="anc-grp">
                <div class="anc-grp-h">Newborn — postnatal checks
                    <button type="button" id="addPostnatalBtn" class="btn btn-sm btn-primary mat-add add-row-btn"><i class="fas fa-plus"></i> Add check</button>
                </div>
                <div id="alertBox"></div>
                <div class="mat-scroll">
                <table id="Table4" class="table table-sm mat-table mat-inline">
                    <thead>
                        <tr>
                            <th style="width:48px;">No.</th>
                            <th>Done on</th>
                            <th>HR (FC)</th>
                            <th>Temp (°C)</th>
                            <th>Resp. rate</th>
                            <th>Conjunctiva / mucosa</th>
                            <th>Umbilicus</th>
                            <th>Breastfeeding</th>
                            <th>Observation</th>
                            <th style="width:120px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
                </div>
            </div>
            <!-- 3. going home -->
            <div class="anc-grp">
                <div class="anc-grp-h">Previous pregnancy &amp; going home <span class="anc-grp-hint">one click each</span></div>
                <div class="anc-grid anc-grid--q">
                    <?= $yn('previous_pregnancy_pathologies', 'previous_pregnancy_pathologies', 'Pathologies in a previous pregnancy?') ?>
                    <?= $yn('history_newborn_death', 'history_newborn_death', 'History of newborn death?') ?>
                    <?= $yn('vih_syphilis_tests', 'vih_syphilis_tests', 'HIV &amp; syphilis tested during pregnancy?') ?>
                    <?= $yn('antenatal_consultations', 'antenatal_consultations', '4 ANC visits (last pregnancy)?') ?>
                    <?= $yn('tetanus_vaccination', 'tetanus_vaccination', 'Tetanus vaccination up to date?') ?>
                    <!-- Phase 2: 'late postpartum complications — mother' moved to the Delivery tab (same column `late_postpartum_mother`, there as the complication list) -->
                    <?= $yn('late_postpartum_newborn', 'late_postpartum_newborn', 'Late postpartum complications — newborn?') ?>
                    <div class="anc-f">
                        <label class="form-label" for="infant_feeding_choice">Infant feeding choice</label>
                        <select id="infant_feeding_choice" class="form-control autosave" data-field="infant_feeding_choice" name="infant_feeding_choice">
                            <option value="">-- Select --</option>
                            <option value="breastfeeding" <?= $nsel('infant_feeding_choice', 'breastfeeding') ?>>Breastfeeding</option>
                            <option value="formula" <?= $nsel('infant_feeding_choice', 'formula') ?>>Formula</option>
                            <option value="no" <?= $nsel('infant_feeding_choice', 'no') ?>>Not breastfed</option>
                        </select>
                    </div>
                    <?= $yn('family_planning_method', 'family_planning_method', 'Family planning method received?') ?>
                    <div class="anc-f anc-branch anc-span-all" id="insurance_specify_container" style="display:<?= ($labor['family_planning_method'] ?? '') == '1' ? '' : 'none' ?>;">
                        <label class="form-label" for="fp_method_received">Which method?</label>
                        <select id="fp_method_received" class="form-control autosave" data-field="fp_method_received" data-anc-force="1">
                            <option value="">-- Select --</option>
                            <option value="10" <?= $nsel('fp_method_received', '10') ?>>Pills</option>
                            <option value="1" <?= $nsel('fp_method_received', '1') ?>>Implants</option>
                            <option value="2" <?= $nsel('fp_method_received', '2') ?>>Cycle beads</option>
                            <option value="3" <?= $nsel('fp_method_received', '3') ?>>Injectables</option>
                            <option value="4" <?= $nsel('fp_method_received', '4') ?>>IUD</option>
                            <option value="5" <?= $nsel('fp_method_received', '5') ?>>Natural method</option>
                            <option value="6" <?= $nsel('fp_method_received', '6') ?>>Condom</option>
                            <option value="7" <?= $nsel('fp_method_received', '7') ?>>CCV</option>
                            <option value="8" <?= $nsel('fp_method_received', '8') ?>>LAM</option>
                            <option value="9" <?= $nsel('fp_method_received', '9') ?>>Others</option>
                        </select>
                    </div>
                </div>
                <div class="mat-kv-strip" style="margin-top:8px;">
                    <div class="mat-kv"><div class="mat-k">Health insurance</div><div class="mat-v<?= $nb_insurance === '' ? ' is-empty' : '' ?>"><?= $nb_insurance === '' ? '—' : htmlspecialchars($nb_insurance) ?></div></div>
                    <input type="hidden" class="autosave" data-field="health_insurance_type" name="health_insurance_type" value="<?= htmlspecialchars($nb_insurance) ?>">
                </div>
            </div>

        </div>
    </div>

    <!-- family planning branch -->
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const fp = document.getElementById('family_planning_method');
        const box = document.getElementById('insurance_specify_container');
        if (!fp || !box) return;
        const t = () => { box.style.display = fp.value === '1' ? '' : 'none'; };
        fp.addEventListener('change', t); t();
    });
    </script>

    <!-- ================= JS: mother postpartum checks (logic kept) ================= -->
    <script>
    function showMessage(msg, type = 'info', duration = 5000) {
        const box = document.getElementById('message-box'); if (!box) return;
        const alertDiv = document.createElement('div'); alertDiv.textContent = msg; alertDiv.className = `alert alert-${type}`;
        box.appendChild(alertDiv); setTimeout(() => alertDiv.remove(), duration);
    }
    document.addEventListener('DOMContentLoaded', () => {
        const patientId = document.getElementById('pp_patient_id').value;
        const table = document.getElementById('Table3');
        const tableBody = table.querySelector('tbody');
        const addRowBtn = document.getElementById('addPostpartumBtn');
        if (!patientId || !tableBody || !addRowBtn) return;
        const today = () => new Date().toISOString().slice(0, 10);
        const API = '../app/api/maternity/postpartum.php';
        const esc = v => String(v ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
        // the seven topics eBuzima counsels on after birth; stored 1 = counselled
        const TOPICS = [['care_hygiene', 'Care & hygiene'], ['nutrition', 'Nutrition'], ['rest_help', 'Rest & help at home'], ['ppfp', 'Postpartum FP'], ['safer_sex', 'Safer sex'], ['lochia_involution', 'Lochia & involution'], ['danger_signs', 'Danger signs']];
        const chips = r => TOPICS.map(([f, l]) => `<button type="button" class="mat-chip${String(r?.[f]) === '1' ? ' is-on' : ''}" data-field="${f}" value="${String(r?.[f]) === '1' ? '1' : ''}">${l}</button>`).join('');
        // the chips sit on a thin second row under the check, so the vitals row stays readable
        const chipsRow = r => { const tr = document.createElement('tr'); tr.className = 'mat-chips-row'; tr.innerHTML = `<td></td><td colspan="11"><div class="mat-chips"><span class="mat-chips-l">Counselled on</span>${chips(r)}</div></td>`; return tr; };
        const mainRows = () => [...tableBody.querySelectorAll('tr:not(.mat-chips-row)')];

        async function loadPostpartum() {
            tableBody.innerHTML = '';
            try {
                const r = await (await fetch(`${API}?patient_id=${patientId}`)).json();
                if (r.ok) r.data.forEach(record => addRow(record)); else showMessage(r.error || 'Could not load the checks.', 'danger');
            } catch (err) { console.error('Failed to load postpartum records:', err); }
        }
        function addRow(record = null) {
            const newRow = document.createElement('tr');
            newRow.dataset.id = record?.id || '';
            const nextNo = mainRows().length + 1;
            let doneOn = record?.done_on || (record ? '' : today());
            if (doneOn && doneOn.includes(' ')) doneOn = doneOn.split(' ')[0];   // API returns a datetime
            newRow.innerHTML = `
                <td class="row-number">${nextNo}</td>
                <td><input type="date" class="form-control" data-field="done_on" value="${doneOn}"></td>
                <td><input type="text" inputmode="numeric" class="form-control" data-field="heart_rate" value="${record?.heart_rate || ''}" placeholder="bpm"></td>
                <td><input type="number" class="form-control" data-field="temperature" value="${record?.temperature || ''}" step="any" placeholder="°C"></td>
                <td>
                    <select class="form-control" data-field="breast" data-anc-yn="skip">
                        <option value="">Select</option>
                        <option value="1" ${record?.breast == 1 ? 'selected' : ''}>Colostrum</option>
                        <option value="2" ${record?.breast == 2 ? 'selected' : ''}>No colostrum</option>
                    </select>
                </td>
                <td><input type="text" inputmode="numeric" class="form-control" data-field="respiratory_rate" value="${record?.respiratory_rate || ''}" placeholder="/min"></td>
                <td>
                    <select class="form-control" data-field="paleur_conjoctive" data-anc-yn="skip">
                        <option value="">Select</option>
                        <option value="1" ${record?.paleur_conjoctive == 1 ? 'selected' : ''}>Yes</option>
                        <option value="2" ${record?.paleur_conjoctive == 2 || record?.paleur_conjoctive == 0 ? 'selected' : ''}>No</option>
                    </select>
                </td>
                <td><input type="text" class="form-control" data-field="pertes" value="${esc(record?.pertes)}" placeholder="colour / smell"></td>
                <td><input type="text" class="form-control" data-field="vaginal_bleeding" value="${esc(record?.vaginal_bleeding)}" placeholder="normal / heavy"></td>
                <td><input type="text" class="form-control" data-field="uterine_height_tone" value="${esc(record?.uterine_height_tone)}" placeholder="height · tone"></td>
                <td><input type="text" class="form-control" data-field="obervation" value="${esc(record?.obervation)}"></td>
                <td class="mat-row-actions">
                    <button type="button" class="btn btn-sm btn-primary save-row"><i class="fas fa-check"></i> Save</button>
                    <button type="button" class="btn btn-sm btn-light delete-row text-danger" title="Delete"><i class="fas fa-trash"></i></button>
                </td>`;
            tableBody.appendChild(newRow);
            tableBody.appendChild(chipsRow(record));
        }
        async function saveRow(row) {
            const saveBtn = row.querySelector('.save-row'); saveBtn.disabled = true;
            const id = row.dataset.id; const data = {};
            const cr = row.nextElementSibling?.classList.contains('mat-chips-row') ? row.nextElementSibling : null;
            [row, cr].forEach(r => r && r.querySelectorAll('[data-field]').forEach(input => { data[input.dataset.field] = input.value.trim(); }));
            const payload = { patient_id: patientId, data }; if (id) payload.id = id;
            try {
                const result = await (await fetch(API, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) })).json();
                if (result.ok) { if (result.id) row.dataset.id = result.id; [row, cr].forEach(r => r && r.classList.add('is-saved')); setTimeout(() => [row, cr].forEach(r => r && r.classList.remove('is-saved')), 1500); }
                else { console.error('Save failed:', result); showMessage(result.error || 'Failed to save the record. Please try again.', 'danger'); }
            } catch (err) { console.error('Save error:', err); showMessage('There was a problem saving the record. Please try again.', 'danger'); }
            finally { saveBtn.disabled = false; }
        }
        async function deleteRow(row) {
            const id = row.dataset.id;
            const cr = row.nextElementSibling?.classList.contains('mat-chips-row') ? row.nextElementSibling : null;
            if (!id) { cr?.remove(); row.remove(); return; }
            if (!confirm('Delete this check?')) return;
            const deleteBtn = row.querySelector('.delete-row'); deleteBtn.disabled = true;
            try {
                const result = await (await fetch(`${API}?action=delete`, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ patient_id: patientId, id }) })).json();
                if (result.ok) { cr?.remove(); row.remove(); } else { alert('Failed to delete: ' + (result.error || '')); console.error(result); }
            } catch (err) { console.error('Delete error:', err); alert('Delete failed. Check console.'); }
            finally { deleteBtn.disabled = false; }
        }
        tableBody.addEventListener('click', e => {
            const chip = e.target.closest('.mat-chip');
            if (chip) { chip.classList.toggle('is-on'); chip.value = chip.classList.contains('is-on') ? '1' : ''; return; }
            const row = e.target.closest('tr'); if (!row || row.classList.contains('mat-chips-row')) return;
            if (e.target.closest('.save-row')) saveRow(row);
            if (e.target.closest('.delete-row')) deleteRow(row);
        });
        addRowBtn.addEventListener('click', () => addRow());
        loadPostpartum();
    });
    </script>

    <!-- ================= JS: newborn postnatal checks (logic kept) ================= -->
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const patientId = document.getElementById('pp_patient_id').value;
        const table = document.getElementById('Table4');
        const tableBody = table?.querySelector('tbody');
        const addRowBtn = document.getElementById('addPostnatalBtn');
        const alertBox = document.getElementById('alertBox');
        if (!patientId || !table || !tableBody || !addRowBtn) return;
        const today = () => new Date().toISOString().slice(0, 10);
        const API = '../app/api/maternity/postnatal.php';
        const esc = v => String(v ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
        const TOPICS = [['exclusive_breastfeeding', 'Exclusive breastfeeding'], ['hand_washing', 'Hand washing'], ['cord_care', 'Cord care'], ['thermal_care', 'Keeping warm'], ['supine_sleeping', 'Sleeping on the back'], ['body_massage', 'Body massage'], ['danger_signs', 'Danger signs']];
        const chips = r => TOPICS.map(([f, l]) => `<button type="button" class="mat-chip${String(r?.[f]) === '1' ? ' is-on' : ''}" data-field="${f}" value="${String(r?.[f]) === '1' ? '1' : ''}">${l}</button>`).join('');
        // the chips sit on a thin second row under the check, so the vitals row stays readable
        const chipsRow = r => { const tr = document.createElement('tr'); tr.className = 'mat-chips-row'; tr.innerHTML = `<td></td><td colspan="9"><div class="mat-chips"><span class="mat-chips-l">Counselled on</span>${chips(r)}</div></td>`; return tr; };
        const mainRows = () => [...tableBody.querySelectorAll('tr:not(.mat-chips-row)')];

        function showAlert(message, type = 'info') {
            alertBox.innerHTML = `<div class="alert alert-${type} alert-dismissible fade show" role="alert">${message}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>`;
            setTimeout(() => { alertBox.innerHTML = ''; }, 4000);
        }
        async function loadPostnatal() {
            tableBody.innerHTML = '';
            try {
                const r = await (await fetch(`${API}?patient_id=${patientId}`)).json();
                if (!r.ok || !Array.isArray(r.data)) { showAlert(r.error || 'Could not load the checks.', 'danger'); console.error(r); return; }
                r.data.forEach((record, index) => addRow(record, index + 1));
                renumberRows();
            } catch (err) { console.error('Failed to load postnatal records:', err); }
        }
        function addRow(record = null, number = null) {
            const newRow = document.createElement('tr');
            newRow.dataset.id = record?.id || '';
            const rowNumber = number || mainRows().length + 1;
            let doneOn = record?.done_on || (record ? '' : today());
            if (doneOn && doneOn.includes(' ')) doneOn = doneOn.split(' ')[0];
            newRow.innerHTML = `
                <td class="row-number">${rowNumber}</td>
                <td><input type="date" class="form-control" data-field="done_on" value="${doneOn}"></td>
                <td><input type="number" class="form-control" data-field="fc" value="${record?.fc || ''}" placeholder="bpm"></td>
                <td><input type="number" class="form-control" data-field="temperature" value="${record?.temperature || ''}" step="any" placeholder="°C"></td>
                <td><input type="number" class="form-control" data-field="respiration_rate" value="${record?.respiration_rate || ''}" placeholder="/min"></td>
                <td><input type="text" class="form-control" data-field="conjuctive_muqueuse" value="${record?.conjuctive_muqueuse || ''}" placeholder="pink / pale / yellow"></td>
                <td><input type="text" class="form-control" data-field="ombilic" value="${esc(record?.ombilic)}" placeholder="clean / dry / red"></td>
                <td><input type="text" class="form-control" data-field="breastfeeding" value="${esc(record?.breastfeeding)}" placeholder="attaching well / difficulty…"></td>
                <td><input type="text" class="form-control" data-field="obserrvation" value="${esc(record?.obserrvation)}"></td>
                <td class="mat-row-actions">
                    <button type="button" class="btn btn-sm btn-primary save-row"><i class="fas fa-check"></i> Save</button>
                    <button type="button" class="btn btn-sm btn-light delete-row text-danger" title="Delete"><i class="fas fa-trash"></i></button>
                </td>`;
            tableBody.appendChild(newRow);
            tableBody.appendChild(chipsRow(record));
        }
        function renumberRows() { mainRows().forEach((row, i) => { row.querySelector('.row-number').textContent = i + 1; }); }
        async function saveRow(row) {
            const saveBtn = row.querySelector('.save-row'); saveBtn.disabled = true;
            const id = row.dataset.id; const data = {};
            const cr = row.nextElementSibling?.classList.contains('mat-chips-row') ? row.nextElementSibling : null;
            [row, cr].forEach(r => r && r.querySelectorAll('[data-field]').forEach(input => { data[input.dataset.field] = input.value.trim(); }));
            const payload = { patient_id: patientId, data }; if (id) payload.id = id;
            try {
                const result = await (await fetch(API, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) })).json();
                if (result.ok) { if (result.id) row.dataset.id = result.id; [row, cr].forEach(r => r && r.classList.add('is-saved')); setTimeout(() => [row, cr].forEach(r => r && r.classList.remove('is-saved')), 1500); }
                else { showAlert(result.error || 'Failed to save.', 'danger'); console.error('Server Error:', result); }
            } catch (err) { console.error('Save error:', err); showAlert('Save failed. Check console.', 'danger'); }
            finally { saveBtn.disabled = false; }
        }
        async function deleteRow(row) {
            const id = row.dataset.id;
            const cr = row.nextElementSibling?.classList.contains('mat-chips-row') ? row.nextElementSibling : null;
            if (!id) { cr?.remove(); row.remove(); renumberRows(); return; }
            if (!confirm('Delete this check?')) return;
            const deleteBtn = row.querySelector('.delete-row'); deleteBtn.disabled = true;
            try {
                const result = await (await fetch(`${API}?action=delete`, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ patient_id: patientId, id }) })).json();
                if (result.ok) { cr?.remove(); row.remove(); renumberRows(); }
                else { showAlert(result.error || 'Failed to delete.', 'danger'); console.error(result); }
            } catch (err) { console.error('Delete error:', err); showAlert('Delete failed. Check console.', 'danger'); }
            finally { deleteBtn.disabled = false; }
        }
        tableBody.addEventListener('click', e => {
            const chip = e.target.closest('.mat-chip');
            if (chip) { chip.classList.toggle('is-on'); chip.value = chip.classList.contains('is-on') ? '1' : ''; return; }
            const row = e.target.closest('tr'); if (!row || row.classList.contains('mat-chips-row')) return;
            if (e.target.closest('.save-row')) saveRow(row);
            if (e.target.closest('.delete-row')) deleteRow(row);
        });
        addRowBtn.addEventListener('click', () => { addRow(); renumberRows(); });
        loadPostnatal();
    });
    </script>
</div>
