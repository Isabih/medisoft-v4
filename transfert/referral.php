<!-- Referral Modal -->

<div class="modal fade" id="referralModal" tabindex="-1">

    <div class="modal-dialog modal-xl modal-dialog-scrollable">

        <div class="modal-content">

            <div class="modal-header bg-primary text-white">

                <h5 class="modal-title">
                    Referral Form
                </h5>

                <button type="button"
                        class="btn-close btn-close-white"
                        data-bs-dismiss="modal">
                </button>

            </div>

            <div class="modal-body">

                <!-- ALERT -->
                <div id="referralAlert"
                     class="alert d-none">
                </div>

                <form id="referralForm">

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Referral Type
                            </label>

                            <select name="referral_type"
                                    class="form-select">

                                <option value="">Select</option>
                                <option value="1">Emergency</option>
                                <option value="2">Non-Emergency</option>
                                <option value="3">Follow-Up</option>

                            </select>

                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Referral Date
                            </label>

                            <input type="datetime-local"
                                   name="referral_date"
                                   class="form-control">

                        </div>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Referral Reason
                        </label>

                        <textarea name="referral_reason"
                                  class="form-control"></textarea>

                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Referral Status
                            </label>

                            <select name="referral_status"
                                    class="form-select">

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

                            <select name="insurance_type"
                                    class="form-select">

                                <option value="">Select</option>
                                <option value="1">Private</option>
                                <option value="2">Public</option>
                                <option value="3">Uninsured</option>

                            </select>

                        </div>

                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Ambulance Call Time
                            </label>

                            <input type="datetime-local"
                                   name="ambulance_call_time"
                                   class="form-control">

                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Departure Time
                            </label>

                            <input type="datetime-local"
                                   name="departure_time"
                                   class="form-control">

                        </div>

                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Receiving Clinician Name
                            </label>

                            <input type="text"
                                   name="receiving_clinician_name"
                                   class="form-control">

                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Clinician Contact
                            </label>

                            <input type="text"
                                   name="receiving_clinician_contact"
                                   class="form-control">

                        </div>

                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Clinician Title
                            </label>

                            <select name="receiving_clinician_title"
                                    class="form-select">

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

                            <select name="service_type"
                                    class="form-select">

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

                            <input type="number"
                                   name="caregiver_id"
                                   class="form-control">

                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Caregiver Contact
                            </label>

                            <input type="text"
                                   name="caregiver_contact"
                                   class="form-control">

                        </div>

                    </div>

                </form>

            </div>

            <div class="modal-footer">

                <button type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">

                    Close

                </button>

                <button type="button"
                        class="btn btn-primary"
                        id="saveReferralBtn">

                    Save Referral

                </button>

            </div>

        </div>

    </div>

</div>