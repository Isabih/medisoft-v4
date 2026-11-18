<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Patient Form</title>
  <style>
    .hidden {
      display: none;
    }
  </style>
</head>
<body>
  <div class="container-fluid py-4">
    <input type="hidden" id="entry_id" value="">

    <div class="card mb-4">
      <div class="card-header d-flex align-items-center justify-content-between">
        <span>1. PERSON DETAILS</span>
      </div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Patient</label>
            <input type="text" class="form-control" name="person">
          </div>

          <div class="col-md-6">
            <label class="form-label">Marital Status</label>
            <select class="form-control mb-2" required>
              <option value="">--Select--</option>
              <option value="single">Single</option>
              <option value="married">Married</option>
              <option value="divorced">Divorced</option>
              <option value="widow">Widow</option>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">Patient Name</label>
            <input type="text" class="form-control">
          </div>

          <div class="col-md-6">
            <label class="form-label">Blood Group</label>
            <select class="form-control mb-2" required>
              <option value="">--Select--</option>
              <option value="A+">A positive</option>
              <option value="A-">A negative</option>
              <option value="AB+">AB positive</option>
              <option value="AB-">AB negative</option>
              <option value="O+">O positive</option>
              <option value="O-">O negative</option>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">UPID</label>
            <input type="text" class="form-control">
          </div>

          <div class="col-md-6">
            <label class="form-label">Phone Number</label>
            <input type="text" class="form-control">
          </div>

          <div class="col-md-6">
            <label class="form-label">DOB</label>
            <input type="date" class="form-control" max="">
          </div>

          <div class="col-md-6">
            <label class="form-label">Accompanied by her partner</label>
            <select id="partnerSelect" class="form-control mb-2" required>
              <option value="">--Select--</option>
              <option value="yes">Yes</option>
              <option value="no">No</option>
            </select>
          </div>

          <div id="partnerNameDiv" class="col-md-6 hidden">
            <label class="form-label">If yes, Partner's Name</label>
            <input type="text" id="partnerName" class="form-control">
          </div>

          <div class="col-md-6">
            <label class="form-label">Gender</label>
            <input type="text" class="form-control">
          </div>

          <div class="col-md-6">
            <label class="form-label">Religion</label>
             <select id="partnerSelect" class="form-control mb-2" required>
              <option value="">--Select--</option>
              <option value="yes">Muslim</option>
              <option value="no">Catholic</option>
               <option value="no">Adventist</option>
               <option value="no">Protestant</option>
               <option value="no">other</option>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">Date</label>
            <input type="date" id="currentDate" class="form-control" readonly>
          </div>

          <div class="col-md-6">
            <label class="form-label">Gravida (G)</label>
            <input type="text" class="form-control">
          </div>

          <div class="col-md-6">
            <label class="form-label">LMP</label>
            <input type="date" id="lmp" class="form-control">
          </div>

          <div class="col-md-6">
            <label class="form-label">Number of abortions</label>
            <input type="text" class="form-control">
          </div>

          <div class="col-md-6">
            <label class="form-label">Number of pregnancy in week(s)</label>
            <input type="text" id="pregnancyWeeks" class="form-control" readonly>
          </div>

          <div class="col-md-6">
            <label class="form-label">EDD</label>
            <input type="date" id="edd" class="form-control" readonly>
          </div>
        </div>
      </div>
    </div>

    <div class="card mb-4">
      <div class="card-header d-flex align-items-center justify-content-between">
        <span>Patient Residence</span>
      </div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Province</label>
            <input type="text" class="form-control">
          </div>

          <div class="col-md-6">
            <label class="form-label">Cell</label>
            <input type="text" class="form-control">
          </div>

          <div class="col-md-6">
            <label class="form-label">District</label>
            <input type="text" class="form-control">
          </div>

          <div class="col-md-6">
            <label class="form-label">Village</label>
            <input type="text" class="form-control">
          </div>

          <div class="col-md-6">
            <label class="form-label">Sector</label>
            <input type="text" class="form-control">
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>
    // Show partner name field based on selection
    const partnerSelect = document.getElementById('partnerSelect');
    const partnerNameDiv = document.getElementById('partnerNameDiv');

    partnerSelect.addEventListener('change', () => {
      if (partnerSelect.value === 'yes') {
        partnerNameDiv.classList.remove('hidden');
      } else {
        partnerNameDiv.classList.add('hidden');
      }
    });

    // Auto-set current date
    const currentDate = document.getElementById('currentDate');
    const today = new Date().toISOString().split('T')[0];
    currentDate.value = today;
    document.querySelector('input[type="date"][name="DOB"]')?.setAttribute('max', today);

    // Calculate EDD and pregnancy weeks
    const lmpInput = document.getElementById('lmp');
    const eddInput = document.getElementById('edd');
    const pregnancyWeeksInput = document.getElementById('pregnancyWeeks');

    lmpInput.addEventListener('change', () => {
      const lmpDate = new Date(lmpInput.value);
      if (isNaN(lmpDate)) return;

      // Expected Due Date = LMP + 280 days
      const eddDate = new Date(lmpDate);
      eddDate.setDate(lmpDate.getDate() + 280);
      eddInput.value = eddDate.toISOString().split('T')[0];

      // Pregnancy weeks = (today - LMP) / 7
      const diffInMs = new Date(today) - lmpDate;
      const weeks = Math.floor(diffInMs / (1000 * 60 * 60 * 24 * 7));
      pregnancyWeeksInput.value = weeks >= 0 ? weeks : 0;
    });
  </script>
</body>
</html>
