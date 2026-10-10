<?php require_once __DIR__ . '/../config/app_paths.php'; ?>
<!DOCTYPE html>
<html lang="en">
<?php
include __DIR__ . '/../link_base_url.php';
?>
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
      height: 100%;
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

    /* STATUS BADGES (ONLY SPAN) */
    .status-badge {
      font-size: 12px;
      font-weight: 600;
      padding: 4px 10px;
      border-radius: 999px;
      white-space: nowrap;
    }

    .status-normal {
      background: #ecfdf5;
      color: #047857;
    }

    .status-high {
      background: #fff7ed;
      color: #c2410c;
    }

    .status-low {
      background: #eff6ff;
      color: #1d4ed8;
    }

    .status-critical {
      background: #fef2f2;
      color: #b91c1c;
    }

    .status-unknown {
      background: #f3f4f6;
      color: #374151;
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
		const base_url = "<?= BASE_URL ?>";
    // alert(base_url);
    document.getElementById('patientId').innerText = patient_id;
    document.getElementById('visitDate').innerText = date;

    function getStatusClass(status) {
      if (!status) return 'status-unknown';

      const s = status.toLowerCase();

      if (s.includes('normal')) return 'status-normal';
      if (s.includes('fair') || s.includes('monitor') || s.includes('high')) return 'status-high';
      if (s.includes('low')) return 'status-low';
      if (s.includes('critical') || s.includes('danger') || s.includes('needs')) return 'status-critical';

      return 'status-unknown';
    }

    fetch(base_url + `../app/api/zakhealth/get_zakhealth_vital_api.php?client_id=${patient_id}&date=${date}`)
      .then(res => res.json())
      .then(res => {

        const container = document.getElementById('vitalRow');

        if (!res.status || !res.data || res.data.length === 0) {
          container.innerHTML = `
            <div class="col-12">
              <div class="alert alert-warning">No vital signs found.</div>
            </div>`;
          return;
        }

        // 🔒 FILTER: ONLY is_transferred = 0
        const pendingVitals = res.data.filter(v => String(v.is_transferred) === '0');

        if (pendingVitals.length === 0) {
          container.innerHTML = `
            <div class="col-12">
              <div class="alert alert-info">
                All vital signs have already been transferred.
              </div>
            </div>`;
          return;
        }

        pendingVitals.forEach(v => {
          container.innerHTML += `
            <div class="col-lg-3 col-md-6 col-sm-12">
              <div class="vital-card">

                <div class="d-flex justify-content-between align-items-center">
                  <div class="vital-title">${v.vital_name}</div>
                  <span class="status-badge ${getStatusClass(v.status)}">
                    ${v.status}
                  </span>
                </div>

                <div class="vital-value mt-2">
                  ${v.vital_value}
                </div>

                <div class="vital-desc mt-1">
                  ${v.measurement_time}
                </div>

                <div class="vital-desc mt-2">
                  ${v.explanation ?? ''}
                </div>

              </div>
            </div>`;
        });
      })
      .catch(() => {
        document.getElementById('vitalRow').innerHTML = `
          <div class="col-12">
            <div class="alert alert-danger">Failed to load vital signs.</div>
          </div>`;
      });

    function confirmVitals() {
      if (!confirm('Confirm and save these vital signs?')) return;

      fetch('<?= app_href('app/api/zakhealth/confirm_zakhealth_vital_api.php') ?>', {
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

      fetch('<?= app_href('app/api/zakhealth/cancel_zakhealth_vital_api.php') ?>', {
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