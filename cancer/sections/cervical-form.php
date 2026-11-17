<?php
/** Cervical cancer screening / follow-up encounter form (MoH / eBuzima). */
?>
<div class="hz-cancer-pane" id="cervicalPane" data-form="cervical">
    <h3>Cervical Cancer Screening Encounter</h3>
    <div class="hz-cancer-warn hz-cancer-hide" id="cervicalWarn"></div>

    <h4>Entry</h4>
    <div class="hz-cancer-grid">
        <div class="hz-cancer-field">
            <label class="req">Entry mode</label>
            <select class="form-select form-select-sm" name="entry_mode" data-c="entry_mode">
                <option value="">—</option>
                <option value="voluntary">Voluntary checkup / screening</option>
                <option value="referred_hp">Referred from Health Post</option>
                <option value="followup">Follow-up</option>
            </select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="entry_mode=referred_hp">
            <label>Health Post / referral-in reason</label>
            <select class="form-select form-select-sm" data-c="referral_in_reason">
                <option value="">—</option>
                <option value="suspected_cancer">Suspected cancer</option>
                <option value="thermal">Thermal ablation</option>
                <option value="cryotherapy">Cryotherapy</option>
                <option value="leep">LEEP</option>
                <option value="other">Other reasons</option>
            </select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="entry_mode=followup">
            <label class="req">Follow-up reason</label>
            <select class="form-select form-select-sm" data-c="followup_reason">
                <option value="">—</option>
                <option value="triage">Triage</option>
                <option value="post_treatment">Post treatment follow-up</option>
                <option value="hpv_plus_2y">HPV+ follow-up at 2 years</option>
            </select>
        </div>
        <div class="hz-cancer-field">
            <label class="req">Service / unit</label>
            <select class="form-select form-select-sm" data-c="service_unit">
                <option value="">—</option>
                <option value="hiv">HIV clinic</option>
                <option value="opd">OPD</option>
                <option value="fp">Family planning</option>
                <option value="vaccination">Vaccination</option>
                <option value="anc">ANC</option>
                <option value="wced">WCED Clinic</option>
                <option value="community">Community (CBSC)</option>
                <option value="other">Other</option>
            </select>
        </div>
    </div>

    <h4>History</h4>
    <div class="hz-cancer-grid">
        <div class="hz-cancer-field">
            <label class="req">Screened for cervical cancer in the past</label>
            <select class="form-select form-select-sm" data-c="past_screened">
                <option value="">—</option>
                <option value="yes">Yes</option>
                <option value="no">No</option>
            </select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="past_screened=yes">
            <label>Past screening method</label>
            <select class="form-select form-select-sm" data-c="past_method">
                <option value="">—</option>
                <option value="via">VIA</option>
                <option value="pap">Pap smear</option>
                <option value="hpv">HPV DNA test</option>
                <option value="hybrid">Hybrid (VIA and HPV)</option>
            </select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="past_screened=yes">
            <label>Result of past screening</label>
            <select class="form-select form-select-sm" data-c="past_result">
                <option value="">—</option>
                <option value="positive">Positive</option>
                <option value="negative">Negative</option>
                <option value="not_received">Results not received</option>
            </select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="past_result=positive">
            <label>Treatment performed?</label>
            <select class="form-select form-select-sm" data-c="past_treated">
                <option value="">—</option>
                <option value="yes">Yes</option>
                <option value="no">No</option>
            </select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="past_treated=yes">
            <label>Type of treatment</label>
            <select class="form-select form-select-sm" data-c="past_treatment_type">
                <option value="">—</option>
                <option value="cryotherapy">Cryotherapy</option>
                <option value="thermal">Thermo-ablation</option>
                <option value="leep">LEEP</option>
            </select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="past_screened=yes">
            <label>Date of last screening</label>
            <input type="date" class="form-control form-control-sm" data-c="past_screen_date">
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="past_treated=yes">
            <label>Date of last treatment</label>
            <input type="date" class="form-control form-control-sm" data-c="past_treatment_date">
        </div>
        <div class="hz-cancer-field">
            <label class="req">HIV status</label>
            <select class="form-select form-select-sm" data-c="hiv_status">
                <option value="">—</option>
                <option value="positive">Positive</option>
                <option value="negative">Negative</option>
                <option value="unknown">Unknown</option>
            </select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="hiv_status=positive">
            <label>On ARV?</label>
            <select class="form-select form-select-sm" data-c="on_arv">
                <option value="">—</option>
                <option value="yes">Yes</option>
                <option value="no">No</option>
            </select>
        </div>
        <div class="hz-cancer-field"><label>Gravidity (G)</label><input type="number" min="0" class="form-control form-control-sm" data-c="gravidity"></div>
        <div class="hz-cancer-field"><label>Parity (P)</label><input type="number" min="0" class="form-control form-control-sm" data-c="parity"></div>
        <div class="hz-cancer-field">
            <label>Currently using FP?</label>
            <select class="form-select form-select-sm" data-c="using_fp"><option value="">—</option><option value="yes">Yes</option><option value="no">No</option></select>
        </div>
        <div class="hz-cancer-field">
            <label>Currently pregnant?</label>
            <select class="form-select form-select-sm" data-c="pregnant"><option value="">—</option><option value="yes">Yes</option><option value="no">No</option></select>
        </div>
        <div class="hz-cancer-field">
            <label>Abnormal vaginal discharge</label>
            <select class="form-select form-select-sm" data-c="vaginal_discharge"><option value="">—</option><option value="yes">Yes</option><option value="no">No</option></select>
        </div>
        <div class="hz-cancer-field">
            <label>Vaginal bleeding</label>
            <select class="form-select form-select-sm" data-c="vaginal_bleeding"><option value="">—</option><option value="yes">Yes</option><option value="no">No</option></select>
        </div>
        <div class="hz-cancer-field">
            <label>Pelvic / lower abdominal pain</label>
            <select class="form-select form-select-sm" data-c="pelvic_pain"><option value="">—</option><option value="yes">Yes</option><option value="no">No</option></select>
        </div>
    </div>

    <h4>Screening results &amp; management</h4>
    <div class="hz-cancer-grid">
        <div class="hz-cancer-field">
            <label class="req">Screening type</label>
            <select class="form-select form-select-sm" data-c="screening_method">
                <option value="">—</option>
                <option value="via">VIA</option>
                <option value="hpv">HPV DNA test</option>
                <option value="hybrid">Hybrid (VIA and HPV)</option>
            </select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="screening_method=hpv|hybrid">
            <label>Specimen code</label>
            <input type="text" class="form-control form-control-sm" data-c="specimen_code" placeholder="Fosaid/year/annual_registration_number">
            <div class="hz-cancer-note">Format: Fosaid/year/annual registration number</div>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="screening_method=hpv|hybrid">
            <label>Sampling method</label>
            <select class="form-select form-select-sm" data-c="sampling_method">
                <option value="">—</option>
                <option value="provider">Provider collected</option>
                <option value="self">Self collected</option>
            </select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="screening_method=via|hybrid">
            <label>VIA result</label>
            <select class="form-select form-select-sm" data-c="via_result">
                <option value="">—</option>
                <option value="via_plus">VIA+</option>
                <option value="via_plus_thermal">VIA+ Eligible for Thermal ablation</option>
                <option value="via_plus_leep">VIA+ Eligible for LEEP</option>
                <option value="via_minus">VIA−</option>
                <option value="suspected_cancer">Suspected cervical cancer</option>
                <option value="indeterminate">Indeterminate</option>
            </select>
        </div>
        <div class="hz-cancer-field">
            <label>Transformation zone</label>
            <select class="form-select form-select-sm" data-c="tz_type">
                <option value="">—</option>
                <option value="1">Type 1</option>
                <option value="2">Type 2</option>
                <option value="3">Type 3</option>
            </select>
        </div>
        <div class="hz-cancer-field">
            <label>Suspicion of STIs</label>
            <select class="form-select form-select-sm" data-c="sti_suspicion"><option value="">—</option><option value="yes">Yes</option><option value="no">No</option></select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="sti_suspicion=yes">
            <label>Specify STI</label>
            <input type="text" class="form-control form-control-sm" data-c="sti_specify">
        </div>
        <div class="hz-cancer-field"><label>Other diagnosis</label><input type="text" class="form-control form-control-sm" data-c="other_diagnosis"></div>
        <div class="hz-cancer-field">
            <label>Colposcopy performed?</label>
            <select class="form-select form-select-sm" data-c="colposcopy"><option value="">—</option><option value="yes">Yes</option><option value="no">No</option></select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="colposcopy=yes">
            <label>Satisfactory SCJ?</label>
            <select class="form-select form-select-sm" data-c="colpo_satisfactory"><option value="">—</option><option value="yes">Yes</option><option value="no">No</option></select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="colposcopy=yes">
            <label>Colposcopy result</label>
            <select class="form-select form-select-sm" data-c="colpo_result"><option value="">—</option><option value="normal">Normal</option><option value="abnormal">Abnormal</option></select>
        </div>
        <div class="hz-cancer-field">
            <label>Biopsy performed today?</label>
            <select class="form-select form-select-sm" data-c="biopsy_today"><option value="">—</option><option value="yes">Yes</option><option value="no">No</option></select>
        </div>
        <div class="hz-cancer-field">
            <label>Treatment performed?</label>
            <select class="form-select form-select-sm" data-c="treatment_done"><option value="">—</option><option value="yes">Yes</option><option value="no">No</option></select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="treatment_done=yes">
            <label>Treatment type</label>
            <select class="form-select form-select-sm" data-c="treatment_type">
                <option value="">—</option>
                <option value="thermal">Thermal ablation</option>
                <option value="cryotherapy">Cryotherapy (DH)</option>
                <option value="leep">LEEP (DH)</option>
            </select>
            <div class="hz-cancer-note">Cryotherapy / LEEP typically at district hospital level.</div>
        </div>
        <div class="hz-cancer-field"><label>Other treatment</label><input type="text" class="form-control form-control-sm" data-c="other_treatment"></div>
        <div class="hz-cancer-field"><label>Other clinical information</label><textarea class="form-control form-control-sm" rows="2" data-c="other_clinical"></textarea></div>
    </div>

    <h4>Cervical disposition</h4>
    <div class="hz-cancer-grid">
        <div class="hz-cancer-field">
            <label>Disposition</label>
            <select class="form-select form-select-sm" data-c="disposition">
                <option value="">—</option>
                <option value="discharged">Discharged</option>
                <option value="rescreen_1y">Re-screening after one year</option>
                <option value="followup_this">Follow-up at this health facility</option>
                <option value="followup_other">Follow-up at another health facility</option>
                <option value="transfer_in">Transfer In</option>
                <option value="referred">Referred</option>
            </select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="disposition=referred|followup_other">
            <label>Referred to (facility)</label>
            <input type="text" class="form-control form-control-sm" data-c="referred_facility">
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-show-when="disposition=referred">
            <label>Reason for referral</label>
            <select class="form-select form-select-sm" data-c="referral_out_reason">
                <option value="">—</option>
                <option value="suspected_cancer">Suspected cancer</option>
                <option value="thermal">Thermal ablation</option>
                <option value="leep">LEEP</option>
                <option value="other">Other</option>
            </select>
        </div>
        <div class="hz-cancer-field hz-cancer-hide" data-hide-when="disposition=discharged|internal_transfer">
            <label>Next appointment</label>
            <input type="date" class="form-control form-control-sm" data-c="next_appointment">
        </div>
    </div>

    <div class="hz-cancer-actions">
        <button type="button" class="btn btn-primary btn-sm" id="btnSaveCervical">Save cervical encounter</button>
        <button type="button" class="btn btn-outline-secondary btn-sm" id="btnSaveCervicalFu">Save as follow-up</button>
        <span class="hz-cancer-status" id="cervicalStatus"></span>
    </div>
</div>
