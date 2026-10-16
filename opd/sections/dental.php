<?php
/**
 * opd/sections/dental.php — the ONLY new markup of the care modal's 'dental' profile (Dentistry,
 * PLANS/08-dental §6 phase 3). Included by opd/opd-adult.php for dental services only. Hidden here;
 * care/js/dental-modal.js moves each block into its step when the modal is built.
 *
 * Every input carries data-dn-store (visit = dn_visit via app/api/dental/visit.php, history =
 * care_visit_history via app/api/care/history.php) and data-dn-field; nothing is prefilled, every
 * field autosaves on its own and shows saving / saved / NOT saved. Codes are the catalogue's
 * (care/config/dn-catalogue.json) and the server re-validates them.
 *
 * Needs from the page: nothing (the modal config HZ_CARE carries patient, date, service, age).
 */
$dn_seg = function (string $store, string $field, array $opts) {
    $name = 'dn_' . $store . '_' . $field;
    echo '<div class="hz-seg hz-dn-seg" role="radiogroup">';
    foreach ($opts as $code => $label) {
        echo '<label class="hz-seg-opt"><input type="radio" name="' . $name . '" value="' . (int) $code . '" data-dn-store="' . $store . '" data-dn-field="' . $field . '">'
           . '<b>' . htmlspecialchars($label) . '</b></label>';
    }
    echo '</div>';
};
$dn_text = function (string $store, string $field, string $label, string $hint = '', int $rows = 2) {
    echo '<div class="hz-rx-f hz-dn-f"><label for="dn_' . $store . '_' . $field . '">' . htmlspecialchars($label)
       . ($hint !== '' ? ' <small>' . htmlspecialchars($hint) . '</small>' : '') . '</label>'
       . '<textarea class="form-control hz-dn-text" rows="' . $rows . '" id="dn_' . $store . '_' . $field . '" data-dn-store="' . $store . '" data-dn-field="' . $field . '"></textarea>'
       . '<span class="hz-dn-state" aria-live="polite"></span></div>';
};
?>
<div id="hzDentalSrc" hidden>

    <!-- ===== History (shared step, care_visit_history — decision D10) ===== -->
    <div class="hz-rx hz-dn-card" id="dnHistory">
        <div class="hz-cs-head"><div>
            <div class="hz-cs-title">Clinical history</div>
            <div class="hz-cs-sub">The shared history of this visit (the same nine fields as every eBuzima consultation). Each field saves on its own when you leave it.</div>
        </div><span class="hz-badge hz-badge-muted">Shared step</span></div>
        <div class="hz-dn-grid">
            <?php $dn_text('history', 'history_present_illness', 'History of present illness', '', 3); ?>
            <?php $dn_text('history', 'current_medications', 'Current medications', '', 3); ?>
            <div class="hz-rx-f hz-dn-f">
                <label>Any allergy?</label>
                <?php $dn_seg('history', 'allergy', [1 => 'Yes', 2 => 'No', 3 => 'Unknown']); ?>
                <span class="hz-dn-state" aria-live="polite"></span>
                <div class="hz-dn-dep" data-dn-show="history.allergy=1" hidden>
                    <label for="dn_history_allergy_specify">Specify the allergy</label>
                    <input type="text" class="form-control" maxlength="255" id="dn_history_allergy_specify" data-dn-store="history" data-dn-field="allergy_specify">
                    <span class="hz-dn-state" aria-live="polite"></span>
                </div>
            </div>
            <?php $dn_text('history', 'immunization_vat', 'Immunization (VAT)'); ?>
            <?php $dn_text('history', 'gyneco_obstetric_history', 'Gyneco-obstetric history'); ?>
            <?php $dn_text('history', 'lifestyle', 'Lifestyle'); ?>
            <?php $dn_text('history', 'psychosocial_status', 'Psychosocial status'); ?>
            <?php $dn_text('history', 'family_history', 'Family history', 'current health status'); ?>
        </div>
    </div>

    <!-- ===== HIV detail + TPT, shown under the host HIV group when it says positive (spec §2.4) ===== -->
    <div class="hz-rx hz-dn-card hz-dn-hiv" id="dnHiv" hidden>
        <div class="hz-cs-head"><div>
            <div class="hz-cs-title">HIV detail</div>
            <div class="hz-cs-sub">Asked only because the HIV screening above is <b>Positif</b>. The screening itself stays the host's answer.</div>
        </div></div>
        <div class="hz-rx-f hz-dn-f">
            <label>HIV status</label>
            <?php $dn_seg('visit', 'hiv_detail', [1 => 'PLHIV (known)', 2 => 'Newly HIV positive']); ?>
            <span class="hz-dn-state" aria-live="polite"></span>
        </div>
        <div class="hz-rx-f hz-dn-f hz-dn-dep" data-dn-show="visit.hiv_detail=1" hidden>
            <label>PLHIV had received TB preventive treatment (TPT)?</label>
            <?php $dn_seg('visit', 'tpt', [1 => 'Yes', 2 => 'No']); ?>
            <span class="hz-dn-state" aria-live="polite"></span>
        </div>
        <div class="hz-rx-f hz-dn-f hz-dn-dep hz-dn-narrow" data-dn-show="visit.tpt=1" hidden>
            <label for="dn_visit_tpt_year">Which year</label>
            <input type="number" class="form-control" min="1990" step="1" inputmode="numeric" id="dn_visit_tpt_year" data-dn-store="visit" data-dn-field="tpt_year">
            <span class="hz-dn-state" aria-live="polite"></span>
        </div>
    </div>

    <!-- ===== Oral examination (spec §2.5, D2): Normal / Abnormal + note until the dentist's form is confirmed ===== -->
    <div class="hz-rx hz-dn-card" id="dnOral">
        <div class="hz-cs-head"><div>
            <div class="hz-cs-title">Oral examination</div>
            <div class="hz-cs-sub">General examination of the mouth. Describe what you found in the note.</div>
        </div></div>
        <div class="hz-rx-f hz-dn-f hz-dn-narrow">
            <label>General examination</label>
            <?php $dn_seg('visit', 'general_exam_status', [1 => 'Normal', 2 => 'Abnormal']); ?>
            <span class="hz-dn-state" aria-live="polite"></span>
        </div>
        <?php $dn_text('visit', 'general_exam_note', 'Examination note', '', 3); ?>
        <p class="hz-dn-notice">The detailed oral-examination checklist will be added from the centre's own dental examination form once the dentist has confirmed it. Until then only Normal / Abnormal and the note are recorded.</p>
    </div>

    <!-- ===== Presumptive diagnosis (spec §2.6, D6): host diagnosis ids, read-only chips ===== -->
    <div class="hz-rx hz-dn-card" id="dnPresumptive">
        <div class="hz-cs-head"><div>
            <div class="hz-cs-title">Presumptive diagnosis</div>
            <div class="hz-cs-sub">What you suspect before investigation. Kept apart from the final diagnosis: nothing here is copied into the Diagnosis step.</div>
        </div></div>
        <div class="hz-rx-f hz-rx-search hz-dn-f">
            <label for="dnPxSearch">Add a presumptive diagnosis</label>
            <input type="search" class="form-control" id="dnPxSearch" autocomplete="off" spellcheck="false" placeholder="Search a diagnosis… (2 letters or more)">
            <div class="list-group suggestions-box hz-dn-sug" id="dnPxSug" hidden></div>
            <span class="hz-dn-state" id="dnPxState" aria-live="polite"></span>
        </div>
        <div class="hz-dn-chips" id="dnPxChips"></div>
    </div>

    <!-- ===== Diagnosis step: treatment / action taken (spec §2.6) ===== -->
    <div class="hz-rx hz-dn-card" id="dnAction">
        <div class="hz-cs-head"><div><div class="hz-cs-title">Treatment / action taken</div></div></div>
        <?php $dn_text('visit', 'treatment_action', 'What was done for the patient today', '', 2); ?>
    </div>

    <!-- ===== Treatment step: education (spec §2.6) ===== -->
    <div class="hz-rx hz-dn-card" id="dnEducation">
        <div class="hz-cs-head"><div><div class="hz-cs-title">Education</div></div></div>
        <?php $dn_text('visit', 'education', 'Advice given to the patient', 'oral hygiene, diet, follow-up…', 2); ?>
    </div>

    <!-- ===== Acts step: the tooth selector (spec §2.1, D3, D4, D5) — filled by dental-modal.js ===== -->
    <div class="hz-rx hz-dn-card" id="dnTeeth">
        <div class="hz-cs-head"><div>
            <div class="hz-cs-title">Teeth for the dental acts</div>
            <div class="hz-cs-sub">For each dental act above, choose the teeth (or the quadrant / arch) it was done on: as many as the act's quantity. To change the quantity, add the act again above with the new number.</div>
        </div><span class="hz-badge hz-badge-muted" id="dnBand"></span></div>
        <div id="dnTeethBody"><div class="hz-rp-state is-busy" role="status"><i class="fas fa-circle-notch fa-spin"></i><b>Loading the dental acts…</b></div></div>
    </div>

    <!-- ===== Follow-up & next visit (spec §2.6, D7) ===== -->
    <div class="hz-rx hz-dn-card" id="dnFollow">
        <div class="hz-cs-head"><div>
            <div class="hz-cs-title">Follow-up &amp; next visit</div>
            <div class="hz-cs-sub" id="dnFollowSub">Whether today's visit was planned, the conclusion of the examination and the next appointment (RDV).</div>
        </div><span class="hz-badge" id="dnVisitKind" hidden></span></div>
        <div class="hz-rx-f hz-dn-f hz-dn-narrow">
            <label>Programmed visit?</label>
            <?php $dn_seg('visit', 'programmed_visit', [1 => 'Yes', 2 => 'No']); ?>
            <span class="hz-dn-state" aria-live="polite"></span>
        </div>
        <div class="hz-rx-f hz-dn-f">
            <label for="dn_visit_conclusion_of_exam">Conclusion of the examination <small class="hz-req" id="dnConclReq" hidden>required on a return visit</small></label>
            <textarea class="form-control hz-dn-text" rows="3" id="dn_visit_conclusion_of_exam" data-dn-store="visit" data-dn-field="conclusion_of_exam"></textarea>
            <span class="hz-dn-state" aria-live="polite"></span>
        </div>
        <div class="hz-rx-f hz-dn-f hz-dn-narrow">
            <label for="dn_visit_next_rdv">Next appointment (RDV)</label>
            <input type="date" class="form-control" id="dn_visit_next_rdv" data-dn-store="visit" data-dn-field="next_rdv">
            <span class="hz-dn-state" aria-live="polite"></span>
            <span class="hz-dn-rdv" id="dnRdvState"></span>
        </div>
        <p class="hz-dn-notice">The RDV is kept with the dental visit only; it does not create an appointment in the host appointment book.</p>
    </div>
</div>
