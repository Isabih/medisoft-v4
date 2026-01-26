<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Vital Signs Review</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    body {
      background: #f8fafc;
      font-family: Inter, sans-serif;
    }

    .vital-card {
      background: #fff;
      border: 1px solid #e5e7eb;
      border-radius: 14px;
      padding: 18px;
    }

    .vital-title {
      font-weight: 600;
      font-size: 15px;
    }

    .vital-value {
      font-size: 22px;
      font-weight: 700;
    }

    .vital-desc {
      font-size: 13px;
      color: #6b7280;
    }
  </style>
</head>

<body>

  <div class="container py-4">

    <!-- HEADER -->
    <div class="mb-3">
      <div class="text-muted small">
        <strong>Patient:</strong> <span id="patientId"></span><br>
        <strong>Date:</strong> <span id="visitDate"></span>
      </div>
    </div>

    <h6 class="fw-bold mb-3">Primary Vital Signs</h6>

    <!-- VITALS -->
    <div class="row g-3" id="vitalRow"></div>

    <!-- ACTION BUTTONS -->
    <div class="d-flex justify-content-end gap-2 mt-4">
      <button class="btn btn-outline-secondary" onclick="cancelVitals()">Cancel</button>
      <button class="btn btn-success" onclick="confirmVitals()">Confirm</button>
    </div>

  </div>

  <script>
    const params = new URLSearchParams(window.location.search);
    const patient_id = params.get('patient_id');
    const date = params.get('date');

    document.getElementById('patientId').innerText = patient_id;
    document.getElementById('visitDate').innerText = date;

    fetch(`http://localhost/hie/medisoft/app/api/zakhealth/get_zakhealth_vital_api.php?client_id=${patient_id}&date=${date}`)
      .then(res => res.json())
      .then(res => {

        const container = document.getElementById('vitalRow');

        if (!res.status || res.data.length === 0) {
          container.innerHTML = `
            <div class="col-12">
                <div class="alert alert-warning">No vital signs found.</div>
            </div>`;
          return;
        }

        res.data.forEach(v => {
          container.innerHTML += `
        <div class="col-lg-3 col-md-6 col-sm-12">
            <div class="vital-card h-100">
                <div class="d-flex justify-content-between">
                    <div class="vital-title">${v.vital_name}</div>
                </div>
                <div class="vital-value mt-2">${v.vital_value}</div>
                <div class="vital-desc mt-1">
                    ${v.measurement_time}
                </div>
            </div>
        </div>`;
        });
      });

    function confirmVitals() {
      if (!confirm('Confirm and save these vital signs?')) return;

      fetch('http://localhost/hie/medisoft/app/api/zakhealth/confirm_zakhealth_vital_api.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
          },
          body: `patient_id=${patient_id}&date=${date}`
        })
        .then(res => res.json())
        .then(res => {
          if (res.status) {
            alert('Vitals confirmed successfully');
            location.reload();
          } else {
            alert('Error confirming vitals');
          }
        });
    }

    function cancelVitals() {
      if (!confirm('Cancel these vital signs?')) return;

      fetch('http://localhost/hie/medisoft/app/api/zakhealth/cancel_zakhealth_vital_api.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
          },
          body: `patient_id=${patient_id}&date=${date}`
        })
        .then(res => res.json())
        .then(res => {
          if (res.status) {
            alert('Vitals canceled');
            location.reload();
          } else {
            alert('Error canceling vitals');
          }
        });
    }
  </script>

</body>

</html>