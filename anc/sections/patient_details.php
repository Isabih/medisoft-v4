<?php
require_once __DIR__ . '/_common.php';
require_once __DIR__ . '/../../link2.php';

$db = new Database();
$pdo = $db->connect();
$patient_id = get_patient_id();
?>

<div class="card anc-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Patient Details</span>
        <div class="d-flex gap-2">
            <button class="btn btn-sm btn-light anc-refresh" onclick="refreshAncPd()" type="button">Refresh</button>
        </div>
    </div>
    <div class="card-body two-col">
        <?php if (!$patient_id) { ?>
        <div class="alert alert-warning">
            <strong>No patient selected.</strong> Please select a patient to start ANC.
        </div>
        <?php return;
        }
        // Patient identity is already shown in the consultation header above, so the
        // read-only identity block is not repeated here -- only a guard remains.
        if ($patient_id) {
            $stmt = $pdo->prepare("SELECT patient_id FROM patients WHERE patient_id = ?");
            $stmt->execute([$patient_id]);
            if (!$stmt->fetch()) {
                echo '<div class="alert alert-danger">Patient not found in base table.</div>';
            }
        }
        ?>

        <div id="anc-pd-form-wrap" class="mt-1" style="display:block;">
            <form id="form-anc-patient-details" class="two-col">
                <input type="hidden" name="anc_patient_details_id" value="">
                <input type="hidden" name="patient_id" value="<?= (int)$patient_id ?>">

                <!-- ===== Group: Visit & pregnancy (the core ANC fields) ===== -->
                <div class="anc-grp">
                    <div class="anc-grp-h">Visit &amp; pregnancy</div>
                    <div class="anc-grid">
                        <div class="anc-f">
                            <label class="form-label">Visit date</label>
                            <input type="date" value="<?= date('Y-m-d') ?>" name="visit_date" class="form-control"
                                <?php if ($discharged === true) echo 'disabled'; ?> required>
                        </div>
                        <div class="anc-f">
                            <label class="form-label">Gravida (G)&nbsp;<font color="red">*</font></label>
                            <input type="number" name="gravida" id="gravida" class="form-control" min="0"
                                <?php if ($discharged === true) echo 'disabled'; ?> required>
                        </div>
                        <div class="anc-f">
                            <label class="form-label">LMP date</label>
                            <input type="date" name="lmp_date" id="lmp_date" class="form-control"
                                <?php if ($discharged === true) echo 'disabled'; ?> required>
                        </div>
                        <div class="anc-f anc-auto">
                            <label class="form-label">Pregnancy week(s)</label>
                            <input type="number" name="pregnancy_weeks" id="pregnancy_weeks" class="form-control" readonly>
                        </div>
                        <div class="anc-f anc-auto">
                            <label class="form-label">EDD date</label>
                            <input type="date" name="edd_date" id="edd_date" class="form-control" readonly>
                        </div>
                    </div>
                </div>

                <!-- ===== Conditional: obstetric history (shown when Gravida > 1) ===== -->
                <div id="previousPregnancySection" class="row anc-branch" style="display:none;">
                    <div class="anc-grp-h full">Obstetric history
                        <span class="anc-grp-hint">for a repeat pregnancy (Gravida more than 1)</span>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Age of last born (years)&nbsp;<font color="red">*</font></label>
                        <input type="number" name="age_of_last_born" id="age_last_born" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required>
                    </div>
                    <div class="col-md-4 anc-auto">
                        <label class="form-label">Months since last born&nbsp;<font color="red">*</font></label>
                        <input type="number" name="months_since_last_born" id="months_last_born"
                            class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Term deliveries&nbsp;<font color="red">*</font></label>
                        <input type="number" name="term_deliveries" id="term_deliveries" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Premature deliveries&nbsp;<font color="red">*</font></label>
                        <input type="number" name="premature_deliveries" id="premature_deliveries"
                            class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Alive children&nbsp;<font color="red">*</font></label>
                        <input type="number" name="alive_children" id="alive_children" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Number of abortions&nbsp;<font color="red">*</font></label>
                        <input type="number" name="abortions" id="abortions" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required>
                    </div>
                    <div class="col-md-4 anc-auto">
                        <label class="form-label">Parity with alive births</label>
                        <input type="number" id="parity_with_alive_births" name="parity_with_alive_births"
                            class="form-control" readonly>
                    </div>
                </div>

                <!-- ===== Group: Woman ===== -->
                <div class="anc-grp">
                    <div class="anc-grp-h">Woman</div>
                    <div class="anc-grid">
                        <div class="anc-f">
                            <label class="form-label">Religion</label>
                            <select name="religion_select" id="religion_select" class="form-control"
                                <?php if ($discharged === true) echo 'disabled'; ?>>
                                <option value="">-- Select --</option>
                                <option value="Catholic">Catholic</option>
                                <option value="Adventist">Adventist</option>
                                <option value="Pentecost">Pentecost</option>
                                <option value="Protestant">Protestant</option>
                                <option value="Islam">Islam</option>
                                <option value="Other">Other</option>
                            </select>
                            <input type="text" name="religion_other" id="religion_other" class="form-control mt-2"
                                placeholder="Please specify" style="display:none;" disabled>
                            <input type="hidden" name="religion" id="religion_final" value="">
                        </div>
                        <div class="anc-f">
                            <label class="form-label">Marital status</label>
                            <select name="marital_status" class="form-control"
                                <?php if ($discharged === true) echo 'disabled'; ?>>
                                <option value="">-- Select --</option>
                                <option>Single</option>
                                <option>Married</option>
                                <option>Separated</option>
                                <option>Divorced</option>
                                <option>Cohabitant</option>
                            </select>
                        </div>
                        <div class="anc-f">
                            <label class="form-label">Blood group</label>
                            <select name="blood_group" class="form-control"
                                <?php if ($discharged === true) echo 'disabled'; ?>>
                                <option value="">-- Select --</option>
                                <option>A+</option>
                                <option>A-</option>
                                <option>B+</option>
                                <option>B-</option>
                                <option>AB+</option>
                                <option>AB-</option>
                                <option>O+</option>
                                <option>O-</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- ===== Group: Partner ===== -->
                <div class="anc-grp">
                    <div class="anc-grp-h">Partner</div>
                    <div class="anc-grid">
                        <div class="anc-f">
                            <label class="form-label">Accompanied by partner</label>
                            <select name="accompanied_by_partner" id="accompanied_by_partner" class="form-control" required>
                                <option value="">-- Select --</option>
                                <option value="1">Yes</option>
                                <option value="0">No</option>
                            </select>
                        </div>
                    </div>

                    <!-- Partner details (shown when accompanied = Yes) -->
                    <div id="partnerSection" class="row anc-branch" style="display:none;">
                        <div class="col-md-6">
                            <label id="partner_label" class="form-label">Partner</label>
                            <!-- 7 Oct 2026 (Festus: "the name or ID should be fetched from the DB and linked dynamically"):
                                 the partner is a registered patient. The visible box searches the host register
                                 (care/api/patient_search.php — name, UPID or patient #); the pick stores his patient id in
                                 anc_patient_details.partner_name, which is what the host's own ClientController::readByIdANC
                                 joins to patients.patient_id (partner_fullname). No DB change. The id also feeds the partner
                                 tables of Investigation / Treatment / Consumables (#partner_id). -->
                            <div class="anc-partner">
                                <input type="text" id="partner_search" class="form-control" autocomplete="off" spellcheck="false"
                                       placeholder="Search by name, UPID or patient # (he must be registered at Reception)">
                                <div id="partner_results" class="anc-partner-results" hidden></div>
                                <div id="partner_card" class="anc-partner-card" hidden></div>
                                <div id="partner_note" class="anc-field-note" hidden></div>
                            </div>
                            <input type="hidden" name="partner_name" id="partner_id" value="<?= htmlspecialchars((string) ($partner_id ?? '')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Partner HIV status</label>
                            <select name="partner_hiv_status" id="partner_hiv_status" class="form-control">
                                <option value="">-- Select --</option>
                                <option value="Negative">Negative</option>
                                <option value="Positive">Positive</option>
                                <option value="Unknown">Unknown</option>
                            </select>
                        </div>

                        <!-- Partner HIV positive details -->
                        <div id="partnerPositiveSection" class="row mt-2" style="display:none;">
                            <div class="col-md-4">
                                <label class="form-label">Partner HIV status type</label>
                                <select name="partner_hiv_type" class="form-control">
                                    <option value="">-- Select --</option>
                                    <option value="known">Known</option>
                                    <option value="new">New</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Partner on ART?</label>
                                <select name="partner_on_art" id="partner_on_art" class="form-control">
                                    <option value="">-- Select --</option>
                                    <option value="1">Yes</option>
                                    <option value="0">No</option>
                                </select>
                            </div>
                            <div id="partnerArtDateSection" class="col-md-4" style="display:none;">
                                <label class="form-label">Partner ART start date</label>
                                <input type="date" name="partner_art_start_date" class="form-control">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-3 d-flex gap-2">
                    <button class="btn btn-primary mx-2" type="submit">Save</button>
                    <button class="btn btn-outline-secondary" type="button" onclick="hideAncPdForm()">Cancel</button>
                </div>
            </form>
        </div>

        <hr />
        <div class="mt-2">
            <button class="btn btn-outline-primary" type="button" onclick="showAncPdForm('add')">ADD New Visit</button>
        </div>
        <hr>
        <div class="form-section-title">Existing entries</div>
        <div class="table-responsive">
            <table class="table table-sm table-striped align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Visit Date</th>
                        <th>Gravida</th>
                        <th>Abortions</th>
                        <th>Blood Group</th>
                        <th>Marital</th>
                        <th>Religion</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="tbl-anc-patient-details-body"></tbody>
            </table>
        </div>

        <div class="modal fade" id="ancDetailsModal" tabindex="-1">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content shadow-lg border-0">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title">ANC Patient Details</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <h6 class="text-primary mb-3">Visit Summary</h6>
                        <div id="anc-details-body"></div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>


<!-- calculating age in moths -->

<script src="../anc/assets/js/sections/patient_details.js?v=1"></script>
