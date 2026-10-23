<?php
/**
 * opd/sections/eye.php — the ONLY new markup of the care modal's 'eye' profile (Eye-care, service 3;
 * PLANS/03-eye-care §6 phase 3). Included by opd/opd-adult.php for eye-care services only. Hidden
 * here; care/js/eye-modal.js moves each block into its step when the modal is built.
 *
 * Fields carry data-ey-field (eye_visit via app/api/eye/visit.php): nothing is prefilled except what
 * the server stores, every field autosaves on its own and shows saving / saved / NOT saved. The
 * complaint grid and the WHO assessment are built by eye-modal.js from the catalogue
 * (window.HZ_EYE_CATALOGUE = care/config/eye-catalogue.json), so the questions live in one place.
 * Codes are the catalogue's and the server re-validates them.
 *
 * Needs from the page: nothing (the modal config HZ_CARE carries patient, date, service, age).
 */
$ey_seg = function (string $field, array $opts) {
    $name = 'ey_visit_' . $field;
    echo '<div class="hz-seg hz-ey-seg" role="radiogroup">';
    foreach ($opts as $code => $label) {
        echo '<label class="hz-seg-opt"><input type="radio" name="' . $name . '" value="' . (int) $code . '" data-ey-field="' . $field . '">'
           . '<b>' . htmlspecialchars($label) . '</b></label>';
    }
    echo '</div>';
};
$ey_text = function (string $field, string $label, string $hint = '', int $rows = 2) {
    echo '<div class="hz-rx-f hz-ey-f"><label for="ey_visit_' . $field . '">' . htmlspecialchars($label)
       . ($hint !== '' ? ' <small>' . htmlspecialchars($hint) . '</small>' : '') . '</label>'
       . '<textarea class="form-control hz-ey-text" rows="' . $rows . '" id="ey_visit_' . $field . '" data-ey-field="' . $field . '"></textarea>'
       . '<span class="hz-ey-state" aria-live="polite"></span></div>';
};
$ey_cat = $hz_eye_catalogue ?? [];
$ey_ctx = [];
foreach (($ey_cat['contexts'] ?? []) as $c) $ey_ctx[(int) $c['code']] = (string) $c['label'];
$ey_tt = [];
foreach (($ey_cat['treatment_types'] ?? []) as $c) $ey_tt[(int) $c['code']] = (string) $c['label'];
?>
<div id="hzEyeSrc" hidden>

    <!-- ===== Presenting eye complaint: the grid is built by eye-modal.js, under the Complaints step ===== -->
    <div class="hz-rx hz-ey-card" id="eyComplaints">
        <div class="hz-cs-head"><div>
            <div class="hz-cs-title">Presenting eye complaint</div>
            <div class="hz-cs-sub">Tick each symptom the patient reports and choose the affected eye. A symptom that is not ticked is recorded as not present. Each change saves on its own.</div>
        </div><span class="hz-ey-state" id="eyCompState" aria-live="polite"></span></div>
        <div id="eyCompBody"><div class="hz-rp-state is-busy" role="status"><i class="fas fa-circle-notch fa-spin"></i><b>Loading the eye complaint…</b></div></div>
    </div>

    <!-- ===== Eye assessment step: the 11 WHO questions, built by eye-modal.js ===== -->
    <div class="hz-rx hz-ey-card" id="eyAssessment">
        <div class="hz-cs-head"><div>
            <div class="hz-cs-title">Eye assessment</div>
            <div class="hz-cs-sub">The WHO primary eye care screen, answered for the right and the left eye. An unanswered question stays <b>not assessed</b>: nothing is filled in for you. Click an answer to record it, click it again to clear it. Questions 3 and 4 describe both eyes: answer once.</div>
        </div><span class="hz-ey-state" id="eyAsmState" aria-live="polite"></span></div>
        <div id="eyAsmBody"><div class="hz-rp-state is-busy" role="status"><i class="fas fa-circle-notch fa-spin"></i><b>Loading the eye assessment…</b></div></div>
    </div>

    <!-- ===== Consultation step: campaign / regular ===== -->
    <div class="hz-rx hz-ey-card" id="eyContext">
        <div class="hz-cs-head"><div>
            <div class="hz-cs-title">Consultation context</div>
            <div class="hz-cs-sub" id="eyCtxSub">Eye care runs outreach campaigns as well as regular consultations; the eye-care register separates them.</div>
        </div></div>
        <div class="hz-rx-f hz-ey-f hz-ey-narrow">
            <?php $ey_seg('context', $ey_ctx); ?>
            <span class="hz-ey-state" aria-live="polite"></span>
        </div>
    </div>

    <!-- ===== Diagnosis step: treatment / action taken ===== -->
    <div class="hz-rx hz-ey-card" id="eyAction">
        <div class="hz-cs-head"><div><div class="hz-cs-title">Treatment / action taken</div></div></div>
        <?php $ey_text('treatment_action', 'What was done for the patient today', '', 2); ?>
    </div>

    <!-- ===== Treatment step: prescribed to + education ===== -->
    <div class="hz-rx hz-ey-card" id="eyTreatment">
        <div class="hz-cs-head"><div>
            <div class="hz-cs-title">Eye treatment</div>
            <div class="hz-cs-sub">The medicines, consumables and acts themselves stay in the Medication, Consumables and Acts tabs.</div>
        </div></div>
        <div class="hz-rx-f hz-ey-f">
            <label>Patient prescribed to</label>
            <?php $ey_seg('treatment_type', $ey_tt); ?>
            <span class="hz-ey-state" aria-live="polite"></span>
            <button type="button" class="hz-btn hz-btn-sm hz-ey-clear" id="eyTtClear" hidden>Clear</button>
        </div>
        <?php $ey_text('education', 'Education', 'advice given to the patient', 2); ?>
    </div>
</div>
