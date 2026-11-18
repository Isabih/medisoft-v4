<?php /** Breast Cancer Early Detection / CBE form */ ?>
<div class="hz-cancer-pane" id="breastPane" data-form="breast">
    <h3>Breast Cancer Early Detection</h3>
    <div class="hz-cancer-warn hz-cancer-hide" id="breastWarn"></div>

    <h4>Entry</h4>
    <div class="hz-cancer-grid">
        <div class="hz-cancer-field">
            <label class="req">Entry mode</label>
            <select class="form-select form-select-sm" data-b="entry_mode">
                <option value="">—</option>
                <option value="voluntary">Voluntary checkup / screening</option>
                <option value="referred_hf">Referred from Health Facility</option>
                <option value="followup">Follow-up</option>
            </select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="entry_mode=referred_hf">
            <label class="req">Reason for referral in</label>
            <select class="form-select form-select-sm" data-b="referral_in_reason">
                <option value="">—</option>
                <option value="further_management">Further management</option>
                <option value="imaging">Imaging</option>
                <option value="biopsy">Biopsy</option>
                <option value="other">Other reasons</option>
            </select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="entry_mode=followup">
            <label class="req">Reason for breast follow-up</label>
            <select class="form-select form-select-sm" data-b="followup_reason">
                <option value="">—</option>
                <option value="post_treatment">Post treatment</option>
                <option value="ultrasound_fu">Ultrasound follow-up</option>
                <option value="other">Others</option>
            </select>
        </div>
        <div class="hz-cancer-field">
            <label class="req">Service / unit</label>
            <select class="form-select form-select-sm" data-b="service_unit">
                <option value="">—</option>
                <option value="hiv">HIV clinic</option>
                <option value="opd">OPD</option>
                <option value="fp">Family planning</option>
                <option value="vaccination">Vaccination</option>
                <option value="anc">ANC</option>
                <option value="wced">WCED Clinic</option>
                <option value="other">Other</option>
            </select>
        </div>
    </div>

    <h4>History</h4>
    <div class="hz-cancer-grid">
        <div class="hz-cancer-field">
            <label>Family history of breast cancer</label>
            <select class="form-select form-select-sm" data-b="family_hx"><option value="">—</option><option value="yes">Yes</option><option value="no">No</option><option value="unknown">Unknown</option></select>
        </div>
        <div class="hz-cancer-field">
            <label class="req">HIV status</label>
            <select class="form-select form-select-sm" data-b="hiv_status"><option value="">—</option><option value="positive">Positive</option><option value="negative">Negative</option></select>
        </div>
        <div class="hz-cancer-field">
            <label>Currently pregnant?</label>
            <select class="form-select form-select-sm" data-b="pregnant"><option value="">—</option><option value="yes">Yes</option><option value="no">No</option></select>
        </div>
        <div class="hz-cancer-field">
            <label>Currently breastfeeding?</label>
            <select class="form-select form-select-sm" data-b="breastfeeding"><option value="">—</option><option value="yes">Yes</option><option value="no">No</option></select>
        </div>
    </div>

    <h4>Clinical breast examination</h4>
    <div class="hz-cancer-grid">
        <div class="hz-cancer-field">
            <label class="req">Reason for breast exam</label>
            <select class="form-select form-select-sm" data-b="exam_reason">
                <option value="">—</option>
                <option value="screening">Screening (no symptoms)</option>
                <option value="complaints">Breast Complaints</option>
            </select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="exam_reason=complaints" style="grid-column:1/-1">
            <label>Complaints (check all that apply)</label>
            <div class="hz-cancer-checks" id="breastComplaints">
                <?php foreach (['breast_pain' => 'Breast pain', 'breast_mass' => 'Breast mass', 'nipple_retraction' => 'Nipple retraction', 'nipple_discharge' => 'Nipple discharge', 'breast_wound' => 'Breast wound', 'skin_changes' => 'Skin changes', 'other' => 'Other'] as $k => $lab): ?>
                <label><input type="checkbox" data-b-check="complaints.<?= $k ?>"> <?= htmlspecialchars($lab) ?></label>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="hz-cancer-field">
            <label class="req">CBE findings</label>
            <select class="form-select form-select-sm" data-b="cbe_finding">
                <option value="">—</option>
                <option value="normal">Normal</option>
                <option value="abnormal">Abnormal</option>
            </select>
        </div>
    </div>

    <div class="hz-cancer-hide" data-show-when="cbe_finding=abnormal" id="breastAbnormalBlock">
        <h4>Abnormal findings</h4>
        <div id="breastMasses">
            <div class="hz-cancer-mass" data-mass="0">
                <strong>Mass 1</strong>
                <div class="hz-cancer-grid">
                    <div class="hz-cancer-field"><label>Side</label>
                        <select class="form-select form-select-sm" data-b="masses.0.side"><option value="">—</option><option value="left">Left</option><option value="right">Right</option></select>
                    </div>
                    <div class="hz-cancer-field"><label>Clock face</label><input type="text" class="form-control form-control-sm" data-b="masses.0.clock" placeholder="e.g. 2:00"></div>
                    <div class="hz-cancer-field"><label>Cm from nipple</label><input type="number" step="0.1" class="form-control form-control-sm" data-b="masses.0.from_nipple"></div>
                    <div class="hz-cancer-field"><label>Size (cm)</label><input type="text" class="form-control form-control-sm" data-b="masses.0.size" placeholder="e.g. 2 x 1.5"></div>
                </div>
            </div>
        </div>
        <button type="button" class="btn btn-sm btn-outline-secondary mb-2" id="btnAddMass">Add mass</button>
        <div class="hz-cancer-grid">
            <div class="hz-cancer-field">
                <label>Skin changes</label>
                <div class="hz-cancer-checks">
                    <label><input type="checkbox" data-b-check="skin.peau"> Peau d’orange</label>
                    <label><input type="checkbox" data-b-check="skin.redness"> Redness</label>
                    <label><input type="checkbox" data-b-check="skin.rashes"> Rashes</label>
                </div>
            </div>
            <div class="hz-cancer-field">
                <label>Nipple retraction</label>
                <select class="form-select form-select-sm" data-b="nipple_retraction"><option value="">—</option><option value="yes">Yes</option><option value="no">No</option></select>
            </div>
            <div class="hz-cancer-field">
                <label>Nipple discharge</label>
                <select class="form-select form-select-sm" data-b="nipple_discharge"><option value="">—</option><option value="yes">Yes</option><option value="no">No</option></select>
            </div>
            <div class="hz-cancer-field hz-cancer-hide" data-show-when="nipple_discharge=yes">
                <label>Discharge type</label>
                <div class="hz-cancer-checks">
                    <?php foreach (['blood' => 'Blood', 'pus' => 'Pus', 'milk' => 'Breast milk', 'watery' => 'Watery', 'yellow' => 'Yellowish'] as $k => $lab): ?>
                    <label><input type="checkbox" data-b-check="discharge.<?= $k ?>"> <?= $lab ?></label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="hz-cancer-field" style="grid-column:1/-1">
                <label>Lymph nodes</label>
                <div class="hz-cancer-grid">
                    <?php foreach (['cervical' => 'Cervical', 'supraclavicular' => 'Supraclavicular', 'infraclavicular' => 'Infraclavicular', 'axillary' => 'Axillary'] as $k => $lab): ?>
                    <div class="hz-cancer-field">
                        <label><?= $lab ?></label>
                        <select class="form-select form-select-sm" data-b="lymph.<?= $k ?>">
                            <option value="">—</option><option value="left">Left</option><option value="right">Right</option><option value="both">Both</option>
                        </select>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="hz-cancer-field">
                <label>Breast pain / tenderness</label>
                <select class="form-select form-select-sm" data-b="breast_pain"><option value="">—</option><option value="yes">Yes</option><option value="no">No</option></select>
            </div>
            <div class="hz-cancer-field"><label>Other findings</label><input type="text" class="form-control form-control-sm" data-b="other_findings"></div>
        </div>
    </div>

    <h4>Clinical diagnosis &amp; management</h4>
    <div class="hz-cancer-grid">
        <div class="hz-cancer-field">
            <label class="req">Clinical diagnosis</label>
            <select class="form-select form-select-sm" data-b="clinical_diagnosis">
                <option value="">—</option>
                <option value="normal">Normal breast</option>
                <option value="pain_only">Breast pain only</option>
                <option value="mastitis">Mastitis</option>
                <option value="abscess">Abscess</option>
                <option value="eczema">Eczema</option>
                <option value="mass">Breast mass</option>
                <option value="other">Other</option>
            </select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="clinical_diagnosis=other">
            <label>Specify diagnosis</label>
            <input type="text" class="form-control form-control-sm" data-b="diagnosis_other">
        </div>
        <div class="hz-cancer-field">
            <label>Breast ultrasound requested?</label>
            <select class="form-select form-select-sm" data-b="us_requested"><option value="">—</option><option value="1">Yes</option><option value="0">No</option></select>
        </div>
        <div class="hz-cancer-field" style="grid-column:1/-1">
            <label>Management / recommendation</label>
            <div class="hz-cancer-checks">
                <?php foreach (['reassurance' => 'Reassurance', 'medications' => 'Medications provided', 'referral_imaging' => 'Referral for further imaging', 'no_imaging_fu' => 'No imaging follow-up needed', 'aspiration' => 'Aspiration of cyst', 'drainage' => 'Drainage of abscess', 'dressing' => 'Dressing', 'biopsy_needed' => 'Breast biopsy needed'] as $k => $lab): ?>
                <label><input type="checkbox" data-b-check="mgmt.<?= $k ?>"> <?= $lab ?></label>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when-check="mgmt.biopsy_needed">
            <label>Type of biopsy</label>
            <select class="form-select form-select-sm" data-b="biopsy_type">
                <option value="">—</option>
                <option value="fna">FNA</option>
                <option value="cnb">CNB</option>
                <option value="us_cnb">Ultrasound guided CNB</option>
                <option value="excisional">Excisional biopsy</option>
            </select>
        </div>
        <div class="hz-cancer-field"><label>US follow-up (months)</label><input type="number" min="1" class="form-control form-control-sm" data-b="us_fu_months"></div>
        <div class="hz-cancer-field"><label>Medications detail</label><input type="text" class="form-control form-control-sm" data-b="medications_detail"></div>
        <div class="hz-cancer-field"><label>Other recommendations</label><input type="text" class="form-control form-control-sm" data-b="other_recommendations"></div>
    </div>

    <h4>Breast disposition</h4>
    <div class="hz-cancer-grid">
        <div class="hz-cancer-field">
            <label class="req">Disposition</label>
            <select class="form-select form-select-sm" data-b="disposition">
                <option value="">—</option>
                <option value="discharged">Discharged</option>
                <option value="followup_this">Follow-up at this health facility</option>
                <option value="followup_other">Follow-up at another health facility</option>
                <option value="internal_transfer">Internal transfer</option>
                <option value="referred">Referred</option>
            </select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="disposition=internal_transfer">
            <label>Transfer service / unit</label>
            <input type="text" class="form-control form-control-sm" data-b="transfer_service">
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="disposition=referred|followup_other">
            <label>Referred to (facility)</label>
            <input type="text" class="form-control form-control-sm" data-b="referred_facility">
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="disposition=referred">
            <label>Reason for referral</label>
            <select class="form-select form-select-sm" data-b="referral_out_reason">
                <option value="">—</option>
                <option value="further_management">Further management</option>
                <option value="imaging">Imaging</option>
                <option value="biopsy">Biopsy</option>
                <option value="other">Other</option>
            </select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-hide-when="disposition=discharged|internal_transfer">
            <label>Next appointment</label>
            <input type="date" class="form-control form-control-sm" data-b="next_appointment">
        </div>
    </div>

    <div class="hz-cancer-actions">
        <button type="button" class="btn btn-primary btn-sm" id="btnSaveBreast">Save breast encounter</button>
        <span class="hz-cancer-status" id="breastStatus"></span>
    </div>
</div>
