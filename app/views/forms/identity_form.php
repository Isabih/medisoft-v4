<!DOCTYPE html>
<html lang="en">


<head>
  <meta charset="UTF-8">
  <title>Citizen Identity</title>
  <meta charset="UTF-8">
  <title>Citizen Identity</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    body {
      background: #f4f6f9;
    }

    .card {
      border-radius: 14px;
    }

    .form-label {
      font-weight: 600;
    }
  </style>
  <style>
    body {
      background: #f4f6f9;
    }

    .card {
      border-radius: 14px;
    }

    .form-label {
      font-weight: 600;
    }
  </style>
</head>


<body>

  <div class="container my-5">
  <div class="container my-5">
    <div class="card shadow-sm">
      <div class="card-header bg-primary text-white">
        <h5 class="mb-0">Citizen Identification Details</h5>
      </div>
      <div class="card-header bg-primary text-white">
        <h5 class="mb-0">Citizen Identification Details</h5>
      </div>

      <div class="card-body">
        <form id="identityForm">
          <div class="row g-3">
      <div class="card-body">
        <form id="identityForm">
          <div class="row g-3">

            <div class="col-md-4">
              <label class="form-label">Document Type</label>
              <input type="text" class="form-control" id="documentType" value="NID" readonly>
            </div>
            <div class="col-md-4">
              <label class="form-label">Document Type</label>
              <input type="text" class="form-control" id="documentType" value="NID" readonly>
            </div>

            <div class="col-md-4">
              <label class="form-label">Document Number</label>
              <input type="text" class="form-control" id="documentNumber" placeholder="Enter NID">
            </div>
            <div class="col-md-4">
              <label class="form-label">Document Number</label>
              <input type="text" class="form-control" id="documentNumber" placeholder="Enter NID">
            </div>

            <div class="col-md-4">
              <label class="form-label">UPI</label>
              <input type="text" class="form-control" id="upi" readonly>
            </div>
            <div class="col-md-4">
              <label class="form-label">UPI</label>
              <input type="text" class="form-control" id="upi" readonly>
            </div>

            <div class="col-md-6">
              <label class="form-label">Surname</label>
              <input type="text" class="form-control" id="surName" readonly>
            </div>
            <div class="col-md-6">
              <label class="form-label">Surname</label>
              <input type="text" class="form-control" id="surName" readonly>
            </div>

            <div class="col-md-6">
              <label class="form-label">Post Names</label>
              <input type="text" class="form-control" id="postNames" readonly>
            </div>
            <div class="col-md-6">
              <label class="form-label">Post Names</label>
              <input type="text" class="form-control" id="postNames" readonly>
            </div>

            <div class="col-md-6">
              <label class="form-label">Father Name</label>
              <input type="text" class="form-control" id="fatherName" readonly>
            </div>
            <div class="col-md-6">
              <label class="form-label">Father Name</label>
              <input type="text" class="form-control" id="fatherName" readonly>
            </div>

            <div class="col-md-6">
              <label class="form-label">Mother Name</label>
              <input type="text" class="form-control" id="motherName" readonly>
            </div>
            <div class="col-md-6">
              <label class="form-label">Mother Name</label>
              <input type="text" class="form-control" id="motherName" readonly>
            </div>

            <div class="col-md-3">
              <label class="form-label">Sex</label>
              <input type="text" class="form-control" id="sex" readonly>
            </div>
            <div class="col-md-3">
              <label class="form-label">Sex</label>
              <input type="text" class="form-control" id="sex" readonly>
            </div>

            <div class="col-md-3">
              <label class="form-label">Date of Birth</label>
              <input type="text" class="form-control" id="dateOfBirth" readonly>
            </div>
            <div class="col-md-3">
              <label class="form-label">Date of Birth</label>
              <input type="text" class="form-control" id="dateOfBirth" readonly>
            </div>

            <div class="col-md-6">
              <label class="form-label">Place of Birth</label>
              <input type="text" class="form-control" id="placeOfBirth" readonly>
            </div>
            <div class="col-md-6">
              <label class="form-label">Place of Birth</label>
              <input type="text" class="form-control" id="placeOfBirth" readonly>
            </div>

            <div class="col-md-4">
              <label class="form-label">District</label>
              <input type="text" class="form-control" id="domicileDistrict" readonly>
            </div>
            <div class="col-md-4">
              <label class="form-label">District</label>
              <input type="text" class="form-control" id="domicileDistrict" readonly>
            </div>

            <div class="col-md-4">
              <label class="form-label">Sector</label>
              <input type="text" class="form-control" id="domicileSector" readonly>
            </div>
            <div class="col-md-4">
              <label class="form-label">Sector</label>
              <input type="text" class="form-control" id="domicileSector" readonly>
            </div>

            <div class="col-md-4">
              <label class="form-label">Village</label>
              <input type="text" class="form-control" id="domicileVillage" readonly>
            </div>
            <div class="col-md-4">
              <label class="form-label">Village</label>
              <input type="text" class="form-control" id="domicileVillage" readonly>
            </div>

          </div>
        </form>
      </div>
          </div>
        </form>
      </div>
    </div>
  </div>
  </div>

  <script>
    const docInput = document.getElementById('documentNumber');
    const docType = document.getElementById('documentType');

    docInput.addEventListener('blur', fetchCitizen);
    docInput.addEventListener('keypress', e => {
      // if (e.key === 'Enter') {
        e.preventDefault();
        fetchCitizen();
      // }
    });

    function fetchCitizen() {
      const documentNumber = docInput.value.trim();
      const documentType = docType.value;

      if (!documentNumber) return;

      fetch('fetch_citizen.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({
          documentType: documentType,
          documentNumber: documentNumber
        })
      })
      .then(res => res.json())
      .then(json => {
  <script>
    const docInput = document.getElementById('documentNumber');
    const docType = document.getElementById('documentType');

    docInput.addEventListener('blur', fetchCitizen);
    docInput.addEventListener('keypress', e => {
      // if (e.key === 'Enter') {
        e.preventDefault();
        fetchCitizen();
      // }
    });

    function fetchCitizen() {
      const documentNumber = docInput.value.trim();
      const documentType = docType.value;

      if (!documentNumber) return;

      fetch('fetch_citizen.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({
          documentType: documentType,
          documentNumber: documentNumber
        })
      })
      .then(res => res.json())
      .then(json => {
        if (json.status !== 'ok') {
          alert(json.message || 'Citizen not found');
          return;
          alert(json.message || 'Citizen not found');
          return;
        }

        const d = json.data;
        document.getElementById('upi').value = d.upi || '';
        document.getElementById('surName').value = d.surName || '';
        document.getElementById('postNames').value = d.postNames || '';
        document.getElementById('fatherName').value = d.fatherName || '';
        document.getElementById('motherName').value = d.motherName || '';
        document.getElementById('sex').value = d.sex || '';
        document.getElementById('dateOfBirth').value = d.dateOfBirth || '';
        document.getElementById('placeOfBirth').value = d.placeOfBirth || '';
        document.getElementById('domicileDistrict').value = d.domicileDistrict || '';
        document.getElementById('domicileSector').value = d.domicileSector || '';
        document.getElementById('domicileVillage').value = d.villageId || '';

      })
      .catch(err => {
        document.getElementById('upi').value = d.upi || '';
        document.getElementById('surName').value = d.surName || '';
        document.getElementById('postNames').value = d.postNames || '';
        document.getElementById('fatherName').value = d.fatherName || '';
        document.getElementById('motherName').value = d.motherName || '';
        document.getElementById('sex').value = d.sex || '';
        document.getElementById('dateOfBirth').value = d.dateOfBirth || '';
        document.getElementById('placeOfBirth').value = d.placeOfBirth || '';
        document.getElementById('domicileDistrict').value = d.domicileDistrict || '';
        document.getElementById('domicileSector').value = d.domicileSector || '';
        document.getElementById('domicileVillage').value = d.villageId || '';

      })
      .catch(err => {
        console.error(err);
        alert('Failed to fetch citizen data');
      });
    }
  </script>
        alert('Failed to fetch citizen data');
      });
    }
  </script>

</body>


</html>