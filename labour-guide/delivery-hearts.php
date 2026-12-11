<?php
// delivery-hearts.php — STAGING copy of delivery.php (Delivery sub-tab of the Maternity
// record), Phase 2 of the gap plan, 28 Sep 2026. On promotion this replaces
// labour-guide/delivery.php. Same contract as the other -hearts tabs: every field is
// `.autosave` + `data-field` → the shell's blur handler → app/api/maternity/save_field.php
// (MaternityRecordModel allow-list). Reads the woman's `maternity` row like before.
//
// What changed for the nurse: six short groups in the order the delivery happens
// (Labour → Birth → Perineum & uterus → Third stage & bleeding → Hypertensive disorder →
// Outcome & complications); every short choice is one click; "specify" boxes and
// dependent questions appear only when needed; the two "management given" questions and
// "delivery complications" are multi-pick chips stored as a comma list of codes.
//
// Data fixes carried by this file (see maternity-gap-plan.md §B):
//   - the old page had TWO "calibrated drapes / blood loss" pairs; the second one wrote
//     `blood_loss_quantity`, a column that does not exist (every blur errored) — removed;
//     blood loss is `quanty_blood_loss`, always visible (it is a register field);
//   - `symptoms_present`, `provider_other`, `uterotonics_others` now have columns (008);
//   - the three empty selects (newborn complications, PPH management, hypertension
//     management) have option lists; the two management lists are multi-pick;
//   - new eBuzima fields (020): vacuum extraction, fundus contracted, perineum, repaired
//     by, perineal tear complication, pre-/eclampsia case, magnesium sulfate, delivery
//     complications (cord / dystocia) + specify;
//   - maternal outcome gains "Relatively good" (code 4);
//   - the date & time of delivery is no longer force-filled with "now" when a mode is
//     chosen (that silently stamped a wrong time); it is highlighted as required instead.
// Option codes are unchanged for every existing column.

$db = (new Database())->connect();
$stmt = $db->prepare("SELECT * FROM maternity WHERE patient_id = :pid ORDER BY id DESC LIMIT 1");
$stmt->execute([':pid' => $patient_id]);
$labor = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

$dsel = function ($field, $val) use ($labor) {
    return (string) ($labor[$field] ?? '') === (string) $val ? 'selected' : '';
};
$dval = function ($field) use ($labor) { return htmlspecialchars(trim((string) ($labor[$field] ?? ''))); };
/* $wrap=false returns label+select only, for a caller that supplies its own (branch) wrapper */
$dchoice = function ($field, $label, array $opts, $extra = '', $wrap = true) use ($dsel) {
    $h = ($wrap ? '<div class="anc-f">' : '') . '<label class="form-label" for="d_' . $field . '">' . $label . '</label>'
        . '<select id="d_' . $field . '" class="form-control autosave" data-field="' . $field . '" ' . $extra . '><option value="">-- Select --</option>';
    foreach ($opts as $v => $t) $h .= '<option value="' . htmlspecialchars((string) $v) . '" ' . $dsel($field, $v) . '>' . $t . '</option>';
    return $h . '</select>' . ($wrap ? '</div>' : '');
};
$dyn = fn($field, $label, $extra = '', $wrap = true) => $dchoice($field, $label, ['1' => 'Yes', '2' => 'No'], $extra, $wrap);
/* multi-pick chips → hidden .autosave input holding a comma list of codes */
$dmulti = function ($field, $label, array $opts) use ($labor) {
    $cur = array_filter(array_map('trim', explode(',', (string) ($labor[$field] ?? ''))));
    $h = '<div class="anc-f anc-span-all mat-multi" data-multi="' . $field . '"><label class="form-label">' . $label . ' <span class="mat-hint">pick all that apply</span></label>'
        . '<input type="hidden" class="autosave" id="d_' . $field . '" data-field="' . $field . '" value="' . htmlspecialchars(implode(',', $cur)) . '"><div class="anc-yn anc-yn--wrap" role="group">';
    foreach ($opts as $v => $t) $h .= '<button type="button" class="anc-yn-b mat-multi-b' . (in_array((string) $v, $cur, true) ? ' is-on' : '') . '" data-val="' . htmlspecialchars((string) $v) . '">' . $t . '</button>';
    return $h . '</div></div>';
};
$show = fn($cond) => $cond ? '' : 'display:none;';
$is = fn($field, ...$vals) => in_array((string) ($labor[$field] ?? ''), array_map('strval', $vals), true);
?>
<div class="container-fluid py-3 anc-card mat-form" id="delivery">
    <input type="hidden" id="entry_id" value="">
    <input type="hidden" id="patient_id" value="<?= htmlspecialchars($patient_id) ?>">

    <!-- 1. Labour -->
    <div class="anc-grp">
        <div class="anc-grp-h">Labour <span class="anc-grp-hint">one click each</span></div>
        <div class="anc-grid anc-grid--q">
            <?= $dyn('compainion_choice', 'Companion of choice during labour &amp; delivery?') ?>
            <?= $dchoice('labor_onset', 'Onset of labour', ['1' => 'Spontaneous', '2' => 'Induced']) ?>
            <?= $dyn('indaction_labor', 'Medical or mechanical induction?') ?>
            <div class="anc-f anc-branch" id="induction_specify_container" style="<?= $show($is('indaction_labor', 1)) ?>">
                <label class="form-label" for="d_induction_specify">Induction method</label>
                <input type="text" id="d_induction_specify" class="form-control autosave" data-field="induction_specify" value="<?= $dval('induction_specify') ?>" placeholder="e.g. misoprostol, oxytocin, Foley">
            </div>
            <?= $dyn('labor_augmentation', 'Oxytocin for augmentation?') ?>
            <?= $dyn('prolonged_labor', 'Prolonged or obstructed labour?') ?>
            <?= $dyn('received_intrenvenous', 'IV antibiotics for obstetric infection?') ?>
            <?= $dyn('preeclampsia_case', 'Pre-eclampsia / eclampsia case?') ?>
            <div class="anc-f anc-branch" id="mgso4_container" style="<?= $show($is('preeclampsia_case', 1)) ?>">
                <?= $dyn('magnesium_sulfate', 'Magnesium sulfate given?', '', false) ?>
            </div>
        </div>
    </div>

    <!-- 2. Birth -->
    <div class="anc-grp">
        <div class="anc-grp-h">Birth</div>
        <div class="anc-grid cols-narrow">
            <div class="anc-f span2">
                <label class="form-label" for="d_mode_delivery">Mode of delivery</label>
                <select id="d_mode_delivery" class="form-control autosave" data-field="mode_delivery" data-anc-force="1">
                    <option value="">-- Select --</option>
                    <option value="1" <?= $dsel('mode_delivery', '1') ?>>Spontaneous vaginal</option>
                    <option value="2" <?= $dsel('mode_delivery', '2') ?>>Assisted vaginal</option>
                    <option value="3" <?= $dsel('mode_delivery', '3') ?>>Caesarean</option>
                    <option value="4" <?= $dsel('mode_delivery', '4') ?>>Instrumental</option>
                </select>
            </div>
            <div class="anc-f span2 mat-required" id="delivery_time_container">
                <label class="form-label" for="delivery_time">Date &amp; time of delivery</label>
                <input type="datetime-local" id="delivery_time" class="form-control autosave" data-field="date_time_delivery" value="<?= str_replace(' ', 'T', substr($dval('date_time_delivery'), 0, 16)) ?>">
            </div>
        </div>
        <div class="anc-grid anc-grid--q" style="margin-top:6px;">
            <div class="anc-f anc-branch" id="vacuum_container" style="<?= $show($is('mode_delivery', 2, 4)) ?>">
                <?= $dyn('vacuum_extraction', 'Vacuum extraction?', '', false) ?>
            </div>
            <?= $dchoice('delivery_location', 'Place of delivery', ['1' => 'Home', '2' => 'Health facility', '3' => 'District hospital', '4' => 'Referral hospital']) ?>
            <?= $dchoice('qualification_provider', 'Provider', ['1' => 'Doctor', '2' => 'Nurse', '3' => 'Midwife', 'Other' => 'Other']) ?>
            <div class="anc-f anc-branch" id="provider_other_container" style="<?= $show($is('qualification_provider', 'Other')) ?>">
                <label class="form-label" for="d_provider_other">Which provider?</label>
                <input type="text" id="d_provider_other" class="form-control autosave" data-field="provider_other" value="<?= $dval('provider_other') ?>" placeholder="e.g. TBA, student">
            </div>
            <?= $dchoice('term_delivery', 'Term delivery?', ['1' => 'Yes', '2' => 'No', 'Unknown' => 'Unknown']) ?>
            <div class="anc-f anc-branch" id="noTermReasonContainer" style="<?= $show($is('term_delivery', 2)) ?>">
                <label class="form-label" for="no_term">Gestational age (weeks)</label>
                <input type="number" id="no_term" class="form-control autosave" data-field="age_pregnancy" min="20" max="45" value="<?= $dval('age_pregnancy') ?>" placeholder="weeks">
            </div>
            <?= $dyn('post_abortion', 'Post-abortion care?') ?>
            <?= $dyn('immidiate_oxytocin', 'Oxytocin immediately after birth?') ?>
            <?= $dmulti('delivery_complication', 'Complications at delivery', ['1' => 'Tight nuchal cord', '2' => 'Loose nuchal cord', '3' => 'Shoulder dystocia', '4' => 'Cord prolapse', '5' => 'Other']) ?>
            <div class="anc-f anc-branch anc-span-all" id="delivery_complication_specify_container" style="<?= $show(in_array('5', array_map('trim', explode(',', (string) ($labor['delivery_complication'] ?? ''))), true)) ?>">
                <label class="form-label" for="d_delivery_complication_specify">Specify the complication</label>
                <input type="text" id="d_delivery_complication_specify" class="form-control autosave" data-field="delivery_complication_specify" value="<?= $dval('delivery_complication_specify') ?>">
            </div>
        </div>
    </div>

    <!-- 3. Perineum & uterus -->
    <div class="anc-grp">
        <div class="anc-grp-h">Perineum &amp; uterus</div>
        <div class="anc-grid anc-grid--q">
            <?= $dyn('delivery_episiotomy', 'Episiotomy?') ?>
            <?= $dchoice('perineum', 'Perineum', ['1' => 'Intact', '2' => '1st degree', '3' => '2nd degree', '4' => '3rd degree', '5' => '4th degree', '6' => 'Episiotomy'], 'data-anc-force="1"') ?>
            <div class="anc-f anc-branch" id="repaired_by_container" style="<?= $show($is('perineum', 2, 3, 4, 5, 6)) ?>">
                <label class="form-label" for="d_repaired_by">Repaired by</label>
                <input type="text" id="d_repaired_by" class="form-control autosave" data-field="repaired_by" value="<?= $dval('repaired_by') ?>" placeholder="name / cadre">
            </div>
            <div class="anc-f anc-branch" id="tear_complication_container" style="<?= $show($is('perineum', 2, 3, 4, 5, 6)) ?>">
                <?= $dyn('perineal_tear_complication', 'Complication of the tear / episiotomy?', '', false) ?>
            </div>
            <?= $dyn('fundus_contracted', 'Fundus well contracted?') ?>
        </div>
    </div>

    <!-- 4. Third stage & bleeding -->
    <div class="anc-grp">
        <div class="anc-grp-h">Third stage &amp; bleeding <span class="anc-grp-hint">PPH = ≥ 500 ml</span></div>
        <div class="anc-grid anc-grid--q">
            <?= $dchoice('uterotonic_3stage', 'Uterotonic for the third stage', ['1' => 'Oxytocin', '2' => 'Carbetocin', '3' => 'Misoprostol', '4' => 'None', 'Others' => 'Other'], 'data-anc-force="1"') ?>
            <div class="anc-f anc-branch" id="uterotonicsOthersContainer" style="<?= $show($is('uterotonic_3stage', 'Others')) ?>">
                <label class="form-label" for="d_uterotonics_others">Which uterotonic?</label>
                <input type="text" id="d_uterotonics_others" class="form-control autosave" data-field="uterotonics_others" value="<?= $dval('uterotonics_others') ?>">
            </div>
            <div class="anc-f"><label class="form-label" for="d_uterotonic_dose">Uterotonic dose</label><input type="text" id="d_uterotonic_dose" class="form-control autosave" data-field="uterotonic_dose" value="<?= $dval('uterotonic_dose') ?>" placeholder="e.g. 10 IU IM"></div>
            <div class="anc-f"><label class="form-label" for="d_uterotonic_administered_at">Uterotonic given at</label><input type="datetime-local" id="d_uterotonic_administered_at" class="form-control autosave" data-field="uterotonic_administered_at" value="<?= str_replace(' ', 'T', substr($dval('uterotonic_administered_at'), 0, 16)) ?>"></div>
            <?= $dchoice('placenta_delivery', 'Placenta', ['1' => 'Spontaneous', '2' => 'Assisted', '3' => 'Manual removal']) ?>
            <?= $dchoice('placenta_complete', 'Placenta complete?', ['1' => 'Complete', '2' => 'Incomplete']) ?>
            <div class="anc-f anc-branch" id="placenta_time_container" style="<?= $show($is('placenta_delivery', 1, 2, 3)) ?>">
                <label class="form-label" for="d_placenta_delivery_time">Placenta delivered at</label>
                <input type="datetime-local" id="d_placenta_delivery_time" class="form-control autosave" data-field="placenta_delivery_time" value="<?= str_replace(' ', 'T', substr($dval('placenta_delivery_time'), 0, 16)) ?>">
            </div>
            <?= $dyn('calibrated_drapes', 'Calibrated drapes used?') ?>
            <div class="anc-f">
                <label class="form-label" for="blood_loss_quantity">Blood loss (ml)</label>
                <input type="number" id="blood_loss_quantity" class="form-control autosave" data-field="quanty_blood_loss" min="0" max="5000" value="<?= $dval('quanty_blood_loss') ?>" placeholder="ml">
            </div>
            <?= $dyn('postpartum_hemorrhage', 'Postpartum haemorrhage diagnosed?') ?>
            <div class="anc-f anc-branch" id="pph_diagnosis_detail_container" style="<?= $show($is('postpartum_hemorrhage', 1)) ?>">
                <label class="form-label" for="d_pph_diagnosed_at">PPH diagnosed at</label>
                <input type="datetime-local" id="d_pph_diagnosed_at" class="form-control autosave" data-field="pph_diagnosed_at" value="<?= str_replace(' ', 'T', substr($dval('pph_diagnosed_at'), 0, 16)) ?>">
            </div>
            <div class="anc-f anc-branch" id="pph_criteria_container" style="<?= $show($is('postpartum_hemorrhage', 1)) ?>">
                <?= $dchoice('pph_diagnosis_criteria', 'PPH diagnosis criterion', ['clinical' => 'Clinical judgement', 'warning_300' => '≥300 mL + warning signs', 'blood_loss_500' => '≥500 mL blood loss']) ?>
            </div>
            <div class="anc-f anc-branch" id="pph_cause_container" style="<?= $show($is('postpartum_hemorrhage', 1)) ?>">
                <?= $dchoice('cause_pph', 'Cause of PPH', ['1' => 'Uterine atony', '2' => 'Retained placenta / tissue', '3' => 'Genital tract trauma', '4' => 'Coagulopathy', '5' => 'Other'], 'data-anc-force="1"', false) ?>
            </div>
            <div class="anc-f anc-branch" id="pph_cause_other_container" style="<?= $show($is('cause_pph', 5)) ?>">
                <label class="form-label" for="d_other_cause">Other cause</label>
                <input type="text" id="d_other_cause" class="form-control autosave" data-field="other_cause" value="<?= $dval('other_cause') ?>">
            </div>
            <div class="anc-branch anc-span-all" id="pph_management_container" style="<?= $show($is('postpartum_hemorrhage', 1)) ?>">
                <?= $dmulti('pph_management_given', 'PPH management given', ['1' => 'Uterine massage', '2' => 'IV access &amp; fluids', '3' => 'Oxytocin infusion', '4' => 'Tranexamic acid', '5' => 'Bimanual compression', '6' => 'Balloon tamponade', '7' => 'Manual removal of placenta', '8' => 'Repair of tears', '9' => 'Blood transfusion', '10' => 'Surgery', '11' => 'Referral', '12' => 'Other']) ?>
            </div>
        </div>
    </div>

    <!-- 5. Hypertensive disorder -->
    <div class="anc-grp">
        <div class="anc-grp-h">Hypertensive disorder <span class="anc-grp-hint">fill only if diagnosed</span></div>
        <div class="anc-grid anc-grid--q">
            <?= $dchoice('hypertensive_disorder', 'Type', ['1' => 'Chronic hypertension', '2' => 'Gestational hypertension', '3' => 'Pre-eclampsia', '4' => 'Eclampsia', '5' => 'HELLP', '6' => 'Other'], 'data-anc-force="1"') ?>
            <div class="anc-f anc-branch" id="hypertensive_other_container" style="<?= $show($is('hypertensive_disorder', 6)) ?>">
                <label class="form-label" for="d_specify_disorder">Which disorder?</label>
                <input type="text" id="d_specify_disorder" class="form-control autosave" data-field="specify_disorder" value="<?= $dval('specify_disorder') ?>">
            </div>
        </div>
        <div class="anc-branch" id="hypertensive_detail" style="<?= $show($is('hypertensive_disorder', 1, 2, 3, 4, 5, 6)) ?>">
            <div class="anc-grid cols-narrow" style="margin-top:6px;">
                <div class="anc-f span2"><label class="form-label" for="diagnosis_time">Time of diagnosis</label><input type="datetime-local" id="diagnosis_time" class="form-control autosave" data-field="time_diagnosis" value="<?= str_replace(' ', 'T', substr($dval('time_diagnosis'), 0, 16)) ?>"></div>
                <div class="anc-f"><label class="form-label" for="systolic">Systolic at diagnosis</label><input type="number" id="systolic" class="form-control autosave" data-field="bp_systolic" value="<?= $dval('bp_systolic') ?>" placeholder="mmHg"></div>
                <div class="anc-f"><label class="form-label" for="diastolic">Diastolic at diagnosis</label><input type="number" id="diastolic" class="form-control autosave" data-field="bp_diastolic" value="<?= $dval('bp_diastolic') ?>" placeholder="mmHg"></div>
            </div>
            <div class="anc-grid anc-grid--q" style="margin-top:6px;">
                <?= $dchoice('proteinuria', 'Proteinuria at diagnosis', ['1' => 'None', '2' => '+', '3' => '++', '4' => '+++', '5' => 'Not tested'], 'data-anc-force="1"') ?>
                <?= $dchoice('symptoms_present', 'Main symptom', ['1' => 'Headache', '2' => 'Blurred vision', '3' => 'Epigastric pain', '4' => 'Convulsions', '5' => 'Oedema', '6' => 'Other'], 'data-anc-force="1"') ?>
                <?= $dchoice('noted_complications', 'Complication noted', ['1' => 'Eclampsia', '2' => 'HELLP', '3' => 'Pulmonary oedema', '4' => 'Stroke', '5' => 'Renal failure', '6' => 'Other'], 'data-anc-force="1"') ?>
                <?= $dchoice('hyper_outcome', 'Outcome', ['1' => 'Stabilised &amp; discharged', '2' => 'Maternal death', '3' => 'Neonatal death', '4' => 'Other'], 'data-anc-force="1"') ?>
                <?= $dmulti('hyper_management_given', 'Management given', ['1' => 'Magnesium sulfate', '2' => 'Antihypertensive drugs', '3' => 'Induction / expedited delivery', '4' => 'Caesarean section', '5' => 'Corticosteroids', '6' => 'Fluid management', '7' => 'ICU / referral', '8' => 'Other']) ?>
            </div>
        </div>
    </div>

    <!-- 6. Outcome & complications -->
    <div class="anc-grp">
        <div class="anc-grp-h">Outcome &amp; complications</div>
        <div class="anc-grid anc-grid--q">
            <?= $dchoice('maternal_outcome', 'Maternal outcome', ['1' => 'Good', '4' => 'Relatively good', '2' => 'Bad', '3' => 'Death'], 'data-anc-force="1"') ?>
            <div class="anc-f anc-branch" id="maternal_death_cause_container" style="<?= $show($is('maternal_outcome', 3)) ?>">
                <label class="form-label" for="maternal_death_cause">Cause of death</label>
                <input type="text" id="maternal_death_cause" class="form-control autosave" data-field="maternal_death_cause" value="<?= $dval('maternal_death_cause') ?>" placeholder="e.g. haemorrhage, eclampsia, sepsis">
            </div>
            <?= $dchoice('late_postpartum_mother', 'Complication to the mother (24 h)', ['None' => 'None', '1' => 'PPH', '2' => 'Retained placenta', '3' => 'Genital tract trauma', '4' => 'Infection / sepsis', '5' => 'Hypertensive disorder', '6' => 'Shock', '7' => 'Other'], 'data-anc-force="1"') ?>
            <div class="anc-f anc-branch" id="specify_mother_complications_container" style="<?= $show($is('late_postpartum_mother', 7)) ?>">
                <label class="form-label" for="d_specify_mother_complications">Which complication?</label>
                <input type="text" id="d_specify_mother_complications" class="form-control autosave" data-field="specify_mother_complications" value="<?= $dval('specify_mother_complications') ?>">
            </div>
            <?= $dchoice('complication_newborn', 'Complication to the newborn (24 h)', ['None' => 'None', '1' => 'Birth asphyxia', '2' => 'Prematurity / LBW', '3' => 'Respiratory distress', '4' => 'Sepsis / infection', '5' => 'Birth injury', '6' => 'Hypothermia', '7' => 'Hypoglycaemia', '8' => 'Jaundice', '9' => 'Malformation', '10' => 'Meconium aspiration', '11' => 'Other'], 'data-anc-force="1"') ?>
            <div class="anc-f anc-branch" id="specify_newborn_complications_container" style="<?= $show($is('complication_newborn', 11)) ?>">
                <label class="form-label" for="d_specify_complication">Which complication?</label>
                <input type="text" id="d_specify_complication" class="form-control autosave" data-field="specify_complication" value="<?= $dval('specify_complication') ?>">
            </div>
            <div class="anc-f anc-span-all">
                <label class="form-label" for="d_maternity_comment">Delivery notes</label>
                <textarea id="d_maternity_comment" class="form-control autosave" data-field="maternity_comment" rows="2" placeholder="Anything else worth recording (optional)"><?= $dval('maternity_comment') ?></textarea>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('delivery');
    const byField = f => root.querySelector(`[data-field="${f}"]`);
    const showWhen = (field, containerId, test) => {
        const el = byField(field), box = document.getElementById(containerId);
        if (!el || !box) return;
        const apply = () => { box.style.display = test(el.value) ? '' : 'none'; };
        el.addEventListener('change', apply); apply();
    };
    const oneOf = (...v) => x => v.includes(String(x));
    showWhen('indaction_labor', 'induction_specify_container', oneOf('1'));
    showWhen('preeclampsia_case', 'mgso4_container', oneOf('1'));
    showWhen('mode_delivery', 'vacuum_container', oneOf('2', '4'));
    showWhen('qualification_provider', 'provider_other_container', oneOf('Other'));
    showWhen('term_delivery', 'noTermReasonContainer', oneOf('2'));
    showWhen('perineum', 'repaired_by_container', oneOf('2', '3', '4', '5', '6'));
    showWhen('perineum', 'tear_complication_container', oneOf('2', '3', '4', '5', '6'));
    showWhen('uterotonic_3stage', 'uterotonicsOthersContainer', oneOf('Others'));
    showWhen('placenta_delivery', 'placenta_time_container', oneOf('1', '2', '3'));
    showWhen('postpartum_hemorrhage', 'pph_cause_container', oneOf('1'));
    showWhen('postpartum_hemorrhage', 'pph_diagnosis_detail_container', oneOf('1'));
    showWhen('postpartum_hemorrhage', 'pph_criteria_container', oneOf('1'));
    showWhen('postpartum_hemorrhage', 'pph_management_container', oneOf('1'));
    showWhen('cause_pph', 'pph_cause_other_container', oneOf('5'));
    showWhen('hypertensive_disorder', 'hypertensive_other_container', oneOf('6'));
    showWhen('hypertensive_disorder', 'hypertensive_detail', v => v !== '');
    showWhen('maternal_outcome', 'maternal_death_cause_container', oneOf('3'));
    showWhen('late_postpartum_mother', 'specify_mother_complications_container', oneOf('7'));
    showWhen('complication_newborn', 'specify_newborn_complications_container', oneOf('11'));

    // multi-pick chips: toggle → hidden input = comma list → blur → autosave
    root.querySelectorAll('.mat-multi').forEach(box => {
        const hidden = box.querySelector('input[type="hidden"]');
        const sync = () => {
            const vals = [...box.querySelectorAll('.mat-multi-b.is-on')].map(b => b.dataset.val);
            hidden.value = vals.join(',');
            hidden.dispatchEvent(new Event('change', { bubbles: true }));
            hidden.dispatchEvent(new Event('blur'));
        };
        box.querySelectorAll('.mat-multi-b').forEach(b => b.addEventListener('click', () => { b.classList.toggle('is-on'); sync(); }));
    });
    const dc = byField('delivery_complication'), dcBox = document.getElementById('delivery_complication_specify_container');
    if (dc && dcBox) { const f = () => { dcBox.style.display = dc.value.split(',').includes('5') ? '' : 'none'; }; dc.addEventListener('change', f); f(); }

    // required highlight for the delivery time until it is filled
    const dt = document.getElementById('delivery_time');
    const req = () => document.getElementById('delivery_time_container').classList.toggle('is-missing', !dt.value);
    dt.addEventListener('change', req); req();
});
</script>
