<?php
// newborn-hearts.php — STAGING copy of newborn.php (Newborn details sub-tab of the
// Maternity record). On promotion this replaces labour-guide/newborn.php.
// Restyled 25 Sep 2026 (UI only). Same data-field names, endpoints and behaviours:
//   - Newborns: list + modal -> app/api/maternity/newborn.php (MVC, Phase 3)
//   - Disability screen: one modal per baby -> app/api/maternity/newborn_disability.php
//   - Delivery team: inline rows -> save-provider-data.php
//   - Syphilis & HIV: page autosave -> maternity row
//   - 6 Oct 2026: the postpartum/postnatal checks and the going-home questions moved to
//     postpartum-hearts.php ("After birth" sub-tab) so this tab is only about the birth.
// Fixes on the way (UI/JS only):
//   - modal fields no longer carry .autosave (they were also posting `names`, `sex`,
//     `height`, `weight`... to the maternity row: "Invalid field" errors on every blur);
//   - Date & time of delivery is now required in the form (the column is NOT NULL: a
//     blank one used to give a raw DB error);
//   - the "Specify" family-planning list read back by label while saving by code, so a
//     saved choice never re-lit; it now uses the same codes as the Hospitalization list
//     (Phase 2, 28 Sep: this one now writes its own column `fp_method_received`, migration 008);
//   - the dead static Table3 rows (replaced by JS on load anyway) are gone;
//   - one hidden patient id (#nb_patient_id) instead of two duplicate #patient_id.
// Phase 3, 6 Oct 2026 (migration 040):
//   - the four flat endpoints (fetch_newborns / get-newborn / save_newborn / delete_newborn)
//     are replaced by app/api/maternity/newborn.php — one allow-list, one controller;
//   - new fields: cord cut time, BCG, Polio, Hepatitis B, eye care (newborn_details) and
//     "HBV vaccine for the child within 24 h" (maternity, mother-level like its siblings);
//   - new per-baby disability screen (newborn_disability), the block eBuzima has and
//     Medisoft had nothing for. 1 = Yes · 2 = No · 3 = not assessed; the question carries
//     the meaning, so nothing here infers normality.
// Phase 4, 6 Oct 2026 (migration 050): the two check tables gain what eBuzima counsels on —
//   vaginal bleeding + uterine height/tone and 7 counselling chips per postpartum check,
//   breastfeeding + 7 counselling chips per postnatal check. Chips store 1 = counselled.
//   Only the date is required now (the old endpoints refused a check with any blank).
error_reporting(1 | 0);
ini_set('display_errors', '1');
$db = (new Database())->connect();

$labor = $db->prepare("SELECT * FROM maternity WHERE patient_id = :pid ORDER BY id DESC LIMIT 1");
$labor->execute([':pid' => $patient_id]);
$labor = $labor->fetch(PDO::FETCH_ASSOC) ?: [];
$stmt = $db->prepare("SELECT beneficiary, chef FROM patients WHERE patient_id = :pid");
$stmt->execute([':pid' => $patient_id]);
$patient = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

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

// Disability screen helpers. Every item is the same three-way question, so the markup is
// generated rather than repeated 27 times. 1 = Yes · 2 = No · 3 = not assessed.
$dyn = function ($field, $label) {
    return '<div class="anc-f"><label class="form-label" for="dis_' . $field . '">' . $label . '</label>'
        . '<select id="dis_' . $field . '" class="form-control" data-field="' . $field . '">'
        . '<option value="">Select</option><option value="1">Yes</option>'
        . '<option value="2">No</option><option value="3">Not assessed</option></select></div>';
};
$dtxt = function ($field, $label, $ph = '') {
    return '<div class="anc-f anc-span-all"><label class="form-label" for="dis_' . $field . '">' . $label . '</label>'
        . '<input type="text" id="dis_' . $field . '" class="form-control" data-field="' . $field . '"'
        . ($ph ? ' placeholder="' . $ph . '"' : '') . '></div>';
};
?>
<div class="mat-form" id="newbornTab">
    <input type="hidden" id="nb_patient_id" value="<?= htmlspecialchars($patient_id ?? '') ?>">

    <div class="card mb-3">
        <div class="card-header d-flex align-items-center justify-content-between">
            <span>Newborn details</span>
            <span class="mat-save-state"><small>questions save automatically · lists save per row</small></span>
        </div>
        <div class="card-body">

            <!-- 1. newborns -->
            <div class="anc-grp">
                <div class="anc-grp-h">Newborns
                    <button type="button" id="showNewbornFormBtn" class="btn btn-sm btn-primary mat-add"><i class="fas fa-plus"></i> Add newborn</button>
                </div>
                <table id="newbornTable" class="table table-sm mat-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Delivered</th>
                            <th>Name</th>
                            <th>Sex</th>
                            <th>State</th>
                            <th>Weight (g)</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>

            <!-- 2. delivery team -->
            <div class="anc-grp">
                <div class="anc-grp-h">Delivery team <span class="anc-grp-hint">who attended the birth</span>
                    <button type="button" id="addProviderBtn" class="btn btn-sm btn-primary mat-add add-row-btn"><i class="fas fa-plus"></i> Add person</button>
                </div>
                <table id="providerTable" class="table table-sm mat-table mat-inline">
                    <thead>
                        <tr>
                            <th style="width:56px;">No.</th>
                            <th>Name</th>
                            <th>Title / role</th>
                            <th style="width:120px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>

            <!-- 3. syphilis & HIV -->
            <div class="anc-grp">
                <div class="anc-grp-h">Syphilis &amp; HIV in labour</div>
                <div class="anc-grid anc-grid--q">
                    <div class="anc-f">
                        <label class="form-label" for="rpr_result">RPR (syphilis) result</label>
                        <select class="form-control autosave" id="rpr_result" data-field="rpr_result" name="rpr_result" onchange="toggleRprExtraFields()">
                            <option value="">-- Select --</option>
                            <option value="1" <?= $nsel('rpr_result', '1') ?>>Negative</option>
                            <option value="2" <?= $nsel('rpr_result', '2') ?>>Positive</option>
                            <option value="3" <?= $nsel('rpr_result', '3') ?>>Not done</option>
                        </select>
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="hiv_testing">HIV test during labour</label>
                        <select class="form-control autosave" id="hiv_testing" data-field="hiv_testing" name="hiv_testing" onchange="toggleHivExtraFields()">
                            <option value="">-- Select --</option>
                            <option value="1" <?= $nsel('hiv_testing', '1') ?>>Negative</option>
                            <option value="2" <?= $nsel('hiv_testing', '2') ?>>Positive</option>
                        </select>
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="child_hbv_vaccine_24h">HBV vaccine for the child within 24 h?</label>
                        <select class="form-control autosave" id="child_hbv_vaccine_24h" data-field="child_hbv_vaccine_24h" name="child_hbv_vaccine_24h">
                            <option value="">-- Select --</option>
                            <option value="1" <?= $nsel('child_hbv_vaccine_24h', '1') ?>>Yes</option>
                            <option value="2" <?= $nsel('child_hbv_vaccine_24h', '2') ?>>No</option>
                        </select>
                    </div>
                    <div id="rprExtraFields" class="anc-f anc-branch anc-span-all" style="display:<?= ($labor['rpr_result'] ?? '') == '2' ? '' : 'none' ?>;">
                        <div class="anc-grp-h full">RPR positive — treatment</div>
                        <div class="anc-grid anc-grid--q">
                            <div class="anc-f">
                                <label class="form-label">Mother's TRACnet number</label>
                                <input type="text" class="form-control autosave" data-field="mothers_tracnet" name="mothers_tracnet" value="<?= htmlspecialchars($labor['mothers_tracnet'] ?? '') ?>">
                            </div>
                            <div class="anc-f">
                                <label class="form-label" for="arv_initiated_during_labor">ARV started during labour?</label>
                                <select id="arv_initiated_during_labor" class="form-control autosave" data-field="arv_initiated_during_labor" name="arv_initiated_during_labor">
                                    <option value="">-- Select --</option>
                                    <option value="1" <?= $nsel('arv_initiated_during_labor', '1') ?>>Yes</option>
                                    <option value="2" <?= $nsel('arv_initiated_during_labor', '2') ?>>No</option>
                                </select>
                            </div>
                            <div class="anc-f">
                                <?php // Phase 6: eBuzima asks Yes/No here. The column stays VARCHAR; an older free-text value is kept as its own option so nothing is lost.
                                      $tdf = trim((string) ($labor['tdf_abc_3tc_dtg'] ?? '')); $tdfKnown = in_array($tdf, ['', 'yes', 'no'], true); ?>
                                <label class="form-label" for="tdf_abc_3tc_dtg">TDF/ABC + 3TC/DTG single dose given?</label>
                                <select id="tdf_abc_3tc_dtg" class="form-control autosave" data-field="tdf_abc_3tc_dtg" name="tdf_abc_3tc_dtg">
                                    <option value="">-- Select --</option>
                                    <option value="yes" <?= $nsel('tdf_abc_3tc_dtg', 'yes') ?>>Yes</option>
                                    <option value="no" <?= $nsel('tdf_abc_3tc_dtg', 'no') ?>>No</option>
                                    <?php if (!$tdfKnown): ?><option value="<?= htmlspecialchars($tdf) ?>" selected><?= htmlspecialchars($tdf) ?> (earlier entry)</option><?php endif; ?>
                                </select>
                            </div>
                            <div class="anc-f">
                                <label class="form-label">ARV start date</label>
                                <input type="date" class="form-control autosave" data-field="arv_initiation_date" name="arv_initiation_date" value="<?= htmlspecialchars($labor['arv_initiation_date'] ?? '') ?>">
                            </div>
                        </div>
                    </div>
                    <div id="hivExtraFields" class="anc-f anc-branch anc-span-all" style="display:<?= ($labor['hiv_testing'] ?? '') == '2' ? '' : 'none' ?>;">
                        <div class="anc-grp-h full">HIV positive — prophylaxis &amp; follow-up</div>
                        <div class="anc-grid anc-grid--q">
                            <div class="anc-f">
                                <?php // Phase 6: eBuzima records the DATE the syrup was started. Column stays VARCHAR; an older free-text value is shown as text so it can be read and replaced.
                                      $azt = trim((string) ($labor['azt_nvp_syrup'] ?? '')); $aztIsDate = $azt === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $azt); ?>
                                <label class="form-label" for="azt_nvp_syrup">AZT + NVP syrup for the baby — started on</label>
                                <?php if ($aztIsDate): ?>
                                <input type="date" id="azt_nvp_syrup" class="form-control autosave" data-field="azt_nvp_syrup" name="azt_nvp_syrup" value="<?= htmlspecialchars($azt) ?>">
                                <?php else: ?>
                                <input type="text" id="azt_nvp_syrup" class="form-control autosave" data-field="azt_nvp_syrup" name="azt_nvp_syrup" value="<?= htmlspecialchars($azt) ?>" placeholder="YYYY-MM-DD">
                                <div class="anc-field-note">Earlier free-text entry — replace with the start date (YYYY-MM-DD).</div>
                                <?php endif; ?>
                            </div>
                            <div class="anc-f">
                                <label class="form-label" for="service_follow_up_notified">Follow-up service notified?</label>
                                <select id="service_follow_up_notified" class="form-control autosave" data-field="service_follow_up_notified" name="service_follow_up_notified">
                                    <option value="">-- Select --</option>
                                    <option value="1" <?= $nsel('service_follow_up_notified', '1') ?>>Yes</option>
                                    <option value="2" <?= $nsel('service_follow_up_notified', '2') ?>>No</option>
                                </select>
                            </div>
                            <div class="anc-f">
                                <label class="form-label">Place of postnatal follow-up</label>
                                <input type="text" class="form-control autosave" data-field="place_postnatal_follow_up" name="place_postnatal_follow_up" value="<?= htmlspecialchars($labor['place_postnatal_follow_up'] ?? '') ?>" placeholder="Health centre / hospital">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- ================= Newborn modal ================= -->
    <div class="modal fade mat-modal" id="newbornModal" tabindex="-1" aria-labelledby="newbornModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content anc-card mat-form">
                <form id="newbornForm" novalidate>
                    <div class="modal-header">
                        <h5 class="modal-title" id="newbornModalLabel">Newborn</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="anc-grp">
                            <div class="anc-grp-h">Parents</div>
                            <div class="anc-grid anc-grid--q">
                                <div class="anc-f">
                                    <label for="patient_name" class="form-label">Mother's names</label>
                                    <input type="text" id="patient_name" class="form-control" data-field="patient_name" value="<?= htmlspecialchars($patient['beneficiary'] ?? '') ?>">
                                </div>
                                <div class="anc-f">
                                    <label for="father_name" class="form-label">Father's names</label>
                                    <input type="text" id="father_name" class="form-control" data-field="father_name" value="<?= htmlspecialchars($patient['chef'] ?? '') ?>">
                                </div>
                            </div>
                        </div>

                        <div class="anc-grp">
                            <div class="anc-grp-h">Birth</div>
                            <div class="anc-grid anc-grid--q">
                                <div class="anc-f">
                                    <label for="date_time_delivery" class="form-label">Date &amp; time of delivery <span class="text-danger">*</span></label>
                                    <input type="datetime-local" id="date_time_delivery" class="form-control" data-field="date_time_delivery" required>
                                </div>
                                <div class="anc-f">
                                    <label for="cord_cut_time" class="form-label">Cord clamped / cut at</label>
                                    <input type="datetime-local" id="cord_cut_time" class="form-control" data-field="cord_cut_time">
                                </div>
                                <div class="anc-f">
                                    <label for="names" class="form-label">Newborn name(s)</label>
                                    <input type="text" id="names" class="form-control" data-field="names" placeholder="Baby of …">
                                </div>
                                <div class="anc-f">
                                    <label for="sex" class="form-label">Sex</label>
                                    <select id="sex" class="form-control" data-field="sex">
                                        <option value="">Select</option>
                                        <option value="1">Female</option>
                                        <option value="2">Male</option>
                                    </select>
                                </div>
                                <div class="anc-f">
                                    <label for="nb_state" class="form-label">State of newborn</label>
                                    <select id="nb_state" class="form-control" data-field="state_newborn">
                                        <option value="">Select</option>
                                        <option value="1">Alive</option>
                                        <option value="2">Stillborn</option>
                                    </select>
                                </div>
                                <div id="conditionAtBirthContainer" class="anc-f anc-branch" style="display:none;">
                                    <label for="condition_at_birth" class="form-label">Condition at birth <span class="text-danger">*</span></label>
                                    <select id="condition_at_birth" class="form-control" data-field="condition_birth">
                                        <option value="">Select</option>
                                        <option value="1">Fresh</option>
                                        <option value="2">Macerated</option>
                                    </select>
                                </div>
                                <div id="deathWithin30MinContainer" class="anc-f anc-branch" style="display:none;">
                                    <label for="death_within_30min" class="form-label">Death within 30 min? <span class="text-danger">*</span></label>
                                    <select id="death_within_30min" class="form-control" data-field="death_within_30">
                                        <option value="">Select</option>
                                        <option value="1">Yes</option>
                                        <option value="2">No</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="anc-grp">
                            <div class="anc-grp-h">Apgar score <span class="anc-grp-hint">0–10</span></div>
                            <div class="anc-grid cols-narrow">
                                <div class="anc-f"><label for="apgar_1" class="form-label">At 1 min</label><input type="number" min="0" max="10" id="apgar_1" class="form-control" data-field="apgar_1" placeholder="0–10"></div>
                                <div class="anc-f"><label for="apgar_5" class="form-label">At 5 min</label><input type="number" min="0" max="10" id="apgar_5" class="form-control" data-field="apgar_5" placeholder="0–10"></div>
                                <div class="anc-f"><label for="apgar_10" class="form-label">At 10 min</label><input type="number" min="0" max="10" id="apgar_10" class="form-control" data-field="apgar_10" placeholder="0–10"></div>
                            </div>
                        </div>

                        <div class="anc-grp">
                            <div class="anc-grp-h">At birth</div>
                            <div class="anc-grid anc-grid--q">
                                <div class="anc-f">
                                    <label class="form-label" for="cry_birth">Cried at birth?</label>
                                    <select id="cry_birth" class="form-control" data-field="cry_birth"><option value="">Select</option><option value="1">Yes</option><option value="2">No</option></select>
                                </div>
                                <div class="anc-f">
                                    <label class="form-label" for="resuscitation_action">Resuscitation needed?</label>
                                    <select id="resuscitation_action" class="form-control" data-field="resuscitation_action"><option value="">Select</option><option value="1">Yes</option><option value="2">No</option></select>
                                </div>
                                <div class="anc-f">
                                    <label class="form-label" for="resuscitation_cry_5">Cried after 5 min of resuscitation?</label>
                                    <select id="resuscitation_cry_5" class="form-control" data-field="resuscitation_cry_5"><option value="">Select</option><option value="1">Yes</option><option value="2">No</option></select>
                                </div>
                                <div class="anc-f">
                                    <label class="form-label" for="skin_after_birth">Skin-to-skin after birth?</label>
                                    <select id="skin_after_birth" class="form-control" data-field="skin_after_birth"><option value="">Select</option><option value="1">Yes</option><option value="2">No</option></select>
                                </div>
                            </div>
                        </div>

                        <div class="anc-grp">
                            <div class="anc-grp-h">Measurements</div>
                            <div class="anc-grid cols-narrow">
                                <div class="anc-f">
                                    <label for="weight" class="form-label">Weight (g)</label>
                                    <input type="number" id="weight" class="form-control" data-field="weight" placeholder="2500–4000" />
                                    <div id="weightHelp" class="anc-field-note">Typical: 2500–4000 g</div>
                                </div>
                                <div class="anc-f">
                                    <label for="height" class="form-label">Length (cm)</label>
                                    <input type="number" id="height" class="form-control" data-field="height" placeholder="45–55" />
                                    <div id="heightHelp" class="anc-field-note">Typical: 45–55 cm</div>
                                </div>
                                <div class="anc-f">
                                    <label for="head_circumference" class="form-label">Head circumference (cm)</label>
                                    <input type="text" inputmode="decimal" id="head_circumference" class="form-control" data-field="head_circumference" placeholder="cm">
                                </div>
                            </div>
                        </div>

                        <div class="anc-grp">
                            <div class="anc-grp-h">Examination &amp; care</div>
                            <div class="anc-grid anc-grid--q">
                                <div class="anc-f">
                                    <label for="congenital_malformations" class="form-label">Congenital malformation?</label>
                                    <select id="congenital_malformations" class="form-control" data-field="congenital_malformation"><option value="">Select</option><option value="1">Yes</option><option value="2">No</option></select>
                                </div>
                                <div id="congenitalSpecifyContainer" class="anc-f anc-branch" style="display:none;">
                                    <label for="congenital_specify" class="form-label">Which malformation? <span class="text-danger">*</span></label>
                                    <input type="text" id="congenital_specify" class="form-control" data-field="specification_malformation">
                                </div>
                                <div class="anc-f">
                                    <label for="cleft_palate" class="form-label">Cleft palate?</label>
                                    <select id="cleft_palate" class="form-control" data-field="cleft_palate"><option value="">Select</option><option value="1">Yes</option><option value="2">No</option></select>
                                </div>
                                <div class="anc-f">
                                    <label for="breast_fed_1hour" class="form-label">Breastfed within 1 hour?</label>
                                    <select id="breast_fed_1hour" class="form-control" data-field="breast_fed_1hour"><option value="">Select</option><option value="1">Yes</option><option value="2">No</option></select>
                                </div>
                                <div class="anc-f">
                                    <label for="vit_k_delivery" class="form-label">Vitamin K given?</label>
                                    <select id="vit_k_delivery" class="form-control" data-field="vit_k_delivery"><option value="">Select</option><option value="1">Yes</option><option value="2">No</option></select>
                                </div>
                                <div class="anc-f">
                                    <label for="observation_24" class="form-label">Observed for 24 hours?</label>
                                    <select id="observation_24" class="form-control" data-field="observation_24"><option value="">Select</option><option value="1">Yes</option><option value="2">No</option></select>
                                </div>
                                <div class="anc-f anc-span-all">
                                    <label for="outcome_newborn" class="form-label">Outcome of newborn</label>
                                    <input type="text" id="outcome_newborn" class="form-control" data-field="outcome_newborn" placeholder="e.g. discharged well, referred, died">
                                </div>
                            </div>
                        </div>

                        <div class="anc-grp" id="nbDosesGrp">
                            <div class="anc-grp-h">Birth doses &amp; eye care <span class="anc-grp-hint">given before the baby leaves</span></div>
                            <div class="anc-grid anc-grid--q">
                                <div class="anc-f">
                                    <label class="form-label" for="bcg">BCG given?</label>
                                    <select id="bcg" class="form-control" data-field="bcg"><option value="">Select</option><option value="1">Yes</option><option value="2">No</option><option value="3">Not available</option></select>
                                </div>
                                <div class="anc-f">
                                    <label class="form-label" for="polio">Polio (birth dose) given?</label>
                                    <select id="polio" class="form-control" data-field="polio"><option value="">Select</option><option value="1">Yes</option><option value="2">No</option><option value="3">Not available</option></select>
                                </div>
                                <div class="anc-f">
                                    <label class="form-label" for="hep_b">Hepatitis B (birth dose) given?</label>
                                    <select id="hep_b" class="form-control" data-field="hep_b"><option value="">Select</option><option value="1">Yes</option><option value="2">No</option><option value="3">Not available</option></select>
                                </div>
                                <div class="anc-f">
                                    <label class="form-label" for="eye_care">Eye care (tetracycline) given?</label>
                                    <select id="eye_care" class="form-control" data-field="eye_care"><option value="">Select</option><option value="1">Yes</option><option value="2">No</option><option value="3">Not available</option></select>
                                </div>
                            </div>
                            <div class="mat-hint" id="nbDosesHint" style="display:none;">A stillborn baby is not breastfed and gets no birth dose or eye prophylaxis — these are left blank.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Save newborn</button>
                    </div>
                </form>
            </div>
        </div>
    </div>


    <!-- ================= Disability screen — one per baby (Phase 3, newborn_disability) ================= -->
    <div class="modal fade mat-modal" id="disModal" tabindex="-1" aria-labelledby="disModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content anc-card mat-form">
                <form id="disForm" novalidate>
                    <div class="modal-header">
                        <h5 class="modal-title" id="disModalLabel">Disability screen</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" data-field="newborn_id" id="dis_newborn_id">
                        <div class="mat-kv-strip" id="disBabyStrip"></div>
                        <div class="mat-hint">Each question is answered as asked: <strong>Yes</strong>, <strong>No</strong> or <strong>Not assessed</strong>. "Not assessed" is not "normal".</div>

                        <div class="anc-grp">
                            <div class="anc-grp-h">This screen</div>
                            <div class="anc-grid anc-grid--q">
                                <div class="anc-f">
                                    <label class="form-label" for="dis_screen_date">Screened on</label>
                                    <input type="datetime-local" id="dis_screen_date" class="form-control" data-field="screen_date">
                                </div>
                                <div class="anc-f">
                                    <label class="form-label" for="dis_place_of_birth">Place of birth</label>
                                    <select id="dis_place_of_birth" class="form-control" data-field="place_of_birth">
                                        <option value="">Select</option>
                                        <option value="1">Home</option>
                                        <option value="2">Health facility</option>
                                        <option value="3">District hospital</option>
                                        <option value="4">Referral hospital</option>
                                    </select>
                                </div>
                                <div class="anc-f">
                                    <label class="form-label" for="dis_preterm_weeks">Gestation at birth (weeks)</label>
                                    <input type="text" inputmode="decimal" id="dis_preterm_weeks" class="form-control" data-field="preterm_weeks" placeholder="weeks">
                                </div>
                                <?= $dyn('birth_weight_under_1500', 'Birth weight under 1500 g?') ?>
                            </div>
                        </div>

                        <div class="anc-grp">
                            <div class="anc-grp-h">Eyes</div>
                            <div class="anc-grid anc-grid--q">
                                <?= $dyn('eye_cataract', 'Cataract (white pupil)?') ?>
                                <?= $dyn('eye_corneal_opacity', 'Corneal opacity?') ?>
                                <?= $dyn('eye_squint', 'Squint?') ?>
                                <?= $dyn('eye_nystagmus', 'Nystagmus?') ?>
                                <?= $dyn('eye_other', 'Any other eye finding?') ?>
                                <?= $dtxt('eyes_comment', 'Eyes — comment') ?>
                            </div>
                        </div>

                        <div class="anc-grp">
                            <div class="anc-grp-h">Hearing &amp; head</div>
                            <div class="anc-grid anc-grid--q">
                                <?= $dyn('hearing_response', 'Responds to sound?') ?>
                                <div class="anc-f">
                                    <label class="form-label" for="dis_head_size">Head size</label>
                                    <select id="dis_head_size" class="form-control" data-field="head_size">
                                        <option value="">Select</option>
                                        <option value="1">Normal</option>
                                        <option value="2">Microcephaly</option>
                                        <option value="3">Macrocephaly</option>
                                    </select>
                                </div>
                                <?= $dtxt('hearing_comment', 'Hearing — comment') ?>
                                <?= $dtxt('head_comment', 'Head — comment') ?>
                            </div>
                        </div>

                        <div class="anc-grp">
                            <div class="anc-grp-h">Limbs</div>
                            <div class="anc-grid anc-grid--q">
                                <?= $dyn('limb_upper', 'Upper limb abnormality?') ?>
                                <?= $dyn('limb_lower', 'Lower limb abnormality?') ?>
                                <?= $dyn('polydactyly', 'Extra digits (polydactyly)?') ?>
                                <?= $dyn('club_foot', 'Club foot?') ?>
                                <?= $dtxt('limbs_comment', 'Limbs — comment') ?>
                            </div>
                        </div>

                        <div class="anc-grp">
                            <div class="anc-grp-h">Spine</div>
                            <div class="anc-grid anc-grid--q">
                                <?= $dyn('spina_bifida', 'Spina bifida?') ?>
                                <?= $dyn('meningocele', 'Meningocele?') ?>
                                <?= $dyn('sacral_dimple', 'Sacral dimple?') ?>
                                <?= $dyn('scoliosis', 'Scoliosis?') ?>
                                <?= $dtxt('spine_comment', 'Spine — comment') ?>
                            </div>
                        </div>

                        <div class="anc-grp">
                            <div class="anc-grp-h">Face, mouth &amp; feeding</div>
                            <div class="anc-grid anc-grid--q">
                                <?= $dyn('cleft_lip', 'Cleft lip?') ?>
                                <?= $dyn('cleft_palate', 'Cleft palate?') ?>
                                <?= $dyn('micrognathia', 'Small jaw (micrognathia)?') ?>
                                <?= $dyn('swallowing_difficulty', 'Difficulty swallowing?') ?>
                                <?= $dtxt('face_comment', 'Face &amp; mouth — comment') ?>
                                <?= $dtxt('swallowing_comment', 'Swallowing — comment') ?>
                            </div>
                        </div>

                        <div class="anc-grp">
                            <div class="anc-grp-h">Reflexes <span class="anc-grp-hint">present?</span></div>
                            <div class="anc-grid anc-grid--q">
                                <?= $dyn('reflex_moro', 'Moro reflex present?') ?>
                                <?= $dyn('reflex_suck', 'Suck reflex present?') ?>
                                <?= $dyn('reflex_grasp', 'Grasp reflex present?') ?>
                                <?= $dyn('reflex_rooting', 'Rooting reflex present?') ?>
                                <?= $dtxt('reflexes_comment', 'Reflexes — comment') ?>
                            </div>
                        </div>

                        <div class="anc-grp">
                            <div class="anc-grp-h">Other findings</div>
                            <div class="anc-grid anc-grid--q">
                                <?= $dyn('albinism', 'Albinism?') ?>
                                <?= $dyn('down_features', 'Features suggesting Down syndrome?') ?>
                                <?= $dyn('genital_abnormality', 'Genital abnormality?') ?>
                                <?= $dyn('other_abnormality', 'Any other abnormality?') ?>
                                <?= $dtxt('other_comment', 'Other — comment') ?>
                            </div>
                        </div>

                        <div class="anc-grp">
                            <div class="anc-grp-h">Conclusion</div>
                            <div class="anc-grid anc-grid--q">
                                <div class="anc-f">
                                    <label class="form-label" for="dis_conclusion">Conclusion of this screen</label>
                                    <select id="dis_conclusion" class="form-control" data-field="conclusion">
                                        <option value="">Select</option>
                                        <option value="1">Nothing abnormal found</option>
                                        <option value="2">Suspected — follow up here</option>
                                        <option value="3">Referred</option>
                                    </select>
                                </div>
                                <div class="anc-f anc-branch" id="disReferredContainer" style="display:none;">
                                    <label class="form-label" for="dis_referred_to">Referred to <span class="text-danger">*</span></label>
                                    <input type="text" id="dis_referred_to" class="form-control" data-field="referred_to" placeholder="Hospital / service">
                                </div>
                                <div class="anc-f anc-span-all">
                                    <label class="form-label" for="dis_notes">Notes</label>
                                    <textarea id="dis_notes" class="form-control" rows="3" data-field="notes"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Save disability screen</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ================= JS: newborns (Phase 3: app/api/maternity/newborn.php, MVC) ================= -->
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const tableBody = document.querySelector('#newbornTable tbody');
        const showFormBtn = document.getElementById('showNewbornFormBtn');
        const newbornForm = document.getElementById('newbornForm');
        const saveBtn = newbornForm.querySelector('button[type="submit"]');
        const newbornModalEl = document.getElementById('newbornModal');
        const modalTitle = document.getElementById('newbornModalLabel');
        const patientId = document.getElementById('nb_patient_id').value;
        const API = '../app/api/maternity/newborn.php';     // Phase 3: one model, one allow-list
        let editingId = null;
        const fields = () => newbornForm.querySelectorAll('[data-field]');

        const nbStateSelect = document.getElementById('nb_state');
        const conditionAtBirthContainer = document.getElementById('conditionAtBirthContainer');
        const conditionAtBirthSelect = document.getElementById('condition_at_birth');
        const deathWithin30Container = document.getElementById('deathWithin30MinContainer');
        const deathWithin30Select = document.getElementById('death_within_30min');
        const congenitalSelect = document.getElementById('congenital_malformations');
        const congenitalSpecifyContainer = document.getElementById('congenitalSpecifyContainer');
        const congenitalSpecifyInput = document.getElementById('congenital_specify');
        const deliveryInput = document.getElementById('date_time_delivery');

        function showWarning(el, message) {
            clearWarning(el);
            const div = document.createElement('div');
            div.className = 'inline-warning text-danger anc-field-note';
            div.textContent = message;
            el.closest('.anc-f').appendChild(div);
            el.classList.add('is-invalid');
        }
        function clearWarning(el) {
            const prev = el.closest('.anc-f')?.querySelector('.inline-warning');
            if (prev) prev.remove();
            el.classList.remove('is-invalid');
        }
        function clearAllWarnings() { fields().forEach(f => { if (f.type !== 'hidden') clearWarning(f); }); }

        async function loadNewbornList() {
            try {
                const data = await (await fetch(`${API}?patient_id=${patientId}`)).json();
                if (data.ok) renderNewbornTable(data.data || []);
                else console.error('Error loading list:', data.error);
            } catch (err) { console.error('Failed to load newborns:', err); }
        }
        function renderNewbornTable(rows) {
            tableBody.innerHTML = '';
            rows.forEach((r, i) => {
                const sex = r.sex == 1 ? 'Female' : r.sex == 2 ? 'Male' : '';
                const state = r.state_newborn == 1 ? 'Alive' : r.state_newborn == 2 ? 'Stillborn' : '';
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${i + 1}</td>
                    <td>${r.date_time_delivery ? r.date_time_delivery.replace('T', ' ') : ''}</td>
                    <td>${r.names || ''}</td>
                    <td>${sex}</td>
                    <td>${state}</td>
                    <td>${r.weight || ''}</td>
                    <td class="mat-row-actions">
                        <button type="button" class="btn btn-sm btn-light view-btn" data-id="${r.id}" title="View"><i class="fas fa-eye"></i></button>
                        <button type="button" class="btn btn-sm btn-light edit-btn" data-id="${r.id}" title="Edit"><i class="fas fa-edit"></i></button>
                        <button type="button" class="btn btn-sm btn-light dis-btn" data-id="${r.id}" data-name="${(r.names || '').replace(/"/g, '&quot;')}" data-weight="${r.weight || ''}" data-apgar="${[r.apgar_1, r.apgar_5, r.apgar_10].filter(v => v !== null && v !== '').join(' / ')}" title="Disability screen"><i class="fas fa-stethoscope"></i></button>
                        <a class="btn btn-sm btn-light text-success" href="../app/api/maternity/birth_certificate.php?id=${r.id}" target="_blank" title="Birth certificate"><i class="fas fa-certificate"></i></a>
                        <button type="button" class="btn btn-sm btn-light delete-btn text-danger" data-id="${r.id}" title="Delete"><i class="fas fa-trash"></i></button>
                    </td>`;
                tableBody.appendChild(tr);
            });
        }

        function openModal() { bootstrap.Modal.getOrCreateInstance(newbornModalEl).show(); }
        function fillForm(data, readOnly) {
            fields().forEach(f => { if (f.type !== 'hidden') { f.value = data[f.dataset.field] ?? ''; f.disabled = readOnly; } });
            saveBtn.style.display = readOnly ? 'none' : 'inline-block';
            modalTitle.textContent = readOnly ? 'Newborn (view)' : 'Edit newborn';
            toggleConditionalFields();
            clearAllWarnings();
            openModal();
        }

        showFormBtn.addEventListener('click', () => {
            newbornForm.reset();
            editingId = null;
            fields().forEach(f => f.disabled = false);
            saveBtn.style.display = 'inline-block';
            modalTitle.textContent = 'New newborn';
            toggleConditionalFields();
            clearAllWarnings();
            openModal();
        });

        tableBody.addEventListener('click', async (e) => {
            const btn = e.target.closest('button'); if (!btn) return;
            const id = btn.dataset.id;
            if (btn.classList.contains('view-btn') || btn.classList.contains('edit-btn')) {
                const readOnly = btn.classList.contains('view-btn');
                try {
                    const r = await (await fetch(`${API}?id=${id}`)).json();
                    if (r.ok && r.data) { editingId = readOnly ? null : r.data.id; fillForm(r.data, readOnly); }
                    else alert(r.error || 'Record not found');
                } catch (err) { console.error(err); alert('Error loading newborn record'); }
            }
            if (btn.classList.contains('delete-btn')) {
                if (!confirm('Delete this newborn record?')) return;
                try {
                    const data = await (await fetch(`${API}?action=delete`, {
                        method: 'POST', headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ patient_id: patientId, id })
                    })).json();
                    if (!data.ok) alert('Failed to delete: ' + (data.error || 'Unknown error'));
                    await loadNewbornList();   // reload either way: a failed delete may still have removed the row server-side
                } catch (err) { console.error('Delete failed:', err); alert('Error deleting record.'); }
            }
        });

        function toggleConditionalFields() {
            const still = nbStateSelect.value === '2';
            conditionAtBirthContainer.style.display = still ? '' : 'none';
            deathWithin30Container.style.display = still ? '' : 'none';
            if (!still) [conditionAtBirthSelect, deathWithin30Select].forEach(el => { el.value = ''; clearWarning(el); });
            // the model nulls breastfeeding and the three birth doses for a stillbirth —
            // say so here instead of letting the midwife fill fields that will not be kept
            const doses = document.getElementById('nbDosesGrp');
            const dosesHint = document.getElementById('nbDosesHint');
            ['bcg', 'polio', 'hep_b', 'eye_care', 'breast_fed_1hour'].forEach(id => {
                const el = document.getElementById(id); if (!el) return;
                el.closest('.anc-f').style.display = still ? 'none' : '';
                if (still) el.value = '';
            });
            if (dosesHint) dosesHint.style.display = still ? '' : 'none';
            const cong = congenitalSelect.value === '1';
            congenitalSpecifyContainer.style.display = cong ? '' : 'none';
            if (!cong) { congenitalSpecifyInput.value = ''; clearWarning(congenitalSpecifyInput); }
        }
        nbStateSelect.addEventListener('change', toggleConditionalFields);
        congenitalSelect.addEventListener('change', toggleConditionalFields);

        newbornForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            clearAllWarnings();
            let valid = true;
            if (!deliveryInput.value) { showWarning(deliveryInput, 'Date & time of delivery is required.'); valid = false; }
            if (nbStateSelect.value === '2') {
                if (!conditionAtBirthSelect.value) { showWarning(conditionAtBirthSelect, 'Condition at birth is required.'); valid = false; }
                if (!deathWithin30Select.value) { showWarning(deathWithin30Select, 'Death within 30 min is required.'); valid = false; }
            }
            if (congenitalSelect.value === '1' && !congenitalSpecifyInput.value.trim()) {
                showWarning(congenitalSpecifyInput, 'Please specify the malformation.'); valid = false;
            }
            if (!valid) { newbornForm.querySelector('.is-invalid')?.scrollIntoView({ block: 'center', behavior: 'smooth' }); return; }

            const data = {};
            fields().forEach(f => { data[f.dataset.field] = f.value || null; });
            const payload = { patient_id: patientId, data, ...(editingId && { id: editingId }) };
            saveBtn.disabled = true;
            try {
                const res = await fetch(API, {
                    method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload)
                });
                const result = await res.json();
                if (result.ok) {
                    bootstrap.Modal.getOrCreateInstance(newbornModalEl).hide();
                    newbornForm.reset();
                    editingId = null;
                    toggleConditionalFields();
                    await loadNewbornList();
                } else {
                    alert('Error saving newborn: ' + (result.error || 'Unknown'));
                }
            } catch (err) { console.error('Failed to save newborn:', err); alert('Failed to save newborn.'); }
            finally { saveBtn.disabled = false; }
        });

        toggleConditionalFields();
        loadNewbornList();

        // weight / length plausibility hints (same limits as before)
        document.addEventListener('blur', (e) => {
            const target = e.target;
            if (!target || (target.id !== 'height' && target.id !== 'weight')) return;
            const isHeight = target.id === 'height';
            const val = parseFloat(target.value);
            const help = document.getElementById(isHeight ? 'heightHelp' : 'weightHelp');
            if (!help) return;
            const reset = (t, cls) => { help.textContent = t; help.className = 'anc-field-note ' + cls; target.classList.remove('is-invalid', 'is-valid'); };
            if (!val) reset(isHeight ? 'Typical: 45–55 cm' : 'Typical: 2500–4000 g', '');
            else if (isHeight && (val < 30 || val > 65)) { reset(val < 30 ? 'Too low — check the unit (cm)' : 'Too high — check the length (cm)', 'text-danger'); target.classList.add('is-invalid'); }
            else if (!isHeight && (val < 1500 || val > 6000)) { reset(val < 1500 ? 'Too low — normal range 2500–4000 g' : 'Too high — check the unit (grams)', 'text-danger'); target.classList.add('is-invalid'); }
            else { reset(isHeight ? `${val} cm — normal range` : `${val} g — normal range`, 'text-success'); target.classList.add('is-valid'); }
        }, true);
    });
    </script>

    <!-- ================= JS: disability screen (app/api/maternity/newborn_disability.php) ================= -->
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const DIS_API = '../app/api/maternity/newborn_disability.php';
        const patientId = document.getElementById('nb_patient_id').value;
        const form = document.getElementById('disForm');
        const modalEl = document.getElementById('disModal');
        const title = document.getElementById('disModalLabel');
        const strip = document.getElementById('disBabyStrip');
        const saveBtn = form.querySelector('button[type="submit"]');
        const conclusion = document.getElementById('dis_conclusion');
        const referredBox = document.getElementById('disReferredContainer');
        const referred = document.getElementById('dis_referred_to');
        const fields = () => form.querySelectorAll('[data-field]');
        const esc = v => String(v ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
        const nowLocal = () => { const n = new Date(); return new Date(n.getTime() - n.getTimezoneOffset() * 60000).toISOString().slice(0, 16); };
        let editingId = null;

        function toggleReferred() {
            const ref = conclusion.value === '3';
            referredBox.style.display = ref ? '' : 'none';
            if (!ref) referred.value = '';
        }
        conclusion.addEventListener('change', toggleReferred);

        // Apgar and weight are shown, never retyped — they live in newborn_details.
        function kv(k, v) { return `<div class="mat-kv"><div class="mat-k">${k}</div><div class="mat-v${v ? '' : ' is-empty'}">${v ? esc(v) : '—'}</div></div>`; }

        document.querySelector('#newbornTable tbody').addEventListener('click', async (e) => {
            const btn = e.target.closest('.dis-btn'); if (!btn) return;
            const nbId = btn.dataset.id;
            form.reset();
            editingId = null;
            strip.innerHTML = kv('Baby', btn.dataset.name) + kv('Weight (g)', btn.dataset.weight) + kv('Apgar 1/5/10', btn.dataset.apgar);
            document.getElementById('dis_newborn_id').value = nbId;
            try {
                const r = await (await fetch(`${DIS_API}?newborn_id=${nbId}`)).json();
                if (!r.ok) { alert(r.error || 'Could not open the screen.'); return; }
                if (r.data) {
                    editingId = r.data.id;
                    fields().forEach(f => {
                        let v = r.data[f.dataset.field] ?? '';
                        if (f.type === 'datetime-local' && v) v = String(v).replace(' ', 'T').slice(0, 16);
                        f.value = v;
                    });
                    title.textContent = 'Disability screen — recorded';
                } else {
                    document.getElementById('dis_newborn_id').value = nbId;
                    document.getElementById('dis_screen_date').value = nowLocal();
                    title.textContent = 'Disability screen';
                }
                toggleReferred();
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            } catch (err) { console.error(err); alert('Could not open the disability screen.'); }
        });

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (conclusion.value === '3' && !referred.value.trim()) { alert('Say where the baby was referred.'); referred.focus(); return; }
            const data = {};
            fields().forEach(f => { data[f.dataset.field] = f.value === '' ? null : f.value; });
            const payload = { patient_id: patientId, data, ...(editingId && { id: editingId }) };
            saveBtn.disabled = true;
            try {
                const r = await (await fetch(DIS_API, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) })).json();
                if (r.ok) { editingId = r.id; bootstrap.Modal.getOrCreateInstance(modalEl).hide(); }
                else alert('Not saved: ' + (r.error || 'Unknown error'));
            } catch (err) { console.error(err); alert('Failed to save the disability screen.'); }
            finally { saveBtn.disabled = false; }
        });
    });
    </script>

    <!-- RPR / HIV branches -->
    <script>
    function toggleRprExtraFields() { document.getElementById('rprExtraFields').style.display = document.getElementById('rpr_result').value === '2' ? '' : 'none'; }
    function toggleHivExtraFields() { document.getElementById('hivExtraFields').style.display = document.getElementById('hiv_testing').value === '2' ? '' : 'none'; }
    document.addEventListener('DOMContentLoaded', () => {
        toggleRprExtraFields(); toggleHivExtraFields();
    });
    </script>

    <!-- ================= JS: delivery team (logic kept) ================= -->
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const patientId = document.getElementById('nb_patient_id').value;
        const tableBody = document.querySelector('#providerTable tbody');
        const addRowBtn = document.getElementById('addProviderBtn');
        if (!patientId || !tableBody || !addRowBtn) return;

        async function loadProviders() {
            tableBody.innerHTML = '';
            try {
                const res = await fetch(`../labour-guide/fetch-providers.php?patient_id=${patientId}`);
                const providers = await res.json();
                providers.forEach(provider => addRow(provider));
            } catch (err) { console.error('Failed to load providers', err); }
        }
        function addRow(provider = null) {
            const newRow = document.createElement('tr');
            newRow.dataset.id = provider?.id || '';
            const nextNo = tableBody.querySelectorAll('tr').length + 1;
            newRow.innerHTML = `
                <td><input type="number" class="form-control" data-field="provider_no" value="${provider?.provider_no || nextNo}" readonly /></td>
                <td><input type="text" class="form-control" data-field="provider_name" value="${provider?.provider_name || ''}" placeholder="Full name" /></td>
                <td><input type="text" class="form-control" data-field="provider_title" value="${provider?.provider_title || ''}" placeholder="Nurse, midwife, doctor…" /></td>
                <td class="mat-row-actions">
                    <button type="button" class="btn btn-sm btn-primary save-row"><i class="fas fa-check"></i> Save</button>
                    <button type="button" class="btn btn-sm btn-light delete-row text-danger" title="Delete"><i class="fas fa-trash"></i></button>
                </td>`;
            tableBody.appendChild(newRow);
            if (!provider) newRow.querySelector('[data-field="provider_name"]').focus();
        }
        async function saveRow(row) {
            const saveBtn = row.querySelector('.save-row'); saveBtn.disabled = true;
            const id = row.dataset.id;
            const payload = { patient_id: patientId, action: 'save', data: {
                provider_no: row.querySelector('[data-field="provider_no"]').value,
                provider_name: row.querySelector('[data-field="provider_name"]').value.trim(),
                provider_title: row.querySelector('[data-field="provider_title"]').value.trim() } };
            if (id) payload.id = id;
            try {
                const res = await fetch('../labour-guide/save-provider-data.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
                const data = await res.json();
                if (data.status === 'success' && data.id) { row.dataset.id = data.id; row.classList.add('is-saved'); setTimeout(() => row.classList.remove('is-saved'), 1500); }
                else { alert('Save failed. Check console for details.'); console.error(data); }
            } catch (err) { console.error('Save failed', err); alert('Save failed. See console.'); }
            finally { saveBtn.disabled = false; }
        }
        async function deleteRow(row) {
            const id = row.dataset.id;
            if (!id) { row.remove(); return; }
            if (!confirm('Delete this team member?')) return;
            const deleteBtn = row.querySelector('.delete-row'); deleteBtn.disabled = true;
            try {
                const res = await fetch('../labour-guide/save-provider-data.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'delete', id }) });
                const data = await res.json();
                if (data.status === 'success') row.remove(); else { alert('Delete failed. See console.'); console.error(data); }
            } catch (err) { console.error('Delete failed', err); alert('Delete failed. See console.'); }
            finally { deleteBtn.disabled = false; }
        }
        tableBody.addEventListener('click', e => {
            const row = e.target.closest('tr'); if (!row) return;
            if (e.target.closest('.save-row')) saveRow(row);
            if (e.target.closest('.delete-row')) deleteRow(row);
        });
        addRowBtn.addEventListener('click', () => addRow());
        loadProviders();
    });
    </script>

</div>
