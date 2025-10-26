      <div class="card mb-4">
        <div class="card-header d-flex align-items-center justify-content-between">
          <span>Information on ANC Contacts</span>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <div class="form-group">
                <label>Visit Type</label>
                <select class="form-control mb-2" id="visit_type" name="visit_type" required>
                  <option value="">Select</option>
                  <option value="1">Routine ANC Checkup (Standard)</option>
                  <option value="2">Visit due to Health Concern (Non-standard)</option>
                  <option value="3">Continuing Care Visit (Non-Standard)</option>
                </select>
              </div>

              <div class="form-group">
                <label>If Visit type is Continuing Care (3)</label>
                <input type="text" class="form-control" placeholder="Specify Health Concern Details">
              </div>

              <div class="form-group">
                <label>Number of Visits During Pregnancy</label>
                <select class="form-control mb-2" id="visit_number" name="visit_number" required>
                  <option value="">Select Visit</option>
                  <option value="1">First</option>
                  <option value="2">Second</option>
                  <option value="3">Third</option>
                  <option value="4">Fourth</option>
                  <option value="5">Fifth</option>
                  <option value="6">Sixth</option>
                  <option value="7">Seventh</option>
                  <option value="8">Eighth</option>
                </select>
              </div>

              <div class="form-group">
                <label>Follow-up Date</label>
                <input type="date" id="followup_date" class="form-control" readonly>
              </div>
            </div>

            <div class="col-md-6">
              <label class="form-label">Rendezvous</label>
              <input type="date" id="rendezvous_date" class="form-control" readonly>
              <br>
              <label class="form-label">Healthcare practitioner’s ID or title:</label>
              <select class="form-control mb-2" required>
                <option value="">Select</option>
                <option value="1">Dynamically Populated</option>
                <option value="2">Based on Logged in User</option>
              </select>
              <br>
              <label class="form-label">Is the pregnancy considered risky?</label>
              <select class="form-control mb-2" required>
                <option value="">Select</option>
                <option value="y">Yes</option>
                <option value="n">No</option>
                <option value="u">Unknown</option>
              </select>
              <br>
              <label class="form-label">Consultation Type</label>
              <select class="form-control mb-2" required>
                <option value="">Select</option>
                <option>Consultation by nurse A1</option>
                <option>Consultation by nurse A2</option>
                <option>Consultation by midwife</option>
                <option>Consultation by clinician</option>
                <option>Consultation by doctor</option>
              </select>
            </div>
          </div>
        </div>
      </div>