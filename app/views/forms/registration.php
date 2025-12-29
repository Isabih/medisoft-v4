<div class="card shadow-sm">
  <div class="card-header fw-bold">
    Patient & Insurance Information
  </div>

  <div class="card-body" style="background-color: #D6E4FF;">
    <div class="row">
      <div class="col-md-6 bg-light p-4 rounded">
        <form id="patientForm" method="POST" action="app/controllers/PatientController.php" class="row g-3 needs-validation" novalidate>

          <!-- ================= DOCUMENT TYPE ================= -->
          <div class="col-md-4">
            <label class="form-label">Document Type</label>
            <select id="documentType" class="form-select" required>
              <option value="">-- Select Document Type --</option>
              <option value="NIDA">NIDA</option>
              <option value="UPID">UPID</option>
              <option value="Unknown">Unknown</option>
            </select>
            <div class="invalid-feedback">Document type is required.</div>
          </div>

          <!-- ================= INSURANCE ================= -->
          <div class="col-md-4">
            <label class="form-label">Insurance</label>
            <select id="insurance" class="form-select" required disabled>
              <option value="">-- Select Insurance --</option>
              <option>sanlam</option>
              <option>radiant</option>
              <option>rssb</option>
              <option>mmi</option>
              <option>edn</option>
              <option>ubf</option>
              <option>ur</option>
              <option>prime</option>
              <option>musa</option>
              <option>indigent</option>
              <option>prive</option>
              <option>save the children</option>
              <option>prisoner</option>
            </select>
            <div class="invalid-feedback">Insurance is required.</div>
          </div>

          <!-- ================= DATE ================= -->
          <div class="col-md-3">
            <label class="form-label">Date</label>
            <input type="date" class="form-control controlled" required disabled>
            <div class="invalid-feedback">Date is required.</div>
          </div>

          <!-- ================= NIDA ================= -->
          <div class="col-md-4">
            <label for="nida" class="form-label">NIDA</label>
            <input
              type="text"
              id="nida"
              name="nida"
              class="form-control"
              required
              disabled
              pattern="[0-9]{16}"
              maxlength="16"
              minlength="16"
              inputmode="numeric"
              placeholder="16-digit National ID">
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
            <select class="form-select controlled" required disabled>
              <option value="">-- Select --</option>
              <option>Male</option>
              <option>Female</option>
            </select>
            <div class="invalid-feedback">Please select gender.</div>
          </div>

          <!-- ================= DOB ================= -->
          <div class="col-md-4">
            <label class="form-label">Date of Birth</label>
            <input type="date" class="form-control controlled" required disabled>
            <div class="invalid-feedback">Date of birth is required.</div>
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
            <select class="form-select controlled" disabled>
              <option value="">-- Select --</option>
              <option>Single</option>
              <option>Married</option>
              <option>Divorced</option>
              <option>Widowed</option>
            </select>
          </div>

          <!-- ================= PARENTS ================= -->
          <div class="col-md-4"><label class="form-label">Father Name</label><input type="text" class="form-control controlled" disabled></div>
          <div class="col-md-4"><label class="form-label">Mother Name</label><input type="text" class="form-control controlled" disabled></div>
          <div class="col-md-4"><label class="form-label">Spouse Name</label><input type="text" class="form-control controlled" disabled></div>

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

<script>
  document.addEventListener('DOMContentLoaded', function() {

    const documentType = document.getElementById('documentType');
    const insurance = document.getElementById('insurance');
    const nida = document.getElementById('nida');
    const upid = document.getElementById('upid');
    const controlled = document.querySelectorAll('.controlled');
    const familyName = document.getElementById('familyName');
    const givenName = document.getElementById('givenName');
    const beneficiary = document.getElementById('beneficiary');
    const insuranceNumber = document.getElementById('insuranceNumber');
    const form = document.getElementById('patientForm');
    const saveBtn = document.getElementById('savePatient');

    /* ================= BENEFICIARY AUTO-FILL ================= */
    function updateBeneficiary() {
      beneficiary.value = (familyName.value + ' ' + givenName.value).trim();
    }
    familyName.addEventListener('input', updateBeneficiary);
    givenName.addEventListener('input', updateBeneficiary);

    /* ================= DOCUMENT TYPE LOGIC ================= */
    documentType.addEventListener('change', function() {
      insurance.disabled = this.value === '';

      nida.disabled = true;
      upid.disabled = true;

      if (this.value === 'NIDA') nida.disabled = false;
      if (this.value === 'UPID') upid.disabled = false;
    });

    /* ================= INSURANCE LOGIC ================= */
    insurance.addEventListener('change', function() {

      const val = this.value;
      const enable = val !== '';

      controlled.forEach(el => el.disabled = !enable);
      saveBtn.disabled = !enable;

      document.querySelectorAll('.insurance-extra').forEach(e => e.classList.add('d-none'));
      document.querySelectorAll('.rssb-only').forEach(e => e.classList.add('d-none'));

      if (['sanlam', 'radiant', 'rssb', 'mmi'].includes(val)) {
        document.querySelectorAll('.insurance-extra').forEach(e => e.classList.remove('d-none'));
      }

      if (val === 'rssb') {
        document.querySelectorAll('.rssb-only').forEach(e => e.classList.remove('d-none'));
      }

      insuranceNumber.placeholder = ['edn', 'ubf', 'ur', 'prime'].includes(val) ?
        'Card Number' :
        "Num d'affiliation";
    });

    /* ================= AJAX SUBMIT ================= */
    saveBtn.addEventListener('click', function() {

      form.classList.remove('was-validated');

      if (!form.checkValidity()) {
        form.classList.add('was-validated');
        return;
      }

      fetch('app/controllers/PatientController.php', {
          method: 'POST',
          body: new FormData(form)
        })
        .then(res => res.json())
        .then(data => {
          if (data.status === 'success') {
            alert('Patient saved successfully');
            form.reset();
            beneficiary.value = '';
            insurance.disabled = true;
            controlled.forEach(el => el.disabled = true);
            saveBtn.disabled = true;
          } else {
            alert(data.message || 'Failed to save patient');
          }
        })
        .catch(() => alert('Server error occurred'));
    });

  });
</script>