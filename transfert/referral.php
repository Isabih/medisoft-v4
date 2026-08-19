<link rel="stylesheet" href="../transfert/css/referral-form.css">

<!-- Referral Modal -->

<div class="modal fade rounded" id="referralModal" tabindex="-1" data-bs-focus="false"
    data-bs-backdrop="true" data-bs-keyboard="true">

    <div class="modal-dialog modal-xl modal-dialog-scrollable">

        <div class="modal-content">

            <div class="modal-header bg-secondary rounded text-white">

                <h5 class="modal-title">
                    Code: <?= $client_id = $_GET['client_id'] ?? '' ?> - Patient: <?= htmlspecialchars($name ?? '') ?>
                    service: <?= $service = $_GET['service'] ?? '' ?>
                </h5>
                <h6></h6>

                <button type="button" class="btn-close btn-close-white" id="referralModalCloseBtn"
                    aria-label="Close"></button>

            </div>

            <div class="modal-body">

                <!-- ALERT -->
                <div id="referralAlert" class="alert d-none">
                </div>

                <form id="referralForm">

                    <div class="referral-form-legend" aria-label="Form field requirements">
                        <span class="referral-legend-item">
                            <span class="referral-required" aria-hidden="true">*</span>
                            Required fields
                        </span>
                        <span class="referral-legend-item">
                            <span class="referral-optional">(Optional)</span>
                            Optional fields
                        </span>
                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label referral-field-label" for="referral_type">
                                Referral Type<span class="referral-required" aria-hidden="true">*</span>
                            </label>

                            <select name="referral_type" id="referral_type" class="select-consultation" required>

                                <option value="">Select</option>
                                <option value="1">Emergency</option>
                                <option value="2">Non-Emergency</option>
                                <option value="3">Follow-Up</option>

                            </select>
                            <input type="hidden" name="client_id" value="<?= $client_id ?>">
                            <input type="hidden" name="service" value="<?= $service ?>">
                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label referral-field-label" for="referral_date">
                                Referral Date<span class="referral-required" aria-hidden="true">*</span>
                            </label>

                            <input type="datetime-local" name="referral_date" id="referral_date" class="form-control" required>

                        </div>

                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">

                            <label class="form-label referral-field-label" for="receiving_facility_id">
                                Receiving Facility<span class="referral-required" aria-hidden="true">*</span>
                            </label>

                            <select name="receiving_facility_id" id="receiving_facility_id" class="select-consultation"
                                required>
                                <option value="">
                                    Select receiving facility
                                </option>
                            </select>

                        </div>
                        <div class="col-md-8 mb-3">

                            <label class="form-label referral-field-label" for="referral_reason_id">
                                Referral Reason<span class="referral-required" aria-hidden="true">*</span>
                            </label>

                            <select name="referral_reason_id" id="referral_reason_id" class="select-consultation"
                                required>
                                <option value="">
                                    Select referral reason
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label referral-field-label" for="referral_status">
                                Referral Status<span class="referral-required" aria-hidden="true">*</span>
                            </label>

                            <select name="referral_status" id="referral_status" class="select-consultation" required>

                                <option value="">Select</option>
                                <option value="1">Pending</option>
                                <option value="2">Completed</option>
                                <option value="3">Cancelled</option>

                            </select>

                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label referral-field-label" for="insurance_type">
                                Insurance Type<span class="referral-required" aria-hidden="true">*</span>
                            </label>

                            <select name="insurance_type" id="insurance_type" class="select-consultation" required>
                                <option value="">Select</option>
                                <option value="1">MUSA</option>
                                <option value="2">RSSB</option>
                                <option value="3">PRIVE</option>
                                <option value="4">MMI</option>
                                <option value="5">INDIGENT</option>
                                <option value="6">PRIME</option>
                                <option value="7">UBF</option>
                                <option value="8">EDEN CARE</option>
                                <option value="9">UR</option>
                                <option value="10">SANLAM</option>
                                <option value="11">RADIANT</option>
                                <option value="12">PRISONER</option>
                                <option value="13">SAVE THE CHILDREN</option>
                            </select>

                        </div>

                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label referral-field-label" for="ambulance_call_time">
                                Ambulance Call Time
                            </label>

                            <input type="datetime-local" name="ambulance_call_time" id="ambulance_call_time" class="form-control">

                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label referral-field-label" for="departure_time">
                                Departure Time
                            </label>

                            <input type="datetime-local" name="departure_time" id="departure_time" class="form-control">

                        </div>

                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label referral-field-label" for="receiving_clinician_name">
                                Receiving Clinician Name<span class="referral-optional">(Optional)</span>
                            </label>

                            <input type="text" name="receiving_clinician_name" id="receiving_clinician_name" class="form-control">

                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label referral-field-label" for="receiving_clinician_contact">
                                Receiving Clinician Contact<span class="referral-optional">(Optional)</span>
                            </label>

                            <input type="text" name="receiving_clinician_contact" id="receiving_clinician_contact" class="form-control">

                        </div>

                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label referral-field-label" for="receiving_clinician_title">
                                Clinician Title<span class="referral-optional">(Optional)</span>
                            </label>

                            <select name="receiving_clinician_title" id="receiving_clinician_title" class="select-consultation">

                                <option value="">Select</option>
                                <option value="1">Doctor</option>
                                <option value="2">Nurse</option>
                                <option value="3">Paramedic</option>
                                <option value="4">Other</option>

                            </select>

                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label referral-field-label" for="service_type">
                                Service Type<span class="referral-required" aria-hidden="true">*</span>
                            </label>

                            <select name="service_type" id="service_type" class="select-consultation" required>

                                <option value="">Select</option>
                                <option value="1">Inpatient</option>
                                <option value="2">Outpatient</option>
                                <option value="3">Emergency</option>

                            </select>

                        </div>

                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label referral-field-label" for="caregiver_id">
                                Referring Health Care Provider<span class="referral-required" aria-hidden="true">*</span>
                            </label>

                            <select name="caregiver_id" id="caregiver_id" class="select-consultation" required>
                                <option value="">
                                    Select referring health care provider
                                </option>
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label referral-field-label" for="caregiver_contact">
                                Caregiver Contact
                            </label>

                            <input type="text" name="caregiver_contact" id="caregiver_contact"
                                class="form-control referral-readonly-input" readonly
                                placeholder="Select a health care provider" tabindex="-1">

                            <div id="caregiverContactHint" class="form-text text-muted d-none">
                                Loaded from the provider's registered contact.
                            </div>

                            <div id="caregiverContactWarning" class="form-text text-danger d-none">
                                This health care provider does not have a registered phone number.
                            </div>

                        </div>

                    </div>

                </form>

            </div>

            <div class="modal-footer">

                <button type="button" class="btn btn-outline-primary d-none" id="caregiverPhoneBtn">
                    Update Phone Number
                </button>

                <button type="button" class="btn btn-secondary" id="referralModalCancelBtn">

                    Close

                </button>

                <button type="button" class="btn btn-primary" id="saveReferralBtn">

                    Save Referral

                </button>

            </div>

        </div>

    </div>

</div>

<!-- Unsaved changes confirmation -->
<div class="modal fade" id="referralUnsavedModal" tabindex="-1" aria-labelledby="referralUnsavedModalLabel"
    aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="referralUnsavedModalLabel">Unsaved referral information</h5>
            </div>
            <div class="modal-body">
                You have unsaved referral information.<br>
                If you leave now, all entered information will be lost.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" id="referralUnsavedContinueBtn">Continue Editing</button>
                <button type="button" class="btn btn-outline-danger" id="referralUnsavedDiscardBtn">Discard Changes</button>
            </div>
        </div>
    </div>
</div>

<!-- Cancel confirmation (second step after Discard Changes / intentional Close) -->
<div class="modal fade" id="referralCancelConfirmModal" tabindex="-1"
    aria-labelledby="referralCancelConfirmModalLabel" aria-hidden="true"
    data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="referralCancelConfirmModalLabel">Cancel this referral?</h5>
            </div>
            <div class="modal-body">
                Are you sure you want to cancel this referral?<br><br>
                All entered information will be permanently lost.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" id="referralCancelContinueBtn">Continue Editing</button>
                <button type="button" class="btn btn-danger" id="referralCancelConfirmBtn">Yes, Cancel Referral</button>
            </div>
        </div>
    </div>
</div>

<!-- Caregiver phone update modal (moved to document.body via JS for proper stacking) -->
<div class="modal fade" id="caregiverPhoneModal" tabindex="-1" aria-labelledby="caregiverPhoneModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="caregiverPhoneModalLabel">Provider Phone Number</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="caregiverPhoneAlert" class="alert alert-danger d-none py-2"></div>
                <p class="small text-muted mb-2" id="caregiverPhoneProviderName"></p>
                <label class="form-label" for="caregiverPhoneInput">
                    Phone Number<span class="referral-required" aria-hidden="true">*</span>
                </label>
                <input type="text" id="caregiverPhoneInput" class="form-control referral-phone-input" maxlength="10"
                    inputmode="numeric" placeholder="0781234567" autocomplete="off">
                <div class="form-text">Enter 10 digits starting with 07 (e.g. 0781234567).</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveCaregiverPhoneBtn">Save</button>
            </div>
        </div>
    </div>
</div>
