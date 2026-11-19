<?php
// postnatals-hearts.php — STAGING copy of postnatals.php (Postnatal sub-tab of the
// Maternity record). On promotion this replaces labour-guide/postnatals.php.
// Restyled 25 Sep 2026 (UI only). Same storage and endpoint: every cell is still
// (patient, section, complaint, row_index, cponN) in `maternity_cpon` via save-cpon.php,
// with the same section titles, complaint names and row indexes as the old 9 tables,
// so nothing already saved is lost or moved.
// What changed for the nurse: instead of nine 4-column grids (one column per visit,
// scrolling sideways), she picks the VISIT (CPoN 1-4) once at the top and gets ONE
// checklist for that visit: the items grouped by section, each item one line.
// Numbers get their unit, Yes/No and fixed-answer items are one-click, everything else
// stays free text. Each visit chip shows its date and how many items are filled.
// Values are stored as text exactly as before ("Yes"/"No"/"Pink" ... are the texts).
error_reporting(1 | 0);
ini_set('display_errors', '1');

// section title (exact DB key) => [display label, has comments, items]
// item: [complaint (exact DB key), display label, type, extra]  type: date|num|text|yn|choice
$pn_sections = [
    ["Mother's Exam", 'This visit', false, [
        ['Consultation Date', 'Date of this visit', 'date', ''],
    ]],
    ['Vital Signs', 'Mother — vital signs', true, [
        ['Weight', 'Weight', 'num', 'kg'],
        ['Pulse', 'Pulse', 'num', 'bpm'],
        ['Blood Pressure', 'Blood pressure', 'text', 'e.g. 120/80'],
        ['Temperature', 'Temperature', 'num', '°C'],
    ]],
    ['General State', 'Mother — general state', true, [
        ['Psychological state', 'Psychological state', 'choice', ['Good', 'Anxious', 'Depressed', 'Other']],
        ['The breasts/lactation', 'Breasts / lactation', 'choice', ['Normal', 'Engorged', 'Cracked nipples', 'Mastitis', 'Other']],
        ['Condition of the lower limbs', 'Lower limbs', 'choice', ['Normal', 'Oedema', 'Pain / swelling', 'Other']],
        ['Position at the breast', 'Position at the breast', 'choice', ['Good', 'Needs help']],
        ['Coloration of the conjunctiva', 'Conjunctiva', 'choice', ['Pink', 'Pale']],
    ]],
    ['Abdominal Exam', 'Mother — abdomen', true, [
        ['Uterus', 'Uterus', 'choice', ['Well contracted', 'Soft', 'Tender', 'Other']],
        ['Abdominal Wall', 'Abdominal wall', 'choice', ['Normal', 'C-section scar OK', 'Scar infected', 'Other']],
        ['Organomegaly', 'Organomegaly', 'choice', ['None', 'Present']],
    ]],
    ['Genital Exam and Danger Signs', 'Mother — genital exam & danger signs', true, [
        ['Lochia', 'Lochia', 'choice', ['Normal', 'Heavy', 'Foul smelling', 'Other']],
        ['Search for genital prolapse', 'Genital prolapse', 'choice', ['None', 'Present']],
        ['Presence of danger signs', 'Danger signs present?', 'yn', ''],
        ['Urinary incontinence', 'Urinary incontinence?', 'yn', ''],
        ['Perineal scar', 'Perineal scar', 'choice', ['None', 'Healing well', 'Infected', 'Other']],
    ]],
    ['Screening', 'Mother — screening', true, [
        ['Anemia (Hb value)', 'Haemoglobin (Hb)', 'num', 'g/dL'],
        ['MUAC', 'MUAC', 'num', 'cm'],
        ['Iron / folic acid supplementation', 'Iron / folic acid given?', 'yn', ''],
    ]],
    ['Counselling', 'Counselling done', true, [
        ['Respected exclusive breastfeeding', 'Exclusive breastfeeding respected?', 'yn', ''],
        ['The mother received one of the methods of PFPP**', 'Received a PPFP method?', 'yn', ''],
        ['Danger signs (Mother and newborn)', 'Danger signs (mother & newborn) explained?', 'yn', ''],
        ['Hygiene and care of the newborn', 'Hygiene & newborn care explained?', 'yn', ''],
        ['Nutrition and breastfeeding evaluation', 'Nutrition & breastfeeding evaluated?', 'yn', ''],
        ['Sexuality and family planning', 'Sexuality & family planning discussed?', 'yn', ''],
    ]],
    ['Newborn Exams', 'Newborn — measurements', true, [
        ['Weight', 'Weight', 'num', 'g'],
        ['Temperature', 'Temperature', 'num', '°C'],
        ['Head Circumference', 'Head circumference', 'num', 'cm'],
        ['Height', 'Length', 'num', 'cm'],
    ]],
    ['General Examination to Look for Signs of Danger', 'Newborn — danger signs', true, [
        ['Umbilical cord', 'Umbilical cord', 'choice', ['Clean & dry', 'Red', 'Discharge / pus', 'Bleeding', 'Other']],
        ['Fontanelle', 'Fontanelle', 'choice', ['Normal', 'Bulging', 'Sunken']],
        ['Abdomen (Distension,..)', 'Abdomen', 'choice', ['Normal', 'Distended', 'Other']],
        ['Mucosa, conjunctiva', 'Mucosa / conjunctiva', 'choice', ['Pink', 'Pale', 'Yellow (jaundice)']],
        ['Signs of danger present', 'Danger signs present?', 'yn', ''],
        ['Chlorhexidine for umbilical cord care', 'Chlorhexidine given for the cord?', 'yn', ''],
        ['Neurological examination (Alert or lethargic)', 'Neurological state', 'choice', ['Alert', 'Lethargic']],
        ['Skin', 'Skin', 'choice', ['Normal', 'Rash', 'Pustules', 'Jaundice', 'Other']],
        ['State of the anus', 'Anus', 'choice', ['Normal', 'Abnormal']],
        ['Urine output', 'Urine output', 'choice', ['Normal', 'Reduced', 'None']],
    ]],
];
$pn_total = 0;
foreach ($pn_sections as $s) $pn_total += count($s[3]);
$pn_visits = 4;
?>
<div class="mat-form pn-wrap" id="postnatalTab" data-visit="1">
    <input type="hidden" id="pn_patient_id" value="<?= (int) ($patient_id ?? 0) ?>">

    <div class="card mb-3">
        <div class="card-header d-flex align-items-center justify-content-between">
            <span>Postnatal care (CPoN)</span>
            <span class="mat-save-state"><small>saves automatically</small></span>
        </div>
        <div class="card-body">

            <!-- visit picker -->
            <div class="pn-top">
                <div class="pn-visits" id="pnVisits" role="tablist">
                    <?php for ($v = 1; $v <= $pn_visits; $v++): ?>
                    <button type="button" class="pn-visit<?= $v === 1 ? ' is-active' : '' ?>" data-visit="<?= $v ?>" role="tab">
                        <span class="pn-visit-n">CPoN <?= $v ?></span>
                        <span class="pn-visit-d" data-visit-date="<?= $v ?>">no date yet</span>
                        <span class="pn-visit-c" data-visit-count="<?= $v ?>">0 / <?= $pn_total ?></span>
                    </button>
                    <?php endfor; ?>
                </div>
                <div class="pn-next anc-f">
                    <label class="form-label" for="pn_next">Next consultation</label>
                    <input type="date" id="pn_next" class="form-control" data-field="next-consultation">
                </div>
            </div>
            <div class="pn-hint" id="pnHint">Filling <b>CPoN 1</b>. Pick another visit above to fill or review it.</div>

            <?php foreach ($pn_sections as $si => [$secKey, $secLabel, $hasComments, $items]): ?>
            <div class="anc-grp pn-section" data-section="<?= htmlspecialchars($secKey) ?>">
                <div class="anc-grp-h"><?= htmlspecialchars($secLabel) ?></div>
                <div class="anc-grid anc-grid--q">
                    <?php foreach ($items as $ri => [$itemKey, $itemLabel, $type, $extra]): ?>
                    <div class="anc-f anc-q pn-row<?= $type === 'yn' || $type === 'choice' ? '' : ' pn-row--in' ?>"
                         data-section="<?= htmlspecialchars($secKey) ?>" data-complaint="<?= htmlspecialchars($itemKey) ?>" data-row="<?= $ri ?>">
                        <div class="anc-q-in">
                            <label class="form-label"><?= htmlspecialchars($itemLabel) ?><?= $type === 'num' && $extra ? ' <span class="pn-unit">' . htmlspecialchars($extra) . '</span>' : '' ?></label>
                            <?php for ($v = 1; $v <= $pn_visits; $v++): ?>
                                <?php if ($type === 'yn' || $type === 'choice'): $opts = $type === 'yn' ? ['Yes', 'No'] : $extra; ?>
                                <select class="form-control cpon pn-v pn-v<?= $v ?>" data-cpon="cpon<?= $v ?>">
                                    <option value="">Select</option>
                                    <?php foreach ($opts as $o): ?><option value="<?= htmlspecialchars($o) ?>"><?= htmlspecialchars($o) ?></option><?php endforeach; ?>
                                </select>
                                <?php elseif ($type === 'date'): ?>
                                <input type="date" class="form-control cpon pn-v pn-v<?= $v ?>" data-cpon="cpon<?= $v ?>">
                                <?php elseif ($type === 'num'): ?>
                                <input type="text" inputmode="decimal" class="form-control cpon pn-v pn-v<?= $v ?> pn-num" data-cpon="cpon<?= $v ?>" placeholder="<?= htmlspecialchars($extra) ?>">
                                <?php else: ?>
                                <input type="text" class="form-control cpon pn-v pn-v<?= $v ?>" data-cpon="cpon<?= $v ?>" placeholder="<?= htmlspecialchars($extra) ?>">
                                <?php endif; ?>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php if ($hasComments): ?>
                    <div class="anc-f anc-span-all pn-row pn-comment" data-section="<?= htmlspecialchars($secKey) ?>" data-complaint="Overall Comments" data-row="<?= count($items) ?>">
                        <label class="form-label">Comments <span class="anc-grp-hint">optional</span></label>
                        <?php for ($v = 1; $v <= $pn_visits; $v++): ?>
                        <textarea class="form-control overall-comment pn-v pn-v<?= $v ?>" data-cpon="cpon<?= $v ?>" rows="1" placeholder="Anything to note for this section"></textarea>
                        <?php endfor; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const wrap = document.getElementById('postnatalTab');
        const patientId = document.getElementById('pn_patient_id').value;
        if (!patientId || patientId === '0') return;
        const VISITS = <?= $pn_visits ?>, TOTAL = <?= $pn_total ?>;
        const API = '../labour-guide/save-cpon.php';
        const post = body => fetch(API, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) }).then(r => r.json());
        const toast = (msg) => alert(msg);   // anc-ui.js turns alert() into a non-blocking toast

        /* ---- visit picker ---- */
        function setVisit(v) {
            wrap.dataset.visit = v;
            wrap.querySelectorAll('.pn-visit').forEach(b => b.classList.toggle('is-active', b.dataset.visit == v));
            document.getElementById('pnHint').innerHTML = 'Filling <b>CPoN ' + v + '</b>. Pick another visit above to fill or review it.';
        }
        document.getElementById('pnVisits').addEventListener('click', e => {
            const b = e.target.closest('.pn-visit'); if (b) setVisit(b.dataset.visit);
        });

        /* ---- chips: date + filled count per visit ---- */
        function refreshChips() {
            for (let v = 1; v <= VISITS; v++) {
                let n = 0;
                wrap.querySelectorAll('.pn-row:not(.pn-comment) .pn-v' + v).forEach(el => { if (el.value && el.value.trim() !== '') n++; });
                const c = wrap.querySelector('[data-visit-count="' + v + '"]'); if (c) c.textContent = n + ' / ' + TOTAL;
                const dateEl = wrap.querySelector('.pn-row[data-complaint="Consultation Date"] .pn-v' + v);
                const d = wrap.querySelector('[data-visit-date="' + v + '"]');
                if (d) d.textContent = dateEl && dateEl.value ? dateEl.value : (n ? 'no date' : 'no date yet');
                const chip = wrap.querySelector('.pn-visit[data-visit="' + v + '"]');
                if (chip) chip.classList.toggle('has-data', n > 0);
            }
        }

        /* ---- save one cell (same payload as before) ---- */
        let loading = true;          // while the saved values are being filled in, 'change' must not re-save
        async function saveCell(row, el) {
            if (loading) return;
            const isComment = el.classList.contains('overall-comment');
            const payload = { patient_id: patientId, section: row.dataset.section, complaint: row.dataset.complaint, row_index: Number(row.dataset.row) };
            if (isComment) { payload.comment_field = el.dataset.cpon; payload.comment_value = el.value; }
            else { payload.cpon_field = el.dataset.cpon; payload.value = el.value; }
            try {
                const r = await post(payload);
                if (r.status === 'success') { el.classList.add('is-saved'); setTimeout(() => el.classList.remove('is-saved'), 1200); }
                else toast('Not saved: ' + (r.message || 'error'), true);
            } catch (err) { console.error(err); toast('Network error — not saved', true); }
            refreshChips();
        }
        wrap.querySelectorAll('.pn-row').forEach(row => {
            row.querySelectorAll('.cpon, .overall-comment').forEach(el => {
                if (el.tagName === 'SELECT' || el.type === 'date') el.addEventListener('change', () => saveCell(row, el));
                else { let t; el.addEventListener('input', () => { clearTimeout(t); t = setTimeout(() => saveCell(row, el), 500); }); }
            });
        });

        /* ---- load (one request per item, in parallel; same 'load' action) ---- */
        function setValue(el, v) {
            if (v === null || v === undefined) v = '';
            if (el.tagName === 'SELECT' && v !== '' && ![...el.options].some(o => o.value === v)) {
                const o = document.createElement('option'); o.value = v; o.textContent = v; el.appendChild(o);   // keep old free text visible
            }
            el.value = v;
            if (el.tagName === 'SELECT') el.dispatchEvent(new Event('change'));   // re-lights the one-click buttons
        }

        const rows = [...wrap.querySelectorAll('.pn-row')];
        Promise.all(rows.map(async row => {
            try {
                const r = await post({ action: 'load', patient_id: patientId, section: row.dataset.section, complaint: row.dataset.complaint });
                if (r.status !== 'success' || !r.data) return;
                const rec = r.data.find(x => Number(x.row_index) === Number(row.dataset.row)); if (!rec) return;
                row.querySelectorAll('.cpon').forEach(el => setValue(el, rec[el.dataset.cpon]));
                row.querySelectorAll('.overall-comment').forEach(el => setValue(el, rec['overall_comment_' + el.dataset.cpon]));
            } catch (err) { console.error('CPoN load', err); }
        })).then(() => {
            loading = false;
            refreshChips();
            // open the first visit that is not complete yet
            for (let v = 1; v <= VISITS; v++) {
                const n = [...wrap.querySelectorAll('.pn-row:not(.pn-comment) .pn-v' + v)].filter(el => el.value).length;
                if (n < TOTAL) { setVisit(v); break; }
            }
        });

        /* ---- next consultation (same contract) ---- */
        const nextInput = document.getElementById('pn_next');
        post({ action: 'load_next_consultation', patient_id: patientId }).then(r => { if (r.status === 'success' && r.next_consultation) nextInput.value = r.next_consultation; }).catch(() => {});
        nextInput.addEventListener('change', async () => {
            try { const r = await post({ patient_id: patientId, next_consultation: nextInput.value }); if (r.status !== 'success') toast(r.message || 'Next consultation not saved', true); else { nextInput.classList.add('is-saved'); setTimeout(() => nextInput.classList.remove('is-saved'), 1200); } }
            catch (e) { toast('Network error — not saved', true); }
        });
    });
    </script>
</div>
