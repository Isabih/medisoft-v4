<?php /** HPV lab results + Breast US request / report */ ?>
<div class="hz-cancer-pane" id="hpvPane" data-form="hpv">
    <h3>Oncology Screening Lab Results (HPV)</h3>
    <p class="hz-cancer-note">Specimen detail and genotype panel. Optional <code>lab_order_id</code> links to an existing host laboratory order from the Consultation → Exams tab.</p>
    <div class="hz-cancer-grid">
        <div class="hz-cancer-field">
            <label>Specimen code</label>
            <input type="text" class="form-control form-control-sm" data-h="specimen_code" placeholder="Fosaid/year/annual_registration_number">
        </div>
        <div class="hz-cancer-field">
            <label>Sampling method</label>
            <select class="form-select form-select-sm" data-h="sampling_method">
                <option value="">—</option>
                <option value="provider">Provider collected</option>
                <option value="self">Self collected</option>
            </select>
        </div>
        <div class="hz-cancer-field">
            <label>HPV result</label>
            <select class="form-select form-select-sm" data-h="result">
                <option value="">—</option>
                <option value="positive">HPV Positive</option>
                <option value="negative">HPV Negative</option>
                <option value="failed">Failed results</option>
            </select>
        </div>
        <div class="hz-cancer-field">
            <label>Lab order id (optional)</label>
            <input type="number" min="1" class="form-control form-control-sm" data-h="lab_order_id" placeholder="orders.id">
        </div>
    </div>
    <div class="hz-cancer-hide" data-show-when="result=positive" id="hpvGenoBlock">
        <h4>Genotypes (if positive)</h4>
        <div class="hz-cancer-checks">
            <?php foreach (['16','18','31','33','35','39','45','51','52','53','56','58','59','66','68','73','82','other_hr'] as $g): ?>
            <label><input type="checkbox" data-h-geno="<?= htmlspecialchars($g) ?>"> HPV <?= $g === 'other_hr' ? 'Other HR' : $g ?></label>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="hz-cancer-actions">
        <button type="button" class="btn btn-primary btn-sm" id="btnSaveHpv">Save HPV lab result</button>
        <span class="hz-cancer-status" id="hpvStatus"></span>
    </div>
</div>

<div class="hz-cancer-pane" id="usReqPane" data-form="us_request">
    <h3>Breast Ultrasound Request</h3>
    <p class="hz-cancer-note">Built from the radiology request pattern under Breast. Optional <code>rad_order_id</code> links a host radiology/US order.</p>
    <div class="hz-cancer-grid">
        <div class="hz-cancer-field">
            <label>Prior imaging exams?</label>
            <select class="form-select form-select-sm" data-ur="prior_imaging"><option value="">—</option><option value="yes">Yes</option><option value="no">No</option></select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="prior_imaging=yes">
            <label>Prior modality</label>
            <select class="form-select form-select-sm" data-ur="prior_modality">
                <option value="">—</option>
                <option value="ct">CT Scan</option>
                <option value="mri">MRI</option>
                <option value="mammo">Mammography</option>
                <option value="breast_us">Breast Ultrasound</option>
            </select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="prior_imaging=yes">
            <label>Prior exam date</label>
            <input type="date" class="form-control form-control-sm" data-ur="prior_date">
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="prior_imaging=yes">
            <label>Prior results</label>
            <textarea class="form-control form-control-sm" rows="2" data-ur="prior_results"></textarea>
        </div>
        <div class="hz-cancer-field">
            <label>Pregnant?</label>
            <select class="form-select form-select-sm" data-ur="pregnant"><option value="">—</option><option value="yes">Yes</option><option value="no">No</option></select>
        </div>
        <div class="hz-cancer-field">
            <label>Lactating?</label>
            <select class="form-select form-select-sm" data-ur="lactating"><option value="">—</option><option value="yes">Yes</option><option value="no">No</option></select>
        </div>
        <div class="hz-cancer-field">
            <label>Confirmed current breast cancer?</label>
            <select class="form-select form-select-sm" data-ur="known_cancer"><option value="">—</option><option value="yes">Yes</option><option value="no">No</option></select>
        </div>
        <div class="hz-cancer-field">
            <label>Laterality</label>
            <select class="form-select form-select-sm" data-ur="laterality"><option value="">—</option><option value="left">Left</option><option value="right">Right</option><option value="bilateral">Bilateral</option></select>
        </div>
        <div class="hz-cancer-field" style="grid-column:1/-1">
            <label>Indication (all that apply)</label>
            <div class="hz-cancer-checks">
                <?php foreach (['mass' => 'Breast mass/lump', 'focal_pain' => 'Focal pain', 'nipple_discharge' => 'Nipple discharge', 'fu_mass' => 'Follow-up of mass', 'skin' => 'Skin changes', 'axillary' => 'Axillary lesion', 'other' => 'Other'] as $k => $lab): ?>
                <label><input type="checkbox" data-ur-check="indication.<?= $k ?>"> <?= $lab ?></label>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="hz-cancer-field"><label>Other indication</label><input type="text" class="form-control form-control-sm" data-ur="indication_other"></div>
        <div class="hz-cancer-field">
            <label>Radiology order id (optional)</label>
            <input type="number" min="1" class="form-control form-control-sm" data-ur="rad_order_id" placeholder="orders.id">
        </div>
    </div>
    <div class="hz-cancer-actions">
        <button type="button" class="btn btn-primary btn-sm" id="btnSaveUsReq">Save US request</button>
        <span class="hz-cancer-status" id="usReqStatus"></span>
    </div>
</div>

<div class="hz-cancer-pane" id="usRepPane" data-form="us_report">
    <h3>Diagnostic Breast Ultrasound Report</h3>
    <div class="hz-cancer-grid">
        <div class="hz-cancer-field">
            <label>Breast lesion?</label>
            <select class="form-select form-select-sm" data-up="breast_lesion"><option value="">—</option><option value="yes">Yes</option><option value="no">No</option></select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="breast_lesion=yes">
            <label>Lesion side</label>
            <select class="form-select form-select-sm" data-up="lesion_side"><option value="">—</option><option value="left">Left</option><option value="right">Right</option></select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="breast_lesion=yes">
            <label>Clock location</label>
            <input type="text" class="form-control form-control-sm" data-up="lesion_clock">
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="breast_lesion=yes">
            <label>Cm from nipple</label>
            <input type="number" step="0.1" class="form-control form-control-sm" data-up="lesion_from_nipple">
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="breast_lesion=yes">
            <label>Size RAD × AP × ARAD (cm)</label>
            <input type="text" class="form-control form-control-sm" data-up="lesion_size" placeholder="e.g. 1.2 x 1.0 x 0.8">
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="breast_lesion=yes">
            <label>Intramammary LN?</label>
            <select class="form-select form-select-sm" data-up="intramammary_ln"><option value="">—</option><option value="yes">Yes</option><option value="no">No</option></select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="breast_lesion=yes">
            <label>Shape</label>
            <select class="form-select form-select-sm" data-up="shape"><option value="">—</option><option value="oval">Oval</option><option value="lobular">Lobular</option><option value="round">Round</option><option value="irregular">Irregular</option></select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="breast_lesion=yes">
            <label>Margins</label>
            <select class="form-select form-select-sm" data-up="margins"><option value="">—</option><option value="circumscribed">Circumscribed</option><option value="indistinct">Indistinct</option><option value="angular">Angular</option><option value="microlobulated">Micro lobulated</option><option value="spiculated">Spiculated</option></select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="breast_lesion=yes">
            <label>Echo pattern</label>
            <select class="form-select form-select-sm" data-up="echo"><option value="">—</option><option value="anechoic">Anechoic</option><option value="hypoechoic">Hypoechoic</option><option value="isoechoic">Isoechoic</option><option value="hyperechoic">Hyperechoic</option><option value="mixed">Mixed solid/cystic</option><option value="heterogeneous">Heterogeneous</option></select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="breast_lesion=yes">
            <label>Posterior features</label>
            <select class="form-select form-select-sm" data-up="posterior"><option value="">—</option><option value="none">None</option><option value="enhancement">Enhancement</option><option value="shadowing">Shadowing</option><option value="combined">Combined</option></select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="breast_lesion=yes">
            <label>Orientation</label>
            <select class="form-select form-select-sm" data-up="orientation"><option value="">—</option><option value="parallel">Parallel</option><option value="not_parallel">Not parallel</option></select>
        </div>
        <div class="hz-cancer-field">
            <label>Axillary lesion?</label>
            <select class="form-select form-select-sm" data-up="axillary_lesion"><option value="">—</option><option value="yes">Yes</option><option value="no">No</option></select>
        </div>
        <div class="hz-cancer-field">
            <label class="req">BI-RADS category</label>
            <select class="form-select form-select-sm" data-up="birads">
                <option value="">—</option>
                <option value="0">0 – Needs additional imaging</option>
                <option value="1">1 – Negative</option>
                <option value="2">2 – Benign</option>
                <option value="3">3 – Probably benign</option>
                <option value="4">4 – Suspicious</option>
                <option value="5">5 – Highly suggestive of malignancy</option>
                <option value="6">6 – Known biopsy-proven malignancy</option>
            </select>
        </div>
        <div class="hz-cancer-field" style="grid-column:1/-1">
            <label>Follow-up recommendation</label>
            <div class="hz-cancer-checks">
                <?php foreach (['referral_imaging' => 'Referral for further imaging', 'no_imaging' => 'No imaging follow-up', 'aspiration' => 'Aspiration or drainage', 'clinical' => 'Clinical management', 'biopsy' => 'Biopsy needed'] as $k => $lab): ?>
                <label><input type="checkbox" data-up-check="rec.<?= $k ?>"> <?= $lab ?></label>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="hz-cancer-field"><label>US follow-up (months)</label><input type="number" min="1" class="form-control form-control-sm" data-up="us_fu_months"></div>
        <div class="hz-cancer-field"><label>Other recommendations</label><input type="text" class="form-control form-control-sm" data-up="other_rec"></div>
        <div class="hz-cancer-field"><label>Assessment notes</label><textarea class="form-control form-control-sm" rows="2" data-up="assessment_notes"></textarea></div>
    </div>
    <div class="hz-cancer-actions">
        <button type="button" class="btn btn-primary btn-sm" id="btnSaveUsRep">Save US report</button>
        <span class="hz-cancer-status" id="usRepStatus"></span>
    </div>
</div>
