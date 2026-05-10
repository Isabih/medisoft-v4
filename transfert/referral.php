<!-- MODAL -->
<div class="modal fade" id="referModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Referral Form</h5>

                <button type="button"
                    class="btn-close"
                    data-bs-dismiss="modal">
                </button>
            </div>

            <div class="modal-body">

                <div class="container-consultation mx-2 m-3">

                    <form action="" method="POST">

                        <div class="row-consultation">

                            <div class="col-consultation form-group-consultation">
                                <label>Referral Type</label>

                                <select name="referral_type"
                                    class="select-consultation"
                                    required>

                                    <option value="">Select</option>
                                    <option value="1">Emergency</option>
                                    <option value="2">Non-Emergency</option>
                                    <option value="3">Follow-Up</option>

                                </select>
                            </div>

                            <div class="col-consultation form-group-consultation">
                                <label>Referral Date</label>

                                <input type="datetime-local"
                                    name="referral_date"
                                    class="input-consultation"
                                    required>
                            </div>

                        </div>

                        <div class="form-group-consultation">
                            <label>Referral Reason</label>

                            <textarea name="referral_reason"
                                class="textarea-consultation"
                                required></textarea>
                        </div>

                        <div class="row-consultation">

                            <div class="col-consultation form-group-consultation">
                                <label>Referral Status</label>

                                <select name="referral_status"
                                    class="select-consultation"
                                    required>

                                    <option value="1">Pending</option>
                                    <option value="2">Completed</option>
                                    <option value="3">Cancelled</option>

                                </select>
                            </div>

                            <div class="col-consultation form-group-consultation">
                                <label>Insurance Type</label>

                                <select name="insurance_type"
                                    class="select-consultation"
                                    required>

                                    <option value="">Select</option>
                                    <option value="1">Private</option>
                                    <option value="2">Public</option>
                                    <option value="3">Uninsured</option>

                                </select>
                            </div>

                        </div>

                        <div class="row-consultation">

                            <div class="col-consultation form-group-consultation">
                                <label>Ambulance Call Time</label>

                                <input type="datetime-local"
                                    name="ambulance_call_time"
                                    class="input-consultation">
                            </div>

                            <div class="col-consultation form-group-consultation">
                                <label>Departure Time</label>

                                <input type="datetime-local"
                                    name="departure_time"
                                    class="input-consultation">
                            </div>

                        </div>

                        <div class="row-consultation">

                            <div class="col-consultation form-group-consultation">
                                <label>Receiving Clinician Name</label>

                                <input type="text"
                                    name="receiving_clinician_name"
                                    class="input-consultation">
                            </div>

                            <div class="col-consultation form-group-consultation">
                                <label>Receiving Clinician Contact</label>

                                <input type="text"
                                    name="receiving_clinician_contact"
                                    class="input-consultation">
                            </div>

                        </div>

                        <div class="row">

                            <div class="col-consultation form-group-consultation">
                                <label>Receiving Clinician Title</label>

                                <select name="receiving_clinician_title"
                                    class="select-consultation">

                                    <option value="">Select</option>
                                    <option value="1">Doctor</option>
                                    <option value="2">Nurse</option>
                                    <option value="3">Paramedic</option>
                                    <option value="4">Other</option>

                                </select>
                            </div>

                            <div class="col-consultation form-group-consultation">
                                <label>Service Type</label>

                                <select name="service_type"
                                    class="select-consultation"
                                    required>

                                    <option value="">Select</option>
                                    <option value="1">Inpatient</option>
                                    <option value="2">Outpatient</option>
                                    <option value="3">Emergency</option>

                                </select>
                            </div>

                        </div>

                        <div class="row-consultation">

                            <div class="col-consultation form-group-consultation">
                                <label>Caregiver ID</label>

                                <input type="number"
                                    name="caregiver_id"
                                    class="input-consultation">
                            </div>

                            <div class="col-consultation form-group-consultation">
                                <label>Caregiver Contact</label>

                                <input type="text"
                                    name="caregiver_contact"
                                    class="input-consultation">
                            </div>

                        </div>

                        <button type="submit"
                            class="button-consultation">

                            Save Referral

                        </button>

                    </form>

                </div>

            </div>

        </div>
    </div>
</div>