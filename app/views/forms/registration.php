<div class="card shadow-sm">
  <div class="card-header fw-bold">
    Patient & Insurance Information
  </div>

  <div class="card-body" style="background-color: #D6E4FF;">
    <div class="row">
      <div class="col-md-6 bg-light p-4 rounded">
        <form id="patientForm" method="POST" action="app/controllers/PatientController.php" class="row g-3 needs-validation" novalidate>
          
          <!-- ================= INSURANCE ================= -->
          <div class="col-md-4">
            <label class="form-label">Insurance</label>
            <select id="insurance" class="form-select" required>
              <option value="">-- Select Insurance --</option>
              <option>musa</option>
              <option>rssb</option>
              <option>mmi</option>
              <option>prive</option>
              <option>sanlam</option>
              <option>radiant</option>
              <option>edn</option>
              <option>ubf</option>
              <option>ur</option>
              <option>prime</option>
              <option>indigent</option>
              <option>save the children</option>
              <option>prisoner</option>
            </select>
            <div class="invalid-feedback">Insurance is required.</div>
          </div>

          <!-- Identifier (only for MUSA) -->
          <div class="col-md-4 mb-3 d-none" id="identifierWrapper">
            <label class="form-label" id="identifierLabel"> Identifier </label>
            <input type="text" id="identifier" class="form-control controlled" placeholder="Enter identifier" required disabled>
            <div class="invalid-feedback">Head of Household / Card ID RSSB is required.</div>
          </div>


          <!-- Hidden scheme -->
          <input type="hidden" id="scheme" value="">

          <!-- Members dropdown -->
          <div class="col-md-4 mb-3 d-none" id="membersWrapper">
            <label class="form-label">Select Member</label>
            <select id="members" class="form-select">
              <option value="">-- Select Member --</option>
            </select>
          </div>

          <!-- Status -->
          <div id="statusBox" class="alert d-none"></div>
          
          <!-- ================= DOCUMENT TYPE ================= -->
          <div class="col-md-4">
            <label class="form-label">Document Type</label>
            <select id="documentType" class="form-select controlled" required disabled>
              <option value="">-- Select Document Type --</option>
              <option value="NID">NIDA</option>
              <option value="UPI">UPID</option>
              <option value="TEMPID">Unknown</option>
            </select>
            <div class="invalid-feedback">Document type is required.</div>
          </div>

          <!-- ================= DATE ================= -->
          <div class="col-md-3">
            <label class="form-label">Date</label>
            <input type="date" value="<?= date('Y-m-d') ?>" class="form-control controlled" required disabled>
            <div class="invalid-feedback">Date is required.</div>
          </div>

          <!-- ================= NIDA ================= -->
          <div class="col-md-4">
            <label for="nida" class="form-label">NIDA</label>
            <input type="text" id="nida" name="nida" class="form-control" required disabled  minlength="16" inputmode="numeric" oninput="this.value = this.value.replace(/\D/g, '')" placeholder="16-digit National ID">
            <div class="invalid-feedback">
              NIDA must contain exactly 16 numeric digits.
            </div>
          </div>

          <!-- ================= UPID ================= -->
          <div class="col-md-4">
            <label class="form-label">UPID</label>
            <input type="text" id="upid" class="form-control" required disabled>
            <div class="invalid-feedback">UPID is required.</div>
          </div>

          <!-- ================= SEX ================= -->
          <div class="col-md-4">
            <label class="form-label">Sex / Gender</label>
            <select id="sex" class="form-select controlled" required disabled>
              <option value="">-- Select --</option>
              <option>Male</option>
              <option>Female</option>
            </select>
            <div class="invalid-feedback">Please select gender.</div>
          </div>

          <!-- ================= DOB ================= -->
          <div class="col-md-2">
            <label class="form-label">Day of Birth</label>
            <input type="text" id="dob_day" class="form-control controlled" required disabled>
          </div>

          <div class="col-md-2">
            <label class="form-label">Month of Birth</label>
            <input type="text" id="dob_month" class="form-control controlled" required disabled>
          </div>

          <div class="col-md-2">
            <label class="form-label">Year of Birth</label>
            <input type="text" id="dob_year" class="form-control controlled" required disabled>
          </div>

          <!-- ================= FAMILY NAME ================= -->
          <div class="col-md-4">
            <label class="form-label">Family Name / Surname</label>
            <input type="text" id="familyName" class="form-control controlled" required disabled>
            <div class="invalid-feedback">Family name is required.</div>
          </div>

          <!-- ================= GIVEN NAME ================= -->
          <div class="col-md-4">
            <label class="form-label">Given Name / Postname</label>
            <input type="text" id="givenName" class="form-control controlled" required disabled>
            <div class="invalid-feedback">Given name is required.</div>
          </div>

          <!-- ================= BENEFICIARY ================= -->
          <div class="col-md-6">
            <label class="form-label">Beneficiary</label>
            <input type="text" id="beneficiary" class="form-control controlled" readonly disabled>
          </div>

          <!-- ================= PHONE ================= -->
          <div class="col-md-3">
            <label class="form-label">Phone</label>
            <input type="tel" class="form-control controlled" required disabled>
            <div class="invalid-feedback">Phone number is required.</div>
          </div>

          <!-- ================= LOCATION ================= -->
          <div class="col-md-3"><label class="form-label">District</label><input type="text" class="form-control controlled" required disabled></div>
          <div class="col-md-3"><label class="form-label">Sector</label><input type="text" class="form-control controlled" required disabled></div>
          <div class="col-md-3"><label class="form-label">Cell</label><input type="text" class="form-control controlled" required disabled></div>
          <div class="col-md-3"><label class="form-label">Village</label><input type="text" class="form-control controlled" required disabled></div>

          <!-- ================= PERCENTAGE ================= -->
          <div class="col-md-4">
            <label class="form-label">Percentage</label>
            <input type="number" min="0" max="100" class="form-control controlled" required disabled>
            <div class="invalid-feedback">Percentage is required.</div>
          </div>

          <!-- ================= INSURANCE NUMBER ================= -->
          <div class="col-md-4">
            <label class="form-label">Insurance / Card Number</label>
            <input type="text" id="insuranceNumber" class="form-control controlled" disabled>
          </div>

          <!-- ================= SERIE ================= -->
          <div class="col-md-4 insurance-extra d-none">
            <label class="form-label">Serie</label>
            <input type="text" class="form-control controlled" disabled>
          </div>

          <!-- ================= SCHEME ================= -->
          <div class="col-md-4 insurance-extra d-none">
            <label class="form-label">Scheme / Adherent Name</label>
            <input type="text" class="form-control controlled" disabled>
          </div>

          <!-- ================= RSSB ================= -->
          <div class="col-md-4 rssb-only d-none">
            <label class="form-label">Departement</label>
            <input type="text" class="form-control controlled" disabled>
          </div>

          <!-- ================= MARITAL ================= -->
          <div class="col-md-4">
            <label class="form-label">Marital Status</label>
            <select class="form-select controlled" id="marital" disabled>
              <option value="">-- Select --</option>
              <option>Single</option>
              <option>Married</option>
              <option>Divorced</option>
              <option>Widowed</option>
            </select>
          </div>

          <!-- ================= PARENTS ================= -->
          <div class="col-md-4"><label class="form-label">Father Name</label><input id="fatherName" type="text" class="form-control controlled" disabled></div>
          <div class="col-md-4"><label class="form-label">Mother Name</label><input id="motherName" type="text" class="form-control controlled" disabled></div>
          <div class="col-md-4"><label class="form-label">Spouse Name</label><input id="spouse" type="text" class="form-control controlled" disabled></div>

          <!-- ================= SUBMIT ================= -->
          <div class="col-12 text-end">
            <button class="btn btn-success px-4" type="button" id="savePatient" disabled>
              Save
            </button>
          </div>

        </form>
      </div>
      <div class="col-md-6 bg-light p-4 border rounded"></div>
    </div>
  </div>
</div>

<script src="app/views/js/registration.js"></script>