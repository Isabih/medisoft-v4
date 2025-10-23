<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Social Demographic Information</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light py-4">

<div class="container">
  <div class="card shadow-sm">
    <div class="card-header bg-primary text-white">
      <h5 class="mb-0">Social Demographic Information</h5>
    </div>
    <div class="card-body">
      <form class="row g-3">

        <!-- Patient Name -->
        <div class="col-md-6">
          <label for="patientName" class="form-label">Patient Name</label>
          <input type="text" class="form-control" id="patientName" maxlength="100"
                 pattern="[A-Za-z\s]+" placeholder="Enter full name" required>
          <div class="form-text">Letters and spaces only, max 100 characters.</div>
        </div>

        <!-- UPID -->
        <div class="col-md-6">
          <label for="upid" class="form-label">UPID</label>
          <input type="text" class="form-control" id="upid" pattern="[A-Za-z0-9]+" placeholder="Unique ID" required>
          <div class="form-text">Alphanumeric and must be unique.</div>
        </div>

        <!-- Date of Birth -->
        <div class="col-md-6">
          <label for="dob" class="form-label">Date of Birth</label>
          <input type="date" class="form-control" id="dob" min="1900-01-01" max="<?= date('Y-m-d'); ?>" required>
          <div class="form-text">Date must be between 1900 and today.</div>
        </div>

        <!-- Age -->
        <div class="col-md-6">
          <label for="age" class="form-label">Age</label>
          <input type="number" class="form-control" id="age" min="0" max="120" required>
        </div>

        <!-- Gender -->
        <div class="col-md-6">
          <label for="gender" class="form-label">Gender</label>
          <select id="gender" class="form-select" required>
            <option value="">Choose...</option>
            <option>Female</option>
            <option>Male</option>
            <option>Other</option>
            <option>Prefer not to say</option>
          </select>
        </div>

        <!-- Insurance -->
        <div class="col-md-6">
          <label for="insurance" class="form-label">Insurance</label>
          <select id="insurance" class="form-select" required>
            <option value="">Choose...</option>
            <option>CBHI / Mutuelle</option>
            <option>Social Insurance (RAMA, MMI, MIS/UR)</option>
            <option>Private Insurance</option>
            <option>None</option>
          </select>
        </div>

        <!-- Religion -->
        <div class="col-md-6">
          <label for="religion" class="form-label">Religion</label>
          <select id="religion" class="form-select">
            <option value="">Choose...</option>
            <option>Catholic</option>
            <option>Protestant</option>
            <option>Adventist</option>
            <option>Muslim</option>
            <option>Traditional</option>
            <option>Jehovah’s Witness</option>
            <option>Other</option>
            <option>No religion</option>
          </select>
        </div>

        <!-- Marital Status -->
        <div class="col-md-6">
          <label for="maritalStatus" class="form-label">Marital Status</label>
          <select id="maritalStatus" class="form-select">
            <option value="">Choose...</option>
            <option>Single</option>
            <option>Married</option>
            <option>Cohabiting</option>
            <option>Divorced</option>
            <option>Separated</option>
            <option>Widowed</option>
          </select>
        </div>

        <!-- Blood Group -->
        <div class="col-md-6">
          <label for="bloodGroup" class="form-label">Blood Group</label>
          <select id="bloodGroup" class="form-select">
            <option value="">Choose...</option>
            <option>A+</option>
            <option>A−</option>
            <option>B+</option>
            <option>B−</option>
            <option>AB+</option>
            <option>AB−</option>
            <option>O+</option>
            <option>O−</option>
            <option>Unknown</option>
          </select>
        </div>

        <!-- Phone Number -->
        <div class="col-md-6">
          <label for="phoneNumber" class="form-label">Phone Number</label>
          <input type="tel" class="form-control" id="phoneNumber" pattern="^\+2507\d{8}$" placeholder="+2507XXXXXXXX" required>
          <div class="form-text">Format: +2507XXXXXXXX (12 digits).</div>
        </div>

        <!-- Accompanied by Partner -->
        <div class="col-md-6">
          <label for="accompanied" class="form-label">Accompanied by Partner</label>
          <select id="accompanied" class="form-select" onchange="togglePartnerName()" required>
            <option value="">Choose...</option>
            <option>Yes</option>
            <option>No</option>
          </select>
        </div>

        <!-- Partner’s Name -->
        <div class="col-md-6" id="partnerNameField" style="display:none;">
          <label for="partnerName" class="form-label">Partner’s Name</label>
          <input type="text" class="form-control" id="partnerName" pattern="[A-Za-z\s]*" placeholder="Enter partner’s name">
          <div class="form-text">Optional; letters and spaces only.</div>
        </div>

        <!-- Submit -->
        <div class="col-12 text-end mt-3">
          <button type="submit" class="btn btn-primary px-4">Submit</button>
        </div>

      </form>
    </div>
  </div>
</div>

<script>
  // Show/hide partner name field based on dropdown
  function togglePartnerName() {
    const select = document.getElementById('accompanied');
    const field = document.getElementById('partnerNameField');
    field.style.display = (select.value === 'Yes') ? 'block' : 'none';
  }
</script>

</body>
</html>
