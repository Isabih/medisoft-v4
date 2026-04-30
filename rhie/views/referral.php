<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>External Transfer Form</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    body {
      background: #eee;
    }

    .paper {
      width: 210mm;
      margin: 20px auto;
      background: white;
      padding: 20px;
      border: 2px solid #000;
      font-size: 13px;
    }

    .line {
      border-bottom: 1px dotted #000;
      display: inline-block;
      min-width: 150px;
    }

    .full-line {
      border-bottom: 1px dotted #000;
      width: 100%;
      height: 18px;
      margin-top: 4px;
    }

    .header {
      display: flex;
      justify-content: space-between;
    }

    .header-right {
      width: 38%;
      border: 2px solid #000;
      padding: 6px;
      font-size: 12px;
    }

    .title {
      text-align: center;
      font-weight: bold;
      text-decoration: underline;
      margin-top: 10px;
    }
  </style>
</head>

<body>

  <div class="container mt-3">

    <!-- INPUTS -->
    <div class="card p-3 mb-3">
      <div class="row">
        <div class="col-md-4">
          <label>UPID</label>
          <input type="text" id="upid" class="form-control" placeholder="Enter UPID">
        </div>

        <div class="col-md-4">
          <label>Resource ID</label>
          <input type="text" id="resource_id" class="form-control">
        </div>

        <div class="col-md-4 d-flex align-items-end">
          <button onclick="loadPatient()" class="btn btn-primary w-100">
            Load Patient
          </button>
        </div>
      </div>
    </div>

    <!-- PDF BUTTON -->
    <div class="text-end mb-2">
      <a href="Facility_transfer_forms_2020-1.pdf" target="_blank" class="btn btn-danger">
        View PDF
      </a>
    </div>

  </div>

  <!-- FORM -->
  <div class="paper">

    <div class="header">
      <div>
        <strong>REPUBLIC OF RWANDA</strong><br>
        <strong>MINISTRY OF HEALTH</strong>
      </div>

      <div class="header-right">
        Province: <span id="province" class="line"></span><br>
        District: <span id="district" class="line"></span><br>
        Name of Hospital: <span class="line"></span><br>
        Name of Referring Facility: <span class="line"></span><br>
        Referring Unit: <span class="line"></span><br>
        Receiving Clinician/Phone: <span class="line"></span>
      </div>
    </div>

    <div class="title">EXTERNAL TRANSFER FORM</div>

    <!-- CLIENT -->
    <div class="section">
      Client Name: <span id="client_name" class="line"></span>
      Serial number in register/EMR ID: <span id="upid_display" class="line"></span>
    </div>

    <div class="section">
      Age(DOB): <span id="dob" class="line"></span>
      Sex: <span id="gender" class="line"></span>
      Name of caregiver: <span id="caregiver" class="line"></span>
      Telephone: <span id="phone" class="line"></span>
    </div>

    <div class="section">
      District: <span id="district_cl" class="line"></span>
      Sector: <span id="sector" class="line"></span>
      Cell: <span id="cell" class="line"></span>
      Village: <span id="village" class="line"></span>
    </div>

  </div>

  <script src="js/referral.js"></script>

</body>

</html>