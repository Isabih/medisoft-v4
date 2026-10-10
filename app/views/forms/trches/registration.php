<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Patient Registration</title>

  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
  <div class="container-fluid py-4">

    <div class="card shadow-sm">
      <div class="card-header fw-bold">
        Patient & Insurance Information
      </div>

      <div class="card-body">
        <div class="col-md-6">
          <form id="patientForm" method="post" action="" class="row g-3 needs-validation" novalidate>
            <!-- Insurance -->
            <div class="col-md-4">
              <label class="form-label">Insurance</label>
              <select id="insurance" class="form-select" required>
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
                <option>ALIGHT/UNHCR</option>
                <option>prisoner</option>
              </select>
              <div class="invalid-feedback">Insurance is required.</div>
            </div>

            <!-- NIDA -->
            <div class="col-md-4">
              <label for="nida" class="form-label">NIDA</label>
              <input
                type="text"
                id="nida"
                name="nida"
                class="form-control"
                required
                pattern="[0-9]{16}"
                maxlength="16"
                minlength="16"
                inputmode="numeric"
                placeholder="16-digit National ID">
              <div class="invalid-feedback">
                NIDA must contain exactly 16 numeric digits.
              </div>
            </div>

            <!-- UPID -->
            <div class="col-md-4">
              <label class="form-label">UPID</label>
              <input type="text" class="form-control" required>
              <div class="invalid-feedback">UPID is required.</div>
            </div>

            <!-- Sex / Gender -->
            <div class="col-md-4">
              <label class="form-label">Sex / Gender</label>
              <select class="form-select" required>
                <option value="">-- Select --</option>
                <option>Male</option>
                <option>Female</option>
              </select>
              <div class="invalid-feedback">Please select gender.</div>
            </div>

            <!-- DOB -->
            <div class="col-md-4">
              <label class="form-label">Date of Birth</label>
              <input type="date" class="form-control" required>
              <div class="invalid-feedback">Date of birth is required.</div>
            </div>

            <!-- Family Name -->
            <div class="col-md-4">
              <label class="form-label">Family Name / Surname</label>
              <input type="text" id="familyName" class="form-control" required>
              <div class="invalid-feedback">Family name is required.</div>
            </div>

            <!-- Given Name -->
            <div class="col-md-4">
              <label class="form-label">Given Name / Postname</label>
              <input type="text" id="givenName" class="form-control" required>
              <div class="invalid-feedback">Given name is required.</div>
            </div>

            <!-- Beneficiary -->
            <div class="col-md-6">
              <label class="form-label">Beneficiary</label>
              <input type="text" id="beneficiary" class="form-control" readonly>
            </div>

            <!-- Date -->
            <div class="col-md-3">
              <label class="form-label">Date</label>
              <input type="date" class="form-control" required>
              <div class="invalid-feedback">Date is required.</div>
            </div>

            <!-- Phone -->
            <div class="col-md-3">
              <label class="form-label">Phone</label>
              <input type="tel" class="form-control" required>
              <div class="invalid-feedback">Phone number is required.</div>
            </div>

            <!-- Location -->
            <div class="col-md-3"><label class="form-label">District</label><input type="text" class="form-control" required></div>
            <div class="col-md-3"><label class="form-label">Sector</label><input type="text" class="form-control" required></div>
            <div class="col-md-3"><label class="form-label">Cell</label><input type="text" class="form-control" required></div>
            <div class="col-md-3"><label class="form-label">Village</label><input type="text" class="form-control" required></div>

            <!-- Percentage -->
            <div class="col-md-4">
              <label class="form-label">Percentage</label>
              <input type="number" min="0" max="100" class="form-control" required>
              <div class="invalid-feedback">Percentage is required.</div>
            </div>

            <!-- Insurance Number -->
            <div class="col-md-4">
              <label class="form-label">Insurance / Card Number</label>
              <input type="text" id="insuranceNumber" class="form-control">
            </div>

            <!-- Serie -->
            <div class="col-md-4 insurance-extra d-none">
              <label class="form-label">Serie</label>
              <input type="text" class="form-control">
            </div>

            <!-- Scheme / Adherent -->
            <div class="col-md-4 insurance-extra d-none">
              <label class="form-label">Scheme / Adherent Name</label>
              <input type="text" class="form-control">
            </div>

            <!-- RSSB Only -->
            <div class="col-md-4 rssb-only d-none">
              <label class="form-label">Departement</label>
              <input type="text" class="form-control">
            </div>

            <!-- Marital Status -->
            <div class="col-md-4">
              <label class="form-label">Marital Status</label>
              <select class="form-select">
                <option value="">-- Select --</option>
                <option>Single</option>
                <option>Married</option>
                <option>Divorced</option>
                <option>Widowed</option>
              </select>
            </div>

            <!-- Parents -->
            <div class="col-md-4"><label class="form-label">Father Name</label><input type="text" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Mother Name</label><input type="text" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Spouse Name</label><input type="text" class="form-control"></div>

            <!-- Submit -->
            <div class="col-12 text-end">
              <button class="btn btn-success px-4" type="submit">Save</button>
            </div>

          </form>
        </div>
      </div>
    </div>
  </div>

  <script>
    // Beneficiary auto-fill
    function updateBeneficiary() {
      document.getElementById('beneficiary').value = document.getElementById('familyName').value + ' ' + document.getElementById('givenName').value;
    }

    document.getElementById('familyName').addEventListener('input', updateBeneficiary);
    document.getElementById('givenName').addEventListener('input', updateBeneficiary);

    // Insurance logic
    document.getElementById('insurance').addEventListener('change', function() {
      const val = this.value;
      document.querySelectorAll('.insurance-extra').forEach(e => e.classList.add('d-none'));
      document.querySelectorAll('.rssb-only').forEach(e => e.classList.add('d-none'));

      if (['sanlam', 'radiant', 'rssb', 'mmi'].includes(val)) {
        document.querySelectorAll('.insurance-extra').forEach(e => e.classList.remove('d-none'));
      }
      if (val === 'rssb') {
        document.querySelectorAll('.rssb-only').forEach(e => e.classList.remove('d-none'));
      }

      document.getElementById('insuranceNumber').placeholder = ['edn', 'ubf', 'ur', 'prime'].includes(val) ?
        'Card Number' :
        "Num d'affiliation";
    });

    // Bootstrap validation
    (() => {
      'use strict';
      document.querySelectorAll('.needs-validation').forEach(form => {
        form.addEventListener('submit', event => {
          if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
          }
          form.classList.add('was-validated');
        }, false);
      });
    })();
  </script>

</body>

</html>