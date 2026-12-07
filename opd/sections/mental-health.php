<?php
/**
 * Mental Health records markup (service 11 only). Hidden until care/js/mental-modal.js
 * moves these sections into tab 4. Nothing here is a top-level consultation tab.
 * Codes come from care/config/mh-catalogue.json. Nothing is prefilled.
 */
if (empty($hz_mh_catalogue) || !is_array($hz_mh_catalogue)) return;
$mh = $hz_mh_catalogue;
$mh_seg = function (string $store, string $field, array $opts, string $extra = '') {
    $name = 'mh_' . $store . '_' . $field . ($extra !== '' ? '_' . preg_replace('/\W/', '', $extra) : '');
    echo '<div class="hz-seg hz-mh-seg" role="radiogroup">';
    foreach ($opts as $mhCode => $label) {
        echo '<label class="hz-seg-opt"><input type="radio" name="' . htmlspecialchars($name) . '" value="' . htmlspecialchars((string) $mhCode) . '" data-mh-store="' . $store . '" data-mh-field="' . $field . '"' . $extra . '>'
           . '<b>' . htmlspecialchars((string) $label) . '</b></label>';
    }
    echo '</div><span class="hz-mh-state" aria-live="polite"></span>';
};
$mh_text = function (string $store, string $field, string $label, string $hint = '', int $rows = 2) {
    $id = 'mh_' . $store . '_' . $field;
    echo '<div class="hz-rx-f hz-mh-f"><label for="' . $id . '">' . htmlspecialchars($label)
       . ($hint !== '' ? ' <small>' . htmlspecialchars($hint) . '</small>' : '') . '</label>'
       . '<textarea class="form-control" rows="' . $rows . '" id="' . $id . '" data-mh-store="' . $store . '" data-mh-field="' . $field . '"></textarea>'
       . '<span class="hz-mh-state" aria-live="polite"></span></div>';
};
$mh_dep = function (string $when, callable $inner) {
    echo '<div class="hz-mh-dep" data-mh-show="' . htmlspecialchars($when) . '" hidden>';
    $inner();
    echo '</div>';
};
?>
<div id="hzMentalSrc" hidden>

    <div class="hz-rx hz-mh-card" id="mhIntake">
        <div class="hz-cs-head"><div>
            <div class="hz-cs-title">Programme intake</div>
            <div class="hz-cs-sub">One open episode. A new episode starts only after this one is discharged.</div>
        </div><span class="hz-badge hz-badge-muted" id="mhStatusBadge">Programme</span></div>
        <div id="mhIntakeSummary" class="hz-mh-summary" hidden></div>
        <div id="mhIntakeForm">
            <div class="hz-rx-f hz-mh-f"><label>Is the patient accompanied?</label><?php $mh_seg('enrolment', 'accompanied', $mh['yes_no']); ?></div>
            <?php $mh_dep('enrolment.accompanied=1', function () use ($mh, $mh_text, $mh_seg) {
                $mh_text('enrolment', 'accompanied_by', 'Accompanied by');
                echo '<div class="hz-rx-f hz-mh-f"><label>Relationship</label>';
                $mh_seg('enrolment', 'accompanied_relation', $mh['accompanied_relation']);
                echo '</div>';
            }); ?>
            <?php $mh_dep('enrolment.accompanied_relation=4', function () use ($mh_text) { $mh_text('enrolment', 'accompanied_relation_other', 'Describe the relationship'); }); ?>
            <?php $mh_dep('enrolment.accompanied=1', function () use ($mh_text) { $mh_text('enrolment', 'accompanied_contact', 'Contact', '', 1); }); ?>
            <div class="hz-rx-f hz-mh-f"><label>Referral source</label><?php $mh_seg('enrolment', 'referral_source', $mh['referral_source']); ?></div>
            <?php $mh_dep('enrolment.referral_source=5', function () use ($mh_text) { $mh_text('enrolment', 'referral_other', 'Specify the referral source'); }); ?>
            <?php $mh_text('enrolment', 'referral_details', 'More details about the referral source'); ?>
            <div class="hz-rx-f hz-mh-f"><label>Programme status <small>administrative</small></label><?php $mh_seg('enrolment', 'programme_status', $mh['programme_status']); ?></div>
            <?php $mh_dep('enrolment.programme_status=2', function () use ($mh_text) { $mh_text('enrolment', 'abandoned_reason', 'Reason the patient abandoned'); }); ?>
            <p class="hz-mh-note">Discharging the programme is a separate action, at the end of these records. It does not set today's visit outcome.</p>
            <button type="button" class="hz-btn hz-btn-sm" id="mhIntakeEdit" hidden>Edit intake</button>
        </div>
    </div>

    <div class="hz-rx hz-mh-card" id="mhHistory">
        <div class="hz-cs-head"><div>
            <div class="hz-cs-title">Clinical history</div>
            <div class="hz-cs-sub">Shared with other services for this visit. Not a second copy.</div>
        </div><span class="hz-badge hz-badge-muted">Shared</span></div>
        <?php
        $mh_text('history', 'history_present_illness', 'History of present illness', '', 3);
        $mh_text('history', 'immunization_vat', 'Immunization (VAT)');
        $mh_text('history', 'gyneco_obstetric_history', 'Gyneco-obstetric history');
        echo '<div class="hz-rx-f hz-mh-f"><label>Allergies</label>';
        $mh_seg('history', 'allergy', ['1' => 'Yes', '2' => 'No', '3' => 'Unknown']);
        echo '</div>';
        $mh_dep('history.allergy=1', function () use ($mh_text) { $mh_text('history', 'allergy_specify', 'Specify the allergy'); });
        $mh_text('history', 'lifestyle', 'Lifestyle');
        $mh_text('history', 'psychosocial_status', 'Psychosocial status');
        $mh_text('history', 'family_history', 'Family history / current health status');
        $mh_text('history', 'current_medications', 'Current medications');
        ?>
    </div>

    <div class="hz-rx hz-mh-card" id="mhGenogram">
        <div class="hz-cs-head"><div>
            <div class="hz-cs-title">Genogram</div>
            <div class="hz-cs-sub">Structured family data. There is no drawing.</div>
        </div></div>
        <div class="hz-rx-f hz-mh-f"><label>Married?</label><?php $mh_seg('enrolment', 'married', $mh['yes_no']); ?></div>
        <?php $mh_dep('enrolment.married=1', function () use ($mh, $mh_text, $mh_seg) {
            echo '<div class="hz-rx-f hz-mh-f"><label>Marital status</label>';
            $mh_seg('enrolment', 'marital_status', $mh['marital_status']);
            echo '</div>';
            echo '<div class="hz-mh-dep" data-mh-show="enrolment.marital_status=2" hidden>';
            $mh_text('enrolment', 'side_partners_count', 'Side partners', 'count', 1);
            echo '</div>';
            echo '<div class="hz-rx-f hz-mh-f"><label>Legally married to the spouse?</label>';
            $mh_seg('enrolment', 'spouse_legally_married', $mh['yes_no']);
            echo '</div><div class="hz-rx-f hz-mh-f"><label>Children with the spouse?</label>';
            $mh_seg('enrolment', 'spouse_has_children', $mh['yes_no']);
            echo '</div>';
            echo '<div class="hz-mh-dep" data-mh-show="enrolment.spouse_has_children=1" hidden>';
            $mh_text('enrolment', 'spouse_children_count', 'How many children with the spouse?', 'count', 1);
            echo '</div>';
            echo '<div class="hz-rx-f hz-mh-f"><label>Spouse alive?</label>';
            $mh_seg('enrolment', 'spouse_alive', $mh['yes_no']);
            echo '</div>';
            echo '<div class="hz-mh-dep" data-mh-show="enrolment.spouse_alive=2" hidden>';
            $mh_text('enrolment', 'spouse_death_date', 'Date of death', 'YYYY-MM-DD', 1);
            echo '</div>';
            echo '<div class="hz-rx-f hz-mh-f"><label>Still together?</label>';
            $mh_seg('enrolment', 'spouse_still_together', $mh['yes_no']);
            echo '</div>';
        }); ?>
        <?php $mh_dep('enrolment.married=2', function () use ($mh, $mh_text, $mh_seg) {
            echo '<div class="hz-rx-f hz-mh-f"><label>Ever had children?</label>';
            $mh_seg('enrolment', 'ever_had_children', $mh['yes_no']);
            echo '</div>';
            echo '<div class="hz-mh-dep" data-mh-show="enrolment.ever_had_children=1" hidden>';
            $mh_text('enrolment', 'children_count', 'How many children?', 'count', 1);
            echo '</div>';
        }); ?>
        <h3 class="hz-mh-h">Parents</h3>
        <?php
        foreach ([
            ['father_alive', 'Father alive?'],
            ['mother_alive', 'Mother alive?'],
        ] as $q) {
            echo '<div class="hz-rx-f hz-mh-f"><label>' . htmlspecialchars($q[1]) . '</label>';
            $mh_seg('enrolment', $q[0], $mh['yes_no']);
            echo '</div>';
        }
        $mh_dep('enrolment.father_alive=2', function () use ($mh_text) { $mh_text('enrolment', 'father_death_date', 'When did the father die?', 'YYYY-MM-DD', 1); });
        $mh_dep('enrolment.mother_alive=2', function () use ($mh_text) { $mh_text('enrolment', 'mother_death_date', 'When did the mother die?', 'YYYY-MM-DD', 1); });
        echo '<div class="hz-rx-f hz-mh-f"><label>Father had other partners?</label>';
        $mh_seg('enrolment', 'father_other_partners', $mh['yes_no']);
        echo '</div>';
        $mh_dep('enrolment.father_other_partners=1', function () use ($mh_text) { $mh_text('enrolment', 'father_other_partners_count', 'How many?', 'count', 1); });
        echo '<div class="hz-rx-f hz-mh-f"><label>Mother had other partners?</label>';
        $mh_seg('enrolment', 'mother_other_partners', $mh['yes_no']);
        echo '</div>';
        $mh_dep('enrolment.mother_other_partners=1', function () use ($mh_text) { $mh_text('enrolment', 'mother_other_partners_count', 'How many?', 'count', 1); });
        echo '<div class="hz-rx-f hz-mh-f"><label>Parents legally married?</label>';
        $mh_seg('enrolment', 'parents_legally_married', $mh['yes_no']);
        echo '</div><div class="hz-rx-f hz-mh-f"><label>Parents still together?</label>';
        $mh_seg('enrolment', 'parents_together', $mh['yes_no']);
        echo '</div><div class="hz-rx-f hz-mh-f"><label>Has siblings?</label>';
        $mh_seg('enrolment', 'has_siblings', $mh['yes_no']);
        echo '</div>';
        $mh_dep('enrolment.has_siblings=1', function () use ($mh_text) { $mh_text('enrolment', 'siblings_count', 'How many siblings?', 'count', 1); });
        ?>
        <h3 class="hz-mh-h">Relatives</h3>
        <div id="mhRelatives"></div>
    </div>

    <div class="hz-rx hz-mh-card" id="mhScreen">
        <div class="hz-cs-head"><div>
            <div class="hz-cs-title">HIV detail</div>
            <div class="hz-cs-sub">Uses the existing HIV screening. Shown when that answer is Positif.</div>
        </div></div>
        <div id="mhHiv" data-mh-hiv="1" hidden>
            <div class="hz-rx-f hz-mh-f"><label>HIV detail</label><?php $mh_seg('visit', 'hiv_detail', $mh['hiv_detail']); ?></div>
            <div class="hz-rx-f hz-mh-f"><label>TPT received?</label><?php $mh_seg('visit', 'tpt', $mh['yes_no']); ?></div>
            <?php $mh_dep('visit.tpt=1', function () use ($mh_text) { $mh_text('visit', 'tpt_year', 'TPT year', 'year', 1); }); ?>
        </div>
    </div>

    <div class="hz-rx hz-mh-card" id="mhMse">
        <div class="hz-cs-head"><div>
            <div class="hz-cs-title">Mental state examination</div>
            <div class="hz-cs-sub">One answer per item. Specify only when the answer is Other.</div>
        </div></div>
        <?php foreach ($mh['mse'] as $item): ?>
        <div class="hz-rx-f hz-mh-f" data-mh-mse="<?= htmlspecialchars($item['code']) ?>">
            <label><?= htmlspecialchars($item['label']) ?></label>
            <div class="hz-seg hz-mh-seg" role="radiogroup">
                <?php foreach ($item['options'] as $opt): ?>
                <label class="hz-seg-opt"><input type="radio" name="mh_mse_<?= htmlspecialchars($item['code']) ?>" value="<?= htmlspecialchars($opt['code']) ?>" data-mh-store="mse" data-mh-item="<?= htmlspecialchars($item['code']) ?>" data-mh-field="response"><b><?= htmlspecialchars($opt['label']) ?></b></label>
                <?php endforeach; ?>
            </div>
            <div class="hz-mh-dep" data-mh-specify="<?= htmlspecialchars($item['code']) ?>" hidden>
                <label for="mh_mse_spec_<?= htmlspecialchars($item['code']) ?>">Specify</label>
                <input type="text" class="form-control" id="mh_mse_spec_<?= htmlspecialchars($item['code']) ?>" data-mh-store="mse" data-mh-item="<?= htmlspecialchars($item['code']) ?>" data-mh-field="specify">
            </div>
            <span class="hz-mh-state" aria-live="polite"></span>
        </div>
        <?php endforeach; ?>
        <div class="hz-rx-f hz-mh-f"><label for="mh_visit_classification">Diagnostic classification <small>in addition to the visit diagnosis</small></label>
            <select id="mh_visit_classification" class="form-control" data-mh-store="visit" data-mh-field="classification">
                <option value=""></option>
                <?php foreach ($mh['classification'] as $mhCode => $label): ?>
                <option value="<?= (int) $mhCode ?>"><?= htmlspecialchars($label) ?></option>
                <?php endforeach; ?>
            </select>
            <span class="hz-mh-state" aria-live="polite"></span>
        </div>
    </div>

    <div class="hz-rx hz-mh-card" id="mhPhq">
        <div class="hz-cs-head"><div>
            <div class="hz-cs-title">PHQ-9</div>
            <div class="hz-cs-sub">Over the last 2 weeks. The total is calculated here, not typed. <?= htmlspecialchars($mh['rules']['citation']) ?>.</div>
        </div></div>
        <p class="hz-mh-note" id="mhPhqNeed" hidden>PHQ-9 is required when the classification is Major Depressive Disorder.</p>
        <div class="hz-mh-flag" id="mhFlag" hidden></div>
        <?php foreach ($mh['phq9'] as $q): ?>
        <div class="hz-rx-f hz-mh-f">
            <label><?= (int) $q['no'] ?>. <?= htmlspecialchars($q['text']) ?></label>
            <div class="hz-seg hz-mh-seg" role="radiogroup">
                <?php foreach ($mh['phq_score'] as $mhCode => $label): ?>
                <label class="hz-seg-opt"><input type="radio" name="mh_phq_<?= (int) $q['no'] ?>" value="<?= (int) $mhCode ?>" data-mh-store="phq" data-mh-item="<?= (int) $q['no'] ?>" data-mh-field="score"><b><?= (int) $mhCode ?></b><span><?= htmlspecialchars($label) ?></span></label>
                <?php endforeach; ?>
            </div>
            <span class="hz-mh-state" aria-live="polite"></span>
        </div>
        <?php endforeach; ?>
        <div class="hz-rx-f hz-mh-f"><label>If you checked any problems, how difficult have they made it for you to do your work, take care of things at home, or get along with other people?</label>
            <?php $mh_seg('phq', 'difficulty', $mh['phq_difficulty']); ?>
        </div>
        <div class="hz-mh-result" id="mhPhqResult" aria-live="polite">No total yet. All nine answers are needed.</div>
    </div>

    <div class="hz-rx hz-mh-card" id="mhFollow">
        <div class="hz-cs-head"><div>
            <div class="hz-cs-title">Treatment and follow-up</div>
            <div class="hz-cs-sub">The next appointment is kept on this programme. It is not written to the general appointment book.</div>
        </div></div>
        <div class="hz-rx-f hz-mh-f"><label>Treatment type</label><?php $mh_seg('visit', 'treatment_type', $mh['treatment_type']); ?></div>
        <?php
        $mh_text('visit', 'treatment_action', 'Treatment / action taken');
        $mh_text('visit', 'education', 'Education');
        echo '<div class="hz-rx-f hz-mh-f"><label>Programmed visit?</label>';
        $mh_seg('visit', 'programmed_visit', $mh['yes_no']);
        echo '</div>';
        $mh_dep('visit.programmed_visit=2', function () use ($mh_text) { $mh_text('visit', 'missed_rdv_date', 'When was the appointment?', 'YYYY-MM-DD', 1); });
        $mh_text('visit', 'session_observations', 'Session observations', 'Required on a return visit');
        $mh_text('visit', 'treatment_provided', 'Treatment provided');
        $mh_text('visit', 'next_rdv', 'Next appointment', 'YYYY-MM-DD, after this visit', 1);
        ?>
    </div>

    <div class="hz-rx hz-mh-card" id="mhDischarge">
        <div class="hz-cs-head"><div>
            <div class="hz-cs-title">Programme discharge</div>
            <div class="hz-cs-sub">Closes the episode. Today's visit outcome is left as it is.</div>
        </div></div>
        <div id="mhDischargeForm">
            <div class="hz-rx-f hz-mh-f"><label for="mhDischargeStatus">Discharge status</label>
                <select id="mhDischargeStatus" class="form-control">
                    <option value=""></option>
                    <?php foreach ($mh['discharge_status'] as $mhCode => $label): ?>
                    <option value="<?= (int) $mhCode ?>"><?= htmlspecialchars($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="hz-rx-f hz-mh-f"><label for="mhDischargeDate">Discharge date</label><input type="date" id="mhDischargeDate" class="form-control"></div>
            <div class="hz-rx-f hz-mh-f"><label for="mhDischargeService">Discharging service</label><input type="text" id="mhDischargeService" class="form-control"></div>
            <div class="hz-rx-f hz-mh-f" id="mhAutopsyRow" hidden><label>Autopsy</label><?php $mh_seg('discharge', 'autopsy', $mh['yes_no']); ?></div>
            <div class="hz-rx-f hz-mh-f" id="mhAbandonRow" hidden><label for="mhAbandonReason">Reason for abandonment</label><textarea id="mhAbandonReason" class="form-control" rows="2"></textarea></div>
            <div class="hz-rx-f hz-mh-f"><label for="mhClinicalSummary">Clinical summary</label><textarea id="mhClinicalSummary" class="form-control" rows="3"></textarea></div>
            <button type="button" class="hz-btn hz-btn-primary" id="mhDischargeGo">Discharge from the programme</button>
            <div id="mhDischargeAsk" class="hz-mh-confirm" hidden>
                <p>Discharge this episode? The visit outcome for today will not be changed.</p>
                <button type="button" class="hz-btn hz-btn-primary" id="mhDischargeYes">Confirm discharge</button>
                <button type="button" class="hz-btn" id="mhDischargeNo">Cancel</button>
            </div>
            <span class="hz-mh-state" id="mhDischargeState" aria-live="polite"></span>
        </div>
        <div id="mhDischargeDone" class="hz-mh-summary" hidden></div>
    </div>
</div>
