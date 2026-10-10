<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>FHIR Patient Record</title>

  <!-- Bootstrap -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    body {
      background: #f4f6f9;
    }

    .card {
      border-radius: 16px;
    }

    .form-label {
      font-weight: 600;
    }
  </style>
</head>

<body>

  <div class="container my-5">
    <div class="card shadow-sm">
      <div class="card-header bg-success text-white">
        <h5 class="mb-0">FHIR Patient Information</h5>
      </div>

      <div class="card-body">
        <form id="patientForm">
          <div class="row g-3">

            <div class="col-md-4">
              <label class="form-label">UPI</label>
              <input type="text" id="upi" class="form-control" readonly>
            </div>

            <div class="col-md-4">
              <label class="form-label">NID</label>
              <input type="text" id="nid" class="form-control" readonly>
            </div>

            <div class="col-md-4">
              <label class="form-label">Gender</label>
              <input type="text" id="gender" class="form-control" readonly>
            </div>

            <div class="col-md-6">
              <label class="form-label">Family Name</label>
              <input type="text" id="family" class="form-control" readonly>
            </div>

            <div class="col-md-6">
              <label class="form-label">Given Name</label>
              <input type="text" id="given" class="form-control" readonly>
            </div>

            <div class="col-md-6">
              <label class="form-label">Phone Number</label>
              <input type="text" id="phone" class="form-control" readonly>
            </div>

            <div class="col-md-6">
              <label class="form-label">District</label>
              <input type="text" id="district" class="form-control" readonly>
            </div>

            <div class="col-md-6">
              <label class="form-label">Province</label>
              <input type="text" id="province" class="form-control" readonly>
            </div>

            <div class="col-md-6">
              <label class="form-label">Country</label>
              <input type="text" id="country" class="form-control" readonly>
            </div>

          </div>
        </form>
      </div>
    </div>
  </div>

  <script>
    fetch('get_patient_fhir.php')
      .then(res => res.json())
      .then(bundle => {

        if (!bundle.entry || bundle.entry.length === 0) {
          alert('No patient found');
          return;
        }

        const patient = bundle.entry[0].resource;

        // identifiers
        patient.identifier.forEach(id => {
          if (id.system === 'NID') document.getElementById('nid').value = id.value;
          if (id.system === 'UPI') document.getElementById('upi').value = id.value;
        });

        // name
        document.getElementById('family').value = patient.name[0].family;
        document.getElementById('given').value = patient.name[0].given.join(' ');

        // gender
        document.getElementById('gender').value = patient.gender.toUpperCase();

        // telecom
        if (patient.telecom && patient.telecom.length) {
          document.getElementById('phone').value = patient.telecom[0].value;
        }

        // address
        if (patient.address && patient.address.length) {
          document.getElementById('district').value = patient.address[0].district;
          document.getElementById('province').value = patient.address[0].state;
          document.getElementById('country').value = patient.address[0].country;
        }

      })
      .catch(err => {
        console.error(err);
        alert('Failed to load FHIR patient');
      });
  </script>

</body>

</html>