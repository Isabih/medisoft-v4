<!-- Referral Modal -->

<div class="modal fade rounded" id="referralModal" tabindex="-1">

    <div class="modal-dialog modal-xl modal-dialog-scrollable">

        <div class="modal-content">

            <div class="modal-header bg-secondary rounded text-white">

                <h5 class="modal-title">
                    Code: <?= $client_id = $_GET['client_id'] ?? '' ?> - Patient: <?= htmlspecialchars($name ?? '') ?>
                    service: <?= $service = $_GET['service'] ?? '' ?>
                </h5>
                <h6></h6>

                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"> </button>

            </div>

            <div class="modal-body">

                <!-- ALERT -->
                <div id="referralAlert" class="alert d-none">
                </div>

                <form id="referralForm">

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Referral Type
                            </label>

                            <select name="referral_type" id="referral_type" class="select-consultation">

                                <option value="">Select</option>
                                <option value="1">Emergency</option>
                                <option value="2">Non-Emergency</option>
                                <option value="3">Follow-Up</option>

                            </select>
                            <input type="hidden" name="client_id" value="<?= $client_id ?>">
                            <input type="hidden" name="service" value="<?= $service ?>">
                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Referral Date
                            </label>

                            <input type="datetime-local" name="referral_date" class="form-control">

                        </div>

                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">

                            <label class="form-label">
                                Receiving Facility
                            </label>

                            <select name="receiving_facility_id" id="receiving_facility_id" class="select-consultation"
                                required>
                                <option value="">
                                    Select receiving facility
                                </option>
                            </select>

                        </div>
                        <div class="col-md-8 mb-3">

                            <label class="form-label">
                                Referral Reason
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

                            <label class="form-label">
                                Referral Status
                            </label>

                            <select name="referral_status" class="select-consultation">

                                <option value="">Select</option>
                                <option value="1">Pending</option>
                                <option value="2">Completed</option>
                                <option value="3">Cancelled</option>

                            </select>

                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Insurance Type
                            </label>

                            <select name="insurance_type" class="select-consultation">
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

                            <label class="form-label">
                                Ambulance Call Time
                            </label>

                            <input type="datetime-local" name="ambulance_call_time" id="ambulance_call_time" class="form-control">

                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Departure Time
                            </label>

                            <input type="datetime-local" name="departure_time" id="departure_time" class="form-control">

                        </div>

                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Receiving Clinician Name
                            </label>

                            <input type="text" name="receiving_clinician_name" class="form-control">

                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Clinician Contact
                            </label>

                            <input type="text" name="receiving_clinician_contact" class="form-control">

                        </div>

                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Clinician Title
                            </label>

                            <select name="receiving_clinician_title" class="select-consultation">

                                <option value="">Select</option>
                                <option value="1">Doctor</option>
                                <option value="2">Nurse</option>
                                <option value="3">Paramedic</option>
                                <option value="4">Other</option>

                            </select>

                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Service Type
                            </label>

                            <select name="service_type" class="select-consultation">

                                <option value="">Select</option>
                                <option value="1">Inpatient</option>
                                <option value="2">Outpatient</option>
                                <option value="3">Emergency</option>

                            </select>

                        </div>

                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Caregiver ID
                            </label>

                            <select name="caregiver_id" id="caregiver_id" class="select-consultation">
                                <option value="">
                                    Select caregiver
                                </option>
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Caregiver Contact
                            </label>

                            <input type="text" name="caregiver_contact" id="caregiver_contact" class="form-control"
                                placeholder="Enter caregiver contact (10 digits)" maxlength="10" inputmode="numeric"
                                pattern="\d{10}">

                        </div>

                    </div>

                </form>

            </div>

            <div class="modal-footer">

                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">

                    Close

                </button>

                <button type="button" class="btn btn-primary" id="saveReferralBtn">

                    Save Referral

                </button>

            </div>

        </div>

    </div>

</div>