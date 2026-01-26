<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Vital Signs</title>

  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    body {
      background: #f8fafc;
      font-family: "Inter", sans-serif;
    }

    .vital-card {
      border-radius: 14px;
      border: 1px solid #e5e7eb;
      background: #ffffff;
      padding: 18px;
      margin-bottom: 16px;
    }

    .vital-title {
      font-weight: 600;
      font-size: 15px;
      color: #111827;
    }

    .vital-value {
      font-size: 22px;
      font-weight: 700;
    }

    .status-normal {
      color: #16a34a;
      font-weight: 600;
    }

    .status-warning {
      color: #ea580c;
      font-weight: 600;
    }

    .status-danger {
      color: #dc2626;
      font-weight: 600;
    }

    .vital-desc {
      font-size: 13px;
      color: #6b7280;
      margin-top: 8px;
    }

    .section-title {
      font-weight: 700;
      font-size: 16px;
      margin: 18px 0 12px;
    }

    .header-info {
      font-size: 13px;
      color: #6b7280;
    }
  </style>
</head>

<body>

  <div class="container py-4">

    <!-- Header -->
    <div class="mb-3">
      <div class="header-info">
        <strong>User:</strong> 8186 <br>
        <strong>Date:</strong> 2026-01-26 07:50
      </div>
    </div>

    <div class="section-title">Primary Vital Signs</div>

    <!-- ROW -->
    <div class="row g-3">

      <!-- Blood Pressure -->
      <div class="col-lg-3 col-md-6 col-sm-12">
        <div class="vital-card h-100">
          <div class="d-flex justify-content-between">
            <div class="vital-title">Blood Pressure</div>
            <div class="text-end">
              <div class="vital-value">115/72</div>
              <div class="status-normal">Normal</div>
            </div>
          </div>
          <div class="vital-desc">
            Normal range (90/60 – 130/80 mmHg)
          </div>
        </div>
      </div>

      <!-- Heart Rate -->
      <div class="col-lg-3 col-md-6 col-sm-12">
        <div class="vital-card h-100">
          <div class="d-flex justify-content-between">
            <div class="vital-title">Heart Rate</div>
            <div class="text-end">
              <div class="vital-value">100 bpm</div>
              <div class="status-danger">Needs Attention</div>
            </div>
          </div>
          <div class="vital-desc">
            Outside normal range.
          </div>
        </div>
      </div>

      <!-- Respiration Rate -->
      <div class="col-lg-3 col-md-6 col-sm-12">
        <div class="vital-card h-100">
          <div class="d-flex justify-content-between">
            <div class="vital-title">Respiration</div>
            <div class="text-end">
              <div class="vital-value">19 /min</div>
              <div class="status-normal">Normal</div>
            </div>
          </div>
          <div class="vital-desc">
            Normal range 12–20 breaths/min
          </div>
        </div>
      </div>

      <!-- PRQ -->
      <div class="col-lg-3 col-md-6 col-sm-12">
        <div class="vital-card h-100">
          <div class="d-flex justify-content-between">
            <div class="vital-title">PRQ</div>
            <div class="text-end">
              <div class="vital-value">5.2</div>
              <div class="status-warning">Monitor</div>
            </div>
          </div>
          <div class="vital-desc">
            Slight imbalance detected.
          </div>
        </div>
      </div>

    </div>

  </div>


</body>

</html>