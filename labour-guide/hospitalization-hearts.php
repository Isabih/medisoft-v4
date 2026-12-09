<?php
// hospitalization-hearts.php — STAGING copy of hospitalization.php (Hospitalization sub-tab
// of the Maternity record). On promotion this replaces labour-guide/hospitalization.php.
// Restyled 25 Sep 2026 (UI only). Same ids, data-field names, endpoints and JS behaviour:
//   - the page-level autosave (blur -> save_field_maternity.php) for the History / Physical
//     exam fields, read back from `maternity`;
//   - the two sub-modals, since Phase 1 (28 Sep 2026) on the MVC endpoints
//     app/api/maternity/gynecology.php and app/api/maternity/surveillance.php (list / view /
//     edit / delete / copy-previous); the surveillance modal follows the WHO Labour Care
//     Guide row order and flags the WHO alert triggers while typing.
// Changes the nurse sees: read-only facts (today's consultation, chief complaints) are
// tiles; every short choice is one-click; "specify" boxes appear only when needed; the
// five history notes are one compact block; the modals are grouped and short.
// The care modal moves Bootstrap modals to <body>, so each .modal-content carries the
// anc-card class itself: that is what scopes anc.css / anc-ui.js (one-click choices).
// Fixes on the way (all UI/JS, no schema change):
//   - modal inputs no longer carry .autosave (they were also posting to the maternity row:
//     `inspection` overwrote the mother's inspection, `sfh` etc. errored "Invalid field");
//   - Inspection / Other observations textareas rendered their value inside the tag
//     attributes, so saved text never showed -- fixed;
//   - STI screening "Negative" read-back compared to 'no' -- fixed;
//   - gyne table never showed "Ruptured" (state_mebsrane typo) -- fixed;
//   - surveillance "Done on" auto-fill looked for a name the input did not have -- fixed;
//   - the include no longer wraps itself in <html><body> nor reloads Bootstrap;
//   - "History of present illness" had no data-field (saved nowhere) -- removed, flagged.

// 1. today
$date_sql = date('Y-m-d');

// 2. consultation acts for today
$consStmt = $pdo->prepare("SELECT orders.item, acts.act FROM orders JOIN acts ON orders.item = acts.act_id
    WHERE orders.client_id = ? AND orders.type = 'consultation' AND DATE(orders.date) = ?");
$consStmt->execute([$patient_id, $date_sql]);
$cons = $consStmt->fetchAll(PDO::FETCH_ASSOC);
$consultations = $cons ? implode(', ', array_column($cons, 'act')) : '';

// 3. complaints (plaintes) for today
$plainStmt = $pdo->prepare("SELECT vs.value, p.id, p.plainte FROM vital_sign vs LEFT JOIN plaintes p ON vs.value = p.id
    WHERE vs.vital_id = 9 AND vs.patient_id = ? AND vs.date = ?");
$plainStmt->execute([$patient_id, $date_sql]);
$plaintes = $plainStmt->fetchAll(PDO::FETCH_ASSOC);
$complaints = $plaintes ? implode(', ', array_filter(array_column($plaintes, 'plainte'))) : '';

$labor = is_array($labor ?? null) ? $labor : [];
$hsel = function ($field, $val) use ($labor) {
    return (isset($labor[$field]) && (string) $labor[$field] === (string) $val) ? 'selected' : '';
};
$hkv = function ($label, $value) {
    $empty = trim((string) $value) === '';
    return '<div class="mat-kv"><div class="mat-k">' . $label . '</div><div class="mat-v' . ($empty ? ' is-empty' : '') . '">' . ($empty ? '—' : htmlspecialchars((string) $value)) . '</div></div>';
};
?>
<div class="mat-form" id="hospitalization">
    <input type="hidden" id="entry_id" value="">
    <input type="hidden" id="patient_id" value="<?= htmlspecialchars($patient_id) ?>">
    <input type="hidden" id="date_sql" value="<?= htmlspecialchars($date_sql) ?>">

    <div class="card mb-3">
        <div class="card-header d-flex align-items-center justify-content-between">
            <span>Labour</span>
            <span class="mat-save-state" title="Each field is saved the moment you leave it"><small>saves automatically</small></span>
        </div>
        <div class="card-body">

            <!-- 1. today's consultation (read-only) -->
            <div class="anc-grp">
                <div class="anc-grp-h">Today's consultation <span class="anc-grp-hint">from reception and triage</span></div>
                <div class="mat-kv-strip">
                    <?= $hkv('Consultation type', $consultations) ?>
                    <?= $hkv('Chief complaints', $complaints) ?>
                </div>
                <!-- Phase 6 (migration 070): the two admission facts eBuzima asks for here -->
                <div class="anc-grid anc-grid--q" style="margin-top:10px;">
                    <div class="anc-f">
                        <label class="form-label" for="accomodation_type">Type of accommodation</label>
                        <select id="accomodation_type" class="form-control autosave" data-field="accomodation_type" data-anc-force="1">
                            <option value="">-- Select --</option>
                            <option value="ward" <?= $hsel('accomodation_type', 'ward') ?>>General ward</option>
                            <option value="semi_private" <?= $hsel('accomodation_type', 'semi_private') ?>>Semi-private</option>
                            <option value="private" <?= $hsel('accomodation_type', 'private') ?>>Private room</option>
                            <option value="day_care" <?= $hsel('accomodation_type', 'day_care') ?>>Day care (no bed)</option>
                        </select>
                    </div>
                    <div class="anc-f anc-span-all">
                        <label class="form-label" for="history_of_present_illness">History of present illness</label>
                        <textarea id="history_of_present_illness" class="form-control autosave" rows="2" data-field="history_of_present_illness" placeholder="Onset, course, what she has done about it"><?= htmlspecialchars(trim($labor['history_of_present_illness'] ?? '')) ?></textarea>
                    </div>
                </div>
            </div>

            <!-- 6 Oct 2026: jump bar — the two lists the nurse comes back to during labour sit
                 first; the one-off admission history and exam follow. Anchors scroll inside the pane. -->
            <div class="mat-jump" id="labJump">
                <span class="mat-jump-l">Go to</span>
                <a href="#lab-surv">Observations</a>
                <a href="#lab-gyn">Vaginal exams</a>
                <a href="#lab-history">History</a>
                <a href="#lab-notes">Notes</a>
                <a href="#lab-exam">Physical exam</a>
            </div>

            <!-- 6. labour surveillance (list + modal) — Phase 1: WHO Labour Care Guide rows, MVC endpoint -->
            <div class="anc-grp" id="lab-surv">
                <div class="anc-grp-h">Labour surveillance <span class="mat-hint">one observation per row — feeds the Labour Care Guide</span>
                    <button type="button" id="addSurvBtn" class="btn btn-sm btn-primary mat-add" data-bs-toggle="modal" data-bs-target="#survModal"><i class="fas fa-plus"></i> Add observation</button>
                </div>
                <table class="table table-sm mat-table" id="survTable">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Done on</th>
                            <th>Stage</th>
                            <th>FHR</th>
                            <th>Pulse</th>
                            <th>BP</th>
                            <th>Temp</th>
                            <th>Ctx/10</th>
                            <th>Cervix</th>
                            <th>Descent</th>
                            <th>Membranes</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="survTableBody"></tbody>
                </table>
                <div class="mat-hint" id="survEmpty" style="display:none;">No observation yet. The first one with cervix ≥ 5 cm starts the partograph clock.</div>
            </div>
            <!-- 5. gynecological exams (list + modal) -->
            <div class="anc-grp" id="lab-gyn">
                <div class="anc-grp-h">Gynecological exams
                    <button type="button" id="addExamBtn" class="btn btn-sm btn-primary mat-add" data-bs-toggle="modal" data-bs-target="#examModal"><i class="fas fa-plus"></i> Add exam</button>
                </div>
                <table class="table table-sm mat-table" id="examTable">
                    <thead>
                        <tr>
                            <th style="width:32px;"><input type="checkbox" /></th>
                            <th>No.</th>
                            <th>SFH</th>
                            <th>FHR</th>
                            <th>Contraction (sec)</th>
                            <th>In 10 min</th>
                            <th>Membranes</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>

            <!-- 2. history: quick questions first -->
            <div class="anc-grp" id="lab-history">
                <div class="anc-grp-h">History <span class="anc-grp-hint">one click each</span></div>
                <div class="anc-grid anc-grid--q">
                    <div class="anc-f">
                        <label class="form-label" for="alcohol_tobacco">Alcohol or tobacco use?</label>
                        <select id="alcohol_tobacco" name="alcohol_tobacco" class="form-control autosave" data-field="alcohol_tobacco">
                            <option value="">-- Select --</option>
                            <option value="yes" <?= $hsel('alcohol_tobacco', 'yes') ?>>Yes</option>
                            <option value="no" <?= $hsel('alcohol_tobacco', 'no') ?>>No</option>
                        </select>
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="sti_screening">STI screening</label>
                        <select id="sti_screening" class="form-control autosave" data-field="sti_screening">
                            <option value="">-- Select --</option>
                            <option value="positive" <?= $hsel('sti_screening', 'positive') ?>>Positive</option>
                            <option value="negative" <?= $hsel('sti_screening', 'negative') ?>>Negative</option>
                            <option value="not done" <?= $hsel('sti_screening', 'not done') ?>>Not done</option>
                            <option value="not applicable" <?= $hsel('sti_screening', 'not applicable') ?>>N/A</option>
                        </select>
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="hepatitis_status">Hepatitis status</label>
                        <select id="hepatitis_status" class="form-control autosave" data-field="hepatitis_status">
                            <option value="">-- Select --</option>
                            <option value="positive" <?= $hsel('hepatitis_status', 'positive') ?>>Positive</option>
                            <option value="negative" <?= $hsel('hepatitis_status', 'negative') ?>>Negative</option>
                            <option value="unknown" <?= $hsel('hepatitis_status', 'unknown') ?>>Unknown</option>
                        </select>
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="hbv_result">HBV result <span class="text-danger">*</span></label>
                        <select id="hbv_result" class="form-control autosave" data-field="hbv_result">
                            <option value="">-- Select --</option>
                            <option value="positive" <?= $hsel('hbv_result', 'positive') ?>>Positive</option>
                            <option value="negative" <?= $hsel('hbv_result', 'negative') ?>>Negative</option>
                            <option value="not done" <?= $hsel('hbv_result', 'not done') ?>>Not done</option>
                        </select>
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="any_allergy">Any allergy?</label>
                        <select id="any_allergy" class="form-control autosave show-conditional" data-field="any_allergy" data-target="which_allergy_container">
                            <option value="">-- Select --</option>
                            <option value="yes" <?= $hsel('any_allergy', 'yes') ?>>Yes</option>
                            <option value="no" <?= $hsel('any_allergy', 'no') ?>>No</option>
                            <option value="unknown" <?= $hsel('any_allergy', 'unknown') ?>>Unknown</option>
                        </select>
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="family_planning">Using family planning?</label>
                        <select id="family_planning" class="form-control autosave" data-field="family_planning">
                            <option value="">-- Select --</option>
                            <option value="1" <?= $hsel('family_planning', '1') ?>>Yes</option>
                            <option value="2" <?= $hsel('family_planning', '2') ?>>No</option>
                        </select>
                    </div>

                    <!-- branches: only when the answer needs a detail -->
                    <div class="anc-f anc-branch anc-span-all" id="alcohol_tobacco_comment_group" style="display:none;">
                        <label class="form-label" for="alcohol_tobacco_comment">Alcohol / tobacco — what and how much</label>
                        <textarea class="form-control autosave" rows="2" id="alcohol_tobacco_comment" data-field="alcohol_tobacco_comment"><?= htmlspecialchars(trim($labor['alcohol_tobacco_comment'] ?? '')) ?></textarea>
                    </div>
                    <div class="anc-f anc-branch anc-span-all" id="which_allergy_container" style="display:none;">
                        <label class="form-label" for="which_allergy">Which allergy?</label>
                        <input type="text" id="which_allergy" class="form-control autosave" data-field="which_allergy"
                            value="<?= htmlspecialchars($labor['which_allergy'] ?? '') ?>" placeholder="e.g. penicillin">
                    </div>
                    <div class="anc-f anc-branch anc-span-all" id="which_method_container" style="display:none;">
                        <label class="form-label" for="which_method">Which method?</label>
                        <select id="which_method" class="form-control autosave" data-field="which_method" data-anc-force="1">
                            <option value="">-- Select --</option>
                            <option value="10" <?= $hsel('which_method', '10') ?>>Pills</option>
                            <option value="1" <?= $hsel('which_method', '1') ?>>Implants</option>
                            <option value="2" <?= $hsel('which_method', '2') ?>>Cycle beads</option>
                            <option value="3" <?= $hsel('which_method', '3') ?>>Injectables</option>
                            <option value="4" <?= $hsel('which_method', '4') ?>>IUD</option>
                            <option value="5" <?= $hsel('which_method', '5') ?>>Natural method</option>
                            <option value="6" <?= $hsel('which_method', '6') ?>>Condom</option>
                            <option value="7" <?= $hsel('which_method', '7') ?>>CCV</option>
                            <option value="8" <?= $hsel('which_method', '8') ?>>LAM</option>
                            <option value="9" <?= $hsel('which_method', '9') ?>>Others</option>
                        </select>
                    </div>
                    <div class="anc-f anc-branch anc-span-all" id="fp_user_type_container" style="display:none;">
                        <label class="form-label" for="fp_user_type">Family planning status</label>
                        <select id="fp_user_type" name="fp_user_type" class="form-control autosave" data-field="fp_user_type">
                            <option value="">-- Select --</option>
                            <option value="1" <?= $hsel('fp_user_type', '1') ?>>New acceptor</option>
                            <option value="2" <?= $hsel('fp_user_type', '2') ?>>New user</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- 3. history notes -->
            <div class="anc-grp" id="lab-notes">
                <div class="anc-grp-h">History notes <span class="anc-grp-hint">short free text — leave blank when nothing to report</span></div>
                <div class="anc-grid">
                    <div class="anc-f">
                        <label class="form-label" for="medical_history">Medical</label>
                        <textarea id="medical_history" class="form-control autosave" rows="2" data-field="medical_history"><?= htmlspecialchars(trim($labor['medical_history'] ?? '')) ?></textarea>
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="surgical_history">Surgical</label>
                        <textarea id="surgical_history" class="form-control autosave" rows="2" data-field="surgical_history"><?= htmlspecialchars(trim($labor['surgical_history'] ?? '')) ?></textarea>
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="gynecological_history">Gynecological</label>
                        <textarea id="gynecological_history" class="form-control autosave" rows="2" data-field="gynecological_history"><?= htmlspecialchars(trim($labor['gynecological_history'] ?? '')) ?></textarea>
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="family_history">Family</label>
                        <textarea id="family_history" class="form-control autosave" rows="2" data-field="family_history"><?= htmlspecialchars(trim($labor['family_history'] ?? '')) ?></textarea>
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="social_history">Social</label>
                        <textarea id="social_history" class="form-control autosave" rows="2" data-field="social_history"><?= htmlspecialchars(trim($labor['social_history'] ?? '')) ?></textarea>
                    </div>
                </div>
            </div>

            <!-- 4. physical exam -->
            <div class="anc-grp" id="lab-exam">
                <div class="anc-grp-h">Physical exam</div>
                <div class="anc-grid cols-narrow">
                    <div class="anc-f">
                        <label class="form-label" for="pe_temperature">Temperature (°C)</label>
                        <input type="text" id="pe_temperature" inputmode="decimal" class="form-control autosave" data-field="temperature"
                            value="<?= htmlspecialchars($labor['temperature'] ?? '') ?>" placeholder="37.0">
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="pe_rr">Respiratory rate (/min)</label>
                        <input type="text" id="pe_rr" inputmode="numeric" class="form-control autosave" data-field="respiratory_rate"
                            value="<?= htmlspecialchars($labor['respiratory_rate'] ?? '') ?>" placeholder="16">
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="pe_spo2">SpO₂ (%)</label>
                        <input type="text" id="pe_spo2" inputmode="numeric" class="form-control autosave" data-field="spo2"
                            value="<?= htmlspecialchars($labor['spo2'] ?? '') ?>" placeholder="98">
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="pe_general">General state</label>
                        <input type="text" id="pe_general" class="form-control autosave" data-field="general_state"
                            value="<?= htmlspecialchars($labor['general_state'] ?? '') ?>" placeholder="good / fair / poor">
                    </div>
                </div>
                <div class="anc-grid" style="margin-top:8px;">
                    <div class="anc-f">
                        <label class="form-label" for="pe_inspection">Inspection (head to toe)</label>
                        <textarea id="pe_inspection" class="form-control autosave" data-field="inspection" rows="2" placeholder="What you see"><?= htmlspecialchars(trim($labor['inspection'] ?? '')) ?></textarea>
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="pe_other">Other observations</label>
                        <textarea id="pe_other" class="form-control autosave" data-field="other_observations" rows="2" placeholder="Anything else"><?= htmlspecialchars(trim($labor['other_observations'] ?? '')) ?></textarea>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- ================= Gynecological exam modal ================= -->
    <div class="modal fade mat-modal" id="examModal" tabindex="-1" aria-labelledby="examModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content anc-card mat-form">
                <div class="modal-header">
                    <h5 class="modal-title" id="examModalLabel">Gynecological exam</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="examForm">
                        <div class="anc-grp">
                            <div class="anc-grp-h">Abdomen &amp; foetus</div>
                            <div class="anc-grid cols-narrow">
                                <div class="anc-f"><label class="form-label">SFH (cm)</label><input type="text" inputmode="numeric" class="form-control" data-field="sfh" placeholder="cm"></div>
                                <div class="anc-f"><label class="form-label">FHR (bpm)</label><input type="text" inputmode="numeric" class="form-control" data-field="fhr" placeholder="bpm"></div>
                                <div class="anc-f"><label class="form-label">Contraction duration (sec)</label><input type="number" class="form-control" data-field="contraction_sec" placeholder="sec"></div>
                                <div class="anc-f"><label class="form-label">Contractions in 10 min</label><input type="number" class="form-control" data-field="contraction_min" placeholder="n"></div>
                            </div>
                        </div>

                        <div class="anc-grp">
                            <div class="anc-grp-h">Membranes</div>
                            <div class="anc-grid anc-grid--q">
                                <div class="anc-f">
                                    <label class="form-label">State of membranes</label>
                                    <select class="form-control" data-field="state_mebrane" id="membranesSelect">
                                        <option value="">Select</option>
                                        <option value="1">Intact</option>
                                        <option value="2">Ruptured</option>
                                    </select>
                                </div>
                            </div>
                            <div id="ruptureDetails" class="anc-branch" style="display:none;">
                                <div class="anc-grid anc-grid--q">
                                    <div class="anc-f">
                                        <label class="form-label">Rupture date &amp; time</label>
                                        <input type="datetime-local" class="form-control" data-field="date_time_membrane">
                                    </div>
                                    <div class="anc-f">
                                        <label class="form-label">Colour of liquor</label>
                                        <select class="form-control" data-field="colour_amniotic">
                                            <option value="">Select</option>
                                            <option value="1">Clear</option>
                                            <option value="2">Meconium</option>
                                            <option value="3">Blood</option>
                                        </select>
                                    </div>
                                    <div class="anc-f">
                                        <label class="form-label">Odour of liquor</label>
                                        <select class="form-control" data-field="odor_amniotic">
                                            <option value="">Select</option>
                                            <option value="2">Normal / none</option>
                                            <option value="3">Foul</option>
                                            <option value="4">Meconium</option>
                                        </select>
                                    </div>
                                    <div class="anc-f">
                                        <label class="form-label">Quantity of liquor</label>
                                        <select class="form-control" data-field="quantity_amniotic">
                                            <option value="">Select</option>
                                            <option value="1">Normal</option>
                                            <option value="2">Hydramnios</option>
                                            <option value="3">Oligoamnios</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="anc-grp">
                            <div class="anc-grp-h">Pelvis</div>
                            <div class="anc-grid">
                                <div class="anc-f"><label class="form-label">Inspection</label><input type="text" class="form-control" data-field="inspection" placeholder="Vulva, perineum, discharge…"></div>
                                <div class="anc-f"><label class="form-label">Subpubic angle</label><input type="text" class="form-control" data-field="sub_public_angle" placeholder="e.g. adequate"></div>
                                <div class="anc-f"><label class="form-label">Sacral promontory</label><input type="text" class="form-control" data-field="sacral_promontary" placeholder="reached / not reached"></div>
                            </div>
                        </div>

                        <div class="anc-grp">
                            <div class="anc-grp-h">Vaginal exam</div>
                            <div class="anc-grid cols-narrow">
                                <div class="anc-f"><label class="form-label">Dilatation (cm)</label><input type="number" class="form-control" data-field="cervical_dilatation" step="0.1" min="0" max="10" placeholder="0–10"></div>
                                <div class="anc-f"><label class="form-label">Head descent (0–5)</label><input type="number" class="form-control" data-field="head_descent" min="0" max="5" placeholder="0–5"></div>
                                <div class="anc-f"><label class="form-label">Moulding / caput (0–3)</label><input type="number" class="form-control" data-field="molding" min="0" max="3" placeholder="0–3"></div>
                            </div>
                            <div class="anc-grid anc-grid--q" style="margin-top:8px;">
                                <div class="anc-f">
                                    <label class="form-label">Cervical position</label>
                                    <select class="form-control" data-field="cervical_position">
                                        <option value="">Select</option>
                                        <option value="1">Anterior</option>
                                        <option value="2">Mid</option>
                                        <option value="3">Posterior</option>
                                    </select>
                                </div>
                                <div class="anc-f">
                                    <label class="form-label">Cervical consistency</label>
                                    <select class="form-control" data-field="cervical_consistancy">
                                        <option value="">Select</option>
                                        <option value="1">Soft</option>
                                        <option value="2">Medium</option>
                                        <option value="3">Firm</option>
                                    </select>
                                </div>
                                <div class="anc-f">
                                    <label class="form-label">Foetal presentation</label>
                                    <select class="form-control" data-field="feotus_presentation" id="foetus_presentation">
                                        <option value="">Select</option>
                                        <option value="1">Cephalic</option>
                                        <option value="2">Breech (siège)</option>
                                        <option value="3">Transverse</option>
                                        <option value="4">Other</option>
                                    </select>
                                </div>
                                <div class="anc-f">
                                    <label class="form-label">Coccygeal mobility</label>
                                    <select class="form-control" data-field="Coccygeal_mobility">
                                        <option value="">Select</option>
                                        <option value="1">Mobile</option>
                                        <option value="2">Immobile</option>
                                    </select>
                                </div>
                                <div class="anc-f anc-branch anc-span-all" id="specify_presentation_container" style="display:none;">
                                    <label class="form-label">Specify presentation</label>
                                    <input type="text" class="form-control" data-field="specify_feotus_presentation">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" id="saveExamBtn" class="btn btn-primary"><i class="fas fa-check"></i> Save exam</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ================= Labour surveillance modal (WHO LCG row order) ================= -->
    <div class="modal fade mat-modal" id="survModal" tabindex="-1" aria-labelledby="survModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content anc-card mat-form">
                <div class="modal-header">
                    <h5 class="modal-title" id="survModalLabel">Labour observation</h5>
                    <button type="button" class="btn btn-sm btn-light mat-copy-prev" id="survCopyPrev" title="Copy companion, posture, membranes, position, oxytocin and IV fluids from the last observation — measurements stay blank"><i class="fas fa-clone"></i> Copy previous</button>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="survForm" onsubmit="return false;">
                        <div class="anc-grid cols-narrow">
                            <div class="anc-f span2"><label class="form-label">Done on</label><input type="datetime-local" id="surv_done_on" class="form-control" data-field="done_on" /></div>
                            <div class="anc-f span2"><label class="form-label">Stage of labour</label>
                                <select class="form-control" data-field="labour_stage" data-anc-force="1"><option value="">Select</option><option value="1">First stage</option><option value="2">Second stage</option></select>
                            </div>
                        </div>

                        <div class="anc-grp">
                            <div class="anc-grp-h">Supportive care <span class="mat-hint">alert: no companion / pain relief / oral fluid · supine posture</span></div>
                            <div class="anc-grid cols-narrow">
                                <div class="anc-f mat-w" data-alert="companion"><label class="form-label">Companion</label><select class="form-control" data-field="companion" data-anc-force="1"><option value="">Select</option><option value="Y">Yes</option><option value="N">No</option><option value="D">Declined</option></select></div>
                                <div class="anc-f mat-w" data-alert="pain_relief"><label class="form-label">Pain relief</label><select class="form-control" data-field="pain_relief" data-anc-force="1"><option value="">Select</option><option value="Y">Yes</option><option value="N">No</option><option value="D">Declined</option></select></div>
                                <div class="anc-f mat-w" data-alert="oral_fluid"><label class="form-label">Oral fluid</label><select class="form-control" data-field="oral_fluid" data-anc-force="1"><option value="">Select</option><option value="Y">Yes</option><option value="N">No</option><option value="D">Declined</option></select></div>
                                <div class="anc-f mat-w" data-alert="posture"><label class="form-label">Posture</label><select class="form-control" data-field="posture" data-anc-force="1"><option value="">Select</option><option value="MO">Mobile</option><option value="SP">Supine</option></select></div>
                            </div>
                        </div>

                        <div class="anc-grp">
                            <div class="anc-grp-h">Baby <span class="mat-hint">alert: FHR &lt;110 or ≥160 · late decelerations · thick meconium (M+++) or blood · position P/T · caput / moulding +++</span></div>
                            <div class="anc-grid cols-narrow">
                                <div class="anc-f mat-w" data-alert="fhr"><label class="form-label">Baseline FHR (bpm)</label><input type="number" class="form-control" data-field="fhr" placeholder="110–159" /></div>
                                <div class="anc-f mat-w" data-alert="fhr_deceleration"><label class="form-label">FHR deceleration</label><select class="form-control" data-field="fhr_deceleration" data-anc-force="1"><option value="">Select</option><option value="N">None</option><option value="E">Early</option><option value="L">Late</option><option value="V">Variable</option></select></div>
                                <div class="anc-f mat-w" data-alert="fetal_position"><label class="form-label">Fetal position</label><select class="form-control" data-field="fetal_position" data-anc-force="1"><option value="">Select</option><option value="OA">A — occiput anterior</option><option value="OP">P — occiput posterior</option><option value="OT">T — occiput transverse</option></select></div>
                                <div class="anc-f mat-w" data-alert="caput"><label class="form-label">Caput</label><select class="form-control" data-field="caput" data-anc-force="1"><option value="">Select</option><option value="0">0</option><option value="+">+</option><option value="++">++</option><option value="+++">+++</option></select></div>
                                <div class="anc-f mat-w" data-alert="molding"><label class="form-label">Moulding</label><select class="form-control" data-field="molding" data-anc-force="1"><option value="">Select</option><option value="0">0</option><option value="1">+</option><option value="2">++</option><option value="3">+++</option></select></div>
                            </div>
                            <div class="anc-grid anc-grid--q" style="margin-top:6px;">
                                <div class="anc-f">
                                    <label class="form-label">Membranes</label>
                                    <select class="form-control" id="membranesSelect2" data-field="state_membrane" data-anc-force="1">
                                        <option value="">Select</option>
                                        <option value="2">Intact</option>
                                        <option value="1">Ruptured</option>
                                        <option value="3">Ruptured — time unknown</option>
                                    </select>
                                </div>
                            </div>
                            <div id="ruptureDetails2" class="anc-branch" style="display:none;">
                                <div class="anc-grid cols-narrow">
                                    <div class="anc-f span2"><label class="form-label">Rupture date &amp; time <span class="mat-hint">leave blank when time is unknown</span></label><input type="datetime-local" class="form-control" data-field="date_time_membrane" /></div>
                                    <div class="anc-f mat-w" data-alert="amniotic"><label class="form-label">Amniotic fluid</label>
                                        <select class="form-control" data-field="color_amniotic" data-anc-force="1"><option value="">Select</option><option value="1">Clear</option><option value="2">Meconium</option><option value="3">Blood</option><option value="4">Absent</option></select>
                                    </div>
                                    <div class="anc-f mat-w"><label class="form-label">Meconium grade <span class="mat-hint">only if meconium</span></label>
                                        <select class="form-control" data-field="meconium_grade" data-anc-force="1"><option value="">Select</option><option value="+">+ non-significant</option><option value="++">++ medium</option><option value="+++">+++ thick</option></select>
                                    </div>
                                    <div class="anc-f"><label class="form-label">Odour</label>
                                        <select class="form-control" data-field="odor_amniotic" data-anc-force="1"><option value="">Select</option><option value="Normal / None">Normal</option><option value="Foul / Offensive">Foul</option><option value="Meconium Odor">Meconium</option></select>
                                    </div>
                                    <div class="anc-f"><label class="form-label">Quantity</label>
                                        <select class="form-control" data-field="quanttity_amniotic" data-anc-force="1"><option value="">Select</option><option value="1">Normal</option><option value="2">Hydramnios</option><option value="3">Oligoamnios</option></select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="anc-grp">
                            <div class="anc-grp-h">Woman <span class="mat-hint">alert: pulse &lt;60 or ≥120 · respirations &lt;12 or ≥20 · SBP &lt;80 or ≥140 · DBP ≥90 · temp &lt;35.0 or ≥37.5 · urine P++/A++ · urine volume &lt;30 ml/h</span></div>
                            <div class="anc-grid cols-narrow">
                                <div class="anc-f mat-w" data-alert="heart_rate"><label class="form-label">Pulse (bpm)</label><input type="number" class="form-control" data-field="heart_rate" placeholder="60–119" /></div>
                                <div class="anc-f mat-w" data-alert="bp_systolic"><label class="form-label">BP systolic</label><input type="number" class="form-control" data-field="bp_systolic" placeholder="mmHg" /></div>
                                <div class="anc-f mat-w" data-alert="bp_diastolic"><label class="form-label">BP diastolic</label><input type="number" class="form-control" data-field="bp_diastolic" placeholder="mmHg" /></div>
                                <div class="anc-f mat-w" data-alert="temperature"><label class="form-label">Temperature (°C)</label><input type="number" step="0.1" class="form-control" data-field="temperature" placeholder="37.0" /></div>
                                <div class="anc-f mat-w" data-alert="respirations"><label class="form-label">Respirations (/min)</label><input type="number" class="form-control" data-field="respirations" placeholder="12–19" /></div>
                                <div class="anc-f mat-w" data-alert="urine_volume_ml_hr"><label class="form-label">Urine volume (ml/h) <span class="mat-hint">N/A if normal</span></label><input type="text" class="form-control" data-field="urine_volume_ml_hr" placeholder="e.g. 50 or N/A" /></div>
                                <div class="anc-f mat-w" data-alert="urine_protein"><label class="form-label">Urine protein</label>
                                    <select class="form-control" data-field="urine_protein" data-anc-force="1"><option value="">Select</option><option value="-">Negative</option><option value="T">Trace</option><option value="+">+</option><option value="++">++</option><option value="+++">+++</option><option value="++++">++++</option></select>
                                </div>
                                <div class="anc-f mat-w" data-alert="urine_acetone"><label class="form-label">Urine acetone</label>
                                    <select class="form-control" data-field="urine_acetone" data-anc-force="1"><option value="">Select</option><option value="-">Negative</option><option value="T">Trace</option><option value="+">+</option><option value="++">++</option><option value="+++">+++</option><option value="++++">++++</option></select>
                                </div>
                            </div>
                        </div>

                        <div class="anc-grp">
                            <div class="anc-grp-h">Labour progress <span class="mat-hint">alert: ≤2 or &gt;5 contractions · &lt;20 or &gt;60 s · cervix lag 5→6 h · 6→5 h · 7→3 h · 8→2.5 h · 9→2 h · second stage: mark P when pushing begins</span></div>
                            <div class="anc-grid cols-narrow">
                                <div class="anc-f mat-w" data-alert="duration_min"><label class="form-label">Contractions / 10 min</label><input type="number" class="form-control" data-field="duration_min" min="0" max="10" placeholder="3–5" /></div>
                                <div class="anc-f mat-w" data-alert="duration_sec"><label class="form-label">Duration (sec)</label><input type="number" class="form-control" data-field="duration_sec" placeholder="20–60" /></div>
                                <div class="anc-f" id="cervixField"><label class="form-label">Cervix (cm) <span class="mat-hint">first stage only</span></label><input type="number" class="form-control" data-field="cervical_duratation" step="0.5" min="0" max="10" placeholder="0–10" /></div>
                                <div class="anc-f"><label class="form-label">Head descent (fifths)</label><input type="number" class="form-control" data-field="head_descent" min="0" max="5" placeholder="5 → 0" /></div>
                                <div class="anc-f"><label class="form-label">Pushing started? <span class="mat-hint">records P in second stage</span></label>
                                    <select class="form-control" data-field="pushing_started" data-anc-force="1"><option value="">Select</option><option value="Y">Yes</option><option value="N">No</option></select>
                                </div>
                            </div>
                        </div>

                        <div class="anc-grp">
                            <div class="anc-grp-h">Medication</div>
                            <div class="anc-grid cols-narrow">
                                <div class="anc-f span2"><label class="form-label">Oxytocin (U/L, drops/min)</label><input type="text" class="form-control" data-field="oxytocin" placeholder="e.g. 10 U/L · 20 dpm" /></div>
                                <div class="anc-f"><label class="form-label">Medicine</label><input type="text" class="form-control" data-field="medicine" placeholder="name, dose" /></div>
                                <div class="anc-f"><label class="form-label">IV fluids</label><input type="text" class="form-control" data-field="iv_fluids" placeholder="type, rate" /></div>
                            </div>
                        </div>

                        <div class="anc-grp">
                            <div class="anc-grp-h">Assessment &amp; plan</div>
                            <div class="anc-grid cols-narrow">
                                <div class="anc-f span2"><label class="form-label">Assessment</label><textarea class="form-control" data-field="assessment" rows="2" placeholder="Progress, concerns"></textarea></div>
                                <div class="anc-f span2"><label class="form-label">Plan</label><textarea class="form-control" data-field="plan" rows="2" placeholder="Next steps, when to review"></textarea></div>
                                <div class="anc-f"><label class="form-label">Initials / signature</label><input type="text" class="form-control" data-field="provider_initials" maxlength="30" placeholder="e.g. NM" /></div>
                                <div class="anc-f span2"><label class="form-label">Other observation</label><textarea class="form-control" data-field="observation" rows="1" placeholder="Optional"></textarea></div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <span class="mat-hint" id="survAlertCount" style="margin-right:auto;"></span>
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="saveSurvBtn"><i class="fas fa-check"></i> Save observation</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ================= JS: gynecological exams (Phase 1: app/api/maternity/gynecology.php, MVC) ================= -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const saveBtn = document.getElementById('saveExamBtn');
        const examTableBody = document.querySelector('#examTable tbody');
        const examModal = document.getElementById('examModal');
        const examTitle = document.getElementById('examModalLabel');
        let editingId = null;
        const membraneText = v => (String(v) === '1' ? 'Intact' : String(v) === '2' ? 'Ruptured' : '');

        const patientIdField = document.getElementById('patient_id');
        if (patientIdField && patientIdField.value) loadExistingExams(patientIdField.value);

        async function loadExistingExams(patientId) {
            try {
                const response = await fetch(`../app/api/maternity/gynecology.php?patient_id=${patientId}`);
                const result = await response.json();
                if (result.ok && Array.isArray(result.data)) {
                    examTableBody.innerHTML = '';
                    result.data.forEach((record, index) => {
                        const row = createTableRow(record, index + 1);
                        examTableBody.appendChild(row);
                        attachRowEvents(row);
                    });
                }
            } catch (err) { console.error('Error loading records:', err); }
        }

        function createTableRow(record, index) {
            const row = document.createElement('tr');
            row.dataset.id = record.id;
            row.innerHTML = `
                <td><input type="checkbox"></td>
                <td>${index}</td>
                <td>${record.sfh || ''}</td>
                <td>${record.fhr || ''}</td>
                <td>${record.contraction_sec || ''}</td>
                <td>${record.contraction_min || ''}</td>
                <td>${membraneText(record.state_mebrane)}</td>
                <td class="mat-row-actions">
                    <button type="button" class="btn btn-sm btn-light view-btn" title="View"><i class="fas fa-eye"></i></button>
                    <button type="button" class="btn btn-sm btn-light edit-btn" title="Edit"><i class="fas fa-edit"></i></button>
                    <button type="button" class="btn btn-sm btn-light delete-btn text-danger" title="Delete"><i class="fas fa-trash"></i></button>
                </td>`;
            return row;
        }

        saveBtn.addEventListener('click', async () => {
            const examForm = document.querySelector('#examModal #examForm');
            const inputs = examForm.querySelectorAll('input[data-field], select[data-field]');
            const formData = {};
            inputs.forEach(input => formData[input.dataset.field] = input.value || null);
            const payload = { patient_id: patientIdField ? patientIdField.value : null, data: formData };
            if (editingId) payload.id = editingId;
            saveBtn.disabled = true;
            try {
                const response = await fetch('../app/api/maternity/gynecology.php', {
                    method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload)
                });
                const result = await response.json();
                if (result.ok) {
                    if (editingId) {
                        const row = examTableBody.querySelector(`tr[data-id="${editingId}"]`);
                        if (row) {
                            row.querySelector('td:nth-child(3)').textContent = formData.sfh || '';
                            row.querySelector('td:nth-child(4)').textContent = formData.fhr || '';
                            row.querySelector('td:nth-child(5)').textContent = formData.contraction_sec || '';
                            row.querySelector('td:nth-child(6)').textContent = formData.contraction_min || '';
                            row.querySelector('td:nth-child(7)').textContent = membraneText(formData.state_mebrane);
                        }
                    } else {
                        const row = createTableRow({ ...formData, id: result.id }, examTableBody.children.length + 1);
                        examTableBody.appendChild(row);
                        attachRowEvents(row);
                    }
                    resetModal();
                    const modal = bootstrap.Modal.getInstance(examModal);
                    if (modal) modal.hide();
                } else {
                    alert('Error: ' + (result.error || 'Unknown error'));
                }
            } catch (err) {
                console.error(err);
                alert('Error saving data.');
            } finally {
                saveBtn.disabled = false;
                editingId = null;
            }
        });

        function fillExam(data, readOnly) {
            const inputs = examModal.querySelectorAll('input[data-field], select[data-field]');
            inputs.forEach(input => { input.value = data[input.dataset.field] ?? ''; input.disabled = readOnly; });
            saveBtn.style.display = readOnly ? 'none' : 'inline-block';
            examTitle.textContent = readOnly ? 'Gynecological exam (view)' : 'Edit gynecological exam';
            document.getElementById('ruptureDetails').style.display = String(data.state_mebrane) === '2' ? '' : 'none';
            document.getElementById('specify_presentation_container').style.display = String(data.feotus_presentation) === '4' ? '' : 'none';
            new bootstrap.Modal(examModal).show();
        }

        function attachRowEvents(row) {
            row.querySelector('.view-btn').addEventListener('click', async () => {
                editingId = null;
                try {
                    const res = await fetch(`../app/api/maternity/gynecology.php?id=${row.dataset.id}`);
                    const data = (await res.json()).data;
                    if (data && data.id) fillExam(data, true);
                } catch (e) { console.error(e); alert('Error loading record.'); }
            });
            row.querySelector('.edit-btn').addEventListener('click', async () => {
                editingId = row.dataset.id;
                try {
                    const res = await fetch(`../app/api/maternity/gynecology.php?id=${editingId}`);
                    const data = (await res.json()).data;
                    if (data && data.id) fillExam(data, false); else alert('Record not found.');
                } catch (e) { console.error(e); alert('Error loading record.'); }
            });
            row.querySelector('.delete-btn').addEventListener('click', async () => {
                if (!confirm('Delete this exam?')) return;
                try {
                    const response = await fetch('../app/api/maternity/gynecology.php?action=delete', {
                        method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ patient_id: patientIdField ? patientIdField.value : null, id: row.dataset.id })
                    });
                    const result = await response.json();
                    if (result.ok) row.remove(); else alert('Delete failed: ' + result.error);
                } catch (err) { console.error(err); alert('Error deleting record.'); }
            });
        }

        function resetModal() {
            examModal.querySelectorAll('input[data-field], select[data-field]').forEach(input => { input.value = ''; input.disabled = false; });
            saveBtn.style.display = 'inline-block';
            examTitle.textContent = 'Gynecological exam';
            document.getElementById('ruptureDetails').style.display = 'none';
            document.getElementById('specify_presentation_container').style.display = 'none';
        }
        // "Add exam" always starts clean (View/Edit fill the form themselves)
        document.getElementById('addExamBtn').addEventListener('click', () => { editingId = null; resetModal(); });

        const membranesSelect = document.getElementById('membranesSelect');
        const ruptureDetails = document.getElementById('ruptureDetails');
        membranesSelect.addEventListener('change', () => { ruptureDetails.style.display = membranesSelect.value === '2' ? '' : 'none'; });
        document.getElementById('foetus_presentation').addEventListener('change', function() {
            document.getElementById('specify_presentation_container').style.display = this.value === '4' ? '' : 'none';
        });
    });
    </script>

    <!-- ================= JS: labour surveillance (Phase 1: app/api/maternity/surveillance.php, MVC; WHO alert hints) ================= -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const API = '../app/api/maternity/surveillance.php';
        const saveBtn = document.getElementById('saveSurvBtn');
        const survTableBody = document.querySelector('#survTable tbody');
        const survEmpty = document.getElementById('survEmpty');
        const survModal = document.getElementById('survModal');
        const survTitle = document.getElementById('survModalLabel');
        const copyBtn = document.getElementById('survCopyPrev');
        const alertCount = document.getElementById('survAlertCount');
        let editingId = null;
        const patientId = document.getElementById('patient_id')?.value || null;
        const membraneText = v => (String(v) === '1' ? 'Ruptured' : String(v) === '2' ? 'Intact' : '');
        const stageText = v => (String(v) === '1' ? '1st' : String(v) === '2' ? '2nd' : '');
        const nowLocal = () => { const n = new Date(); return new Date(n.getTime() - n.getTimezoneOffset() * 60000).toISOString().slice(0, 16); };
        const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
        const num = v => (v === '' || v === null || v === undefined || isNaN(+v)) ? null : +v;

        // WHO LCG alert triggers (same rules as the guide page)
        const gradeAlert = v => ['++', '+++', '++++'].includes(v);
        const ALERT = {
            companion: v => v === 'N', pain_relief: v => v === 'N', oral_fluid: v => v === 'N', posture: v => v === 'SP',
            fhr: v => { v = num(v); return v !== null && (v < 110 || v >= 160); },
            fhr_deceleration: v => v === 'L',
            amniotic: (v, form) => {
                const color = form?.querySelector('[data-field="color_amniotic"]')?.value;
                const grade = form?.querySelector('[data-field="meconium_grade"]')?.value;
                return color === '3' || (color === '2' && grade === '+++');
            },
            fetal_position: v => v === 'OP' || v === 'OT',
            caput: v => v === '+++',
            molding: v => num(v) !== null && num(v) >= 3,
            heart_rate: v => { v = num(v); return v !== null && (v < 60 || v >= 120); },
            respirations: v => { v = num(v); return v !== null && (v < 12 || v >= 20); },
            bp_systolic: v => { v = num(v); return v !== null && (v < 80 || v >= 140); },
            bp_diastolic: v => { v = num(v); return v !== null && v >= 90; },
            temperature: v => { v = num(v); return v !== null && (v < 35 || v >= 37.5); },
            urine_protein: v => gradeAlert(v),
            urine_acetone: v => gradeAlert(v),
            urine_volume_ml_hr: v => { v = num(v); return v !== null && v < 30; },
            duration_min: v => { v = num(v); return v !== null && (v <= 2 || v > 5); },
            duration_sec: v => { v = num(v); return v !== null && (v < 20 || v > 60); },
        };
        function refreshAlerts() {
            let n = 0;
            survModal.querySelectorAll('[data-alert]').forEach(w => {
                const f = w.querySelector('[data-field]'); const bad = f && ALERT[w.dataset.alert] ? ALERT[w.dataset.alert](f.value, survModal) : false;
                w.classList.toggle('mat-alert', !!bad); if (bad) n++;
            });
            alertCount.textContent = n ? `${n} WHO alert trigger${n > 1 ? 's' : ''} in this observation` : '';
            syncStageFields();
        }
        function syncStageFields() {
            const stage = survModal.querySelector('[data-field="labour_stage"]');
            const cervix = survModal.querySelector('[data-field="cervical_duratation"]');
            if (!stage || !cervix) return;
            const second = stage.value === '2';
            cervix.disabled = second;
            cervix.closest('.anc-f')?.classList.toggle('mat-disabled', second);
            if (second && cervix.value !== '') cervix.value = '';
        }
        survModal.addEventListener('input', refreshAlerts);
        survModal.addEventListener('change', refreshAlerts);

        if (patientId) loadSurveillanceRecords(patientId);

        async function loadSurveillanceRecords(patientId) {
            try {
                const result = await (await fetch(`${API}?patient_id=${patientId}`)).json();
                survTableBody.innerHTML = '';
                if (result.ok && Array.isArray(result.data)) {
                    result.data.forEach((record, index) => { const row = createTableRow(record, index + 1); survTableBody.appendChild(row); attachRowEvents(row); });
                }
                survEmpty.style.display = survTableBody.children.length ? 'none' : '';
            } catch (err) { console.error('Error loading surveillance records:', err); }
        }

        function rowCells(r) {
            const bp = (r.bp_systolic || r.bp_diastolic) ? `${r.bp_systolic || '–'}/${r.bp_diastolic || '–'}` : '';
            const c = (k, v) => `<td class="${ALERT[k] && ALERT[k](v) ? 'mat-bad' : ''}">${esc(v ?? '')}</td>`;
            return `<td>${esc((r.done_on || '').replace('T', ' ').slice(0, 16))}</td><td>${stageText(r.labour_stage)}</td>` +
                c('fhr', r.fhr) + c('heart_rate', r.heart_rate) +
                `<td class="${(ALERT.bp_systolic(r.bp_systolic) || ALERT.bp_diastolic(r.bp_diastolic)) ? 'mat-bad' : ''}">${esc(bp)}</td>` +
                c('temperature', r.temperature) + c('duration_min', r.duration_min) +
                `<td>${esc(r.cervical_duratation ?? '')}</td><td>${esc(r.head_descent ?? '')}</td><td>${membraneText(r.state_membrane)}</td>`;
        }
        function createTableRow(record, index) {
            const row = document.createElement('tr');
            row.dataset.id = record.id;
            row.innerHTML = `<td>${index}</td>${rowCells(record)}
                <td class="mat-row-actions">
                    <button type="button" class="btn btn-sm btn-light view-btn" title="View"><i class="fas fa-eye"></i></button>
                    <button type="button" class="btn btn-sm btn-light edit-btn" title="Edit"><i class="fas fa-edit"></i></button>
                    <button type="button" class="btn btn-sm btn-light delete-btn text-danger" title="Delete"><i class="fas fa-trash"></i></button>
                </td>`;
            return row;
        }

        function collect() {
            const data = {};
            survModal.querySelectorAll('#survForm [data-field]').forEach(i => { data[i.dataset.field] = i.value === '' ? null : i.value; });
            return data;
        }

        saveBtn.addEventListener('click', async () => {
            const formData = collect();
            if (!formData.done_on) { alert('Done on is required.'); return; }
            const payload = { patient_id: patientId, data: formData };
            if (editingId) payload.id = editingId;
            saveBtn.disabled = true;
            try {
                const result = await (await fetch(API, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) })).json();
                if (result.ok) {
                    await loadSurveillanceRecords(patientId);      // re-sort by time
                    const m = bootstrap.Modal.getInstance(survModal); if (m) m.hide();
                    resetModal();
                } else {
                    alert('Not saved: ' + (result.error || 'Unknown error'));
                }
            } catch (err) { console.error(err); alert('Error saving data.'); }
            finally { saveBtn.disabled = false; editingId = null; }
        });

        function fillSurv(data, readOnly) {
            survModal.querySelectorAll('#survForm [data-field]').forEach(input => {
                let v = data[input.dataset.field] ?? '';
                if (input.type === 'datetime-local' && v) v = String(v).replace(' ', 'T').slice(0, 16);
                input.value = v; input.disabled = readOnly;
            });
            saveBtn.style.display = readOnly ? 'none' : 'inline-block';
            copyBtn.style.display = readOnly ? 'none' : '';
            survTitle.textContent = readOnly ? 'Labour observation (view)' : 'Edit labour observation';
            document.getElementById('ruptureDetails2').style.display = ['1', '3'].includes(String(data.state_membrane)) ? '' : 'none';
            refreshAlerts();
            new bootstrap.Modal(survModal).show();
        }

        async function getOne(id) {
            const r = await (await fetch(`${API}?id=${id}`)).json();
            return r.ok ? r.data : null;
        }
        function attachRowEvents(row) {
            row.querySelector('.view-btn').addEventListener('click', async () => {
                editingId = null;
                try { const d = await getOne(row.dataset.id); if (d) fillSurv(d, true); else alert('Record not found.'); }
                catch (err) { console.error(err); alert('Error loading record.'); }
            });
            row.querySelector('.edit-btn').addEventListener('click', async () => {
                editingId = row.dataset.id;
                try { const d = await getOne(editingId); if (d) fillSurv(d, false); else alert('Record not found.'); }
                catch (err) { console.error(err); alert('Error loading record.'); }
            });
            row.querySelector('.delete-btn').addEventListener('click', async () => {
                if (!confirm('Delete this observation?')) return;
                try {
                    const result = await (await fetch(`${API}?action=delete`, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ patient_id: patientId, id: row.dataset.id }) })).json();
                    if (result.ok) loadSurveillanceRecords(patientId); else alert('Not deleted: ' + (result.error || ''));
                } catch (err) { console.error(err); alert('Error deleting record.'); }
            });
        }

        // "Copy previous": the stable facts only — measurements are always fresh
        const COPY = ['labour_stage', 'companion', 'pain_relief', 'oral_fluid', 'posture', 'state_membrane', 'date_time_membrane', 'color_amniotic', 'meconium_grade', 'odor_amniotic', 'quanttity_amniotic', 'fetal_position', 'oxytocin', 'iv_fluids', 'medicine'];
        copyBtn.addEventListener('click', async () => {
            try {
                const r = await (await fetch(`${API}?patient_id=${patientId}&latest=1`)).json();
                if (!r.ok || !r.data) { alert('No previous observation to copy.'); return; }
                COPY.forEach(f => { const i = survModal.querySelector(`#survForm [data-field="${f}"]`); if (!i) return; let v = r.data[f] ?? ''; if (i.type === 'datetime-local' && v) v = String(v).replace(' ', 'T').slice(0, 16); i.value = v; i.dispatchEvent(new Event('change', { bubbles: true })); });
                document.getElementById('ruptureDetails2').style.display = ['1', '3'].includes(String(r.data.state_membrane)) ? '' : 'none';
                refreshAlerts();
            } catch (err) { console.error(err); alert('Could not read the previous observation.'); }
        });

        function resetModal() {
            survModal.querySelectorAll('#survForm [data-field]').forEach(input => { input.value = ''; input.disabled = false; });
            saveBtn.style.display = 'inline-block';
            copyBtn.style.display = '';
            survTitle.textContent = 'Labour observation';
            document.getElementById('ruptureDetails2').style.display = 'none';
            document.getElementById('surv_done_on').value = nowLocal();   // a new observation is "now"
            refreshAlerts();
        }
        document.getElementById('addSurvBtn').addEventListener('click', () => { editingId = null; resetModal(); });
        document.getElementById('surv_done_on').value = nowLocal();

        const membranesSelect = document.getElementById('membranesSelect2');
        const ruptureDetails = document.getElementById('ruptureDetails2');
        membranesSelect.addEventListener('change', () => { ruptureDetails.style.display = ['1', '3'].includes(membranesSelect.value) ? '' : 'none'; });
    });
    </script>

    <!-- ================= JS: conditional questions on the tab ================= -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // generic "show when Yes" (allergy)
        document.querySelectorAll('#hospitalization .show-conditional').forEach(select => {
            const target = document.getElementById(select.dataset.target);
            if (!target) return;
            const input = target.querySelector('input, select, textarea');
            function toggleVisibility(clear) {
                const show = select.value === 'yes';
                target.style.display = show ? '' : 'none';
                if (!show && clear && input) { input.value = ''; input.dispatchEvent(new Event('input')); }
            }
            select.addEventListener('change', () => toggleVisibility(true));
            toggleVisibility(false);
        });

        // alcohol / tobacco comment
        const alcoholSelect = document.getElementById('alcohol_tobacco');
        const commentGroup = document.getElementById('alcohol_tobacco_comment_group');
        function toggleComment() { commentGroup.style.display = alcoholSelect.value === 'yes' ? '' : 'none'; }
        alcoholSelect.addEventListener('change', toggleComment);
        toggleComment();

        // family planning branches
        const familyPlanningSelect = document.getElementById('family_planning');
        const whichMethodContainer = document.getElementById('which_method_container');
        const fpUserTypeContainer = document.getElementById('fp_user_type_container');
        const whichMethodSelect = document.getElementById('which_method');
        const fpUserType = document.getElementById('fp_user_type');
        function toggleFamilyPlanningFields(clearOnNo) {
            const show = familyPlanningSelect.value === '1';
            whichMethodContainer.style.display = show ? '' : 'none';
            fpUserTypeContainer.style.display = show ? '' : 'none';
            if (!show && clearOnNo) { whichMethodSelect.value = ''; fpUserType.value = ''; }
        }
        toggleFamilyPlanningFields(false);
        familyPlanningSelect.addEventListener('change', () => toggleFamilyPlanningFields(true));
    });
    </script>

    <!-- jump bar: scroll inside the care modal, not the page; no hash change -->
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const bar = document.getElementById('labJump'); if (!bar) return;
        bar.addEventListener('click', e => {
            const a = e.target.closest('a[href^="#"]'); if (!a) return;
            e.preventDefault();
            const el = document.getElementById(a.getAttribute('href').slice(1)); if (!el) return;
            el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            el.classList.add('mat-jump-hit'); setTimeout(() => el.classList.remove('mat-jump-hit'), 1600);
        });
    });
    </script>
</div>
