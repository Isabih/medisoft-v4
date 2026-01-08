<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <!-- Favicon icon -->
  <link rel="shortcut icon" href="../../img/favicon.ico" type="image/x-icon" />
  <title>Health Dashboard</title>

  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

  <style>
    body {
      margin: 0;
      padding: 0;
      background-image: url('../../img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Arial', sans-serif;
    }

    .filter-bar {
      background: #fff;
      border-radius: 10px;
      padding: 15px;
      box-shadow: 0 2px 6px rgba(0,0,0,0.05);
    }

    .stat-card {
      background: #fff;
      border-radius: 12px;
      padding: 20px;
      box-shadow: 0 4px 10px rgba(0,0,0,0.08);
      position: relative;
      height: 100%;
    }

    .stat-icon {
      width: 44px;
      height: 44px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #fff;
      position: absolute;
      right: 20px;
      top: 20px;
      font-size: 20px;
    }

    .stat-title {
      font-size: 12px;
      color: #8c9aa5;
      text-transform: uppercase;
      font-weight: 600;
    }

    .stat-value {
      font-size: 28px;
      font-weight: 700;
      margin: 5px 0;
    }

    .stat-today {
      font-size: 13px;
      font-weight: 600;
    }
  </style>
</head>
<body>

<div class="container-fluid p-4">

  <!-- FILTER BAR -->
  <div class="filter-bar mb-4 bg-light">
    <div class="row g-2 align-items-center">
      <div class="col-md-2">
        <select class="form-select">
          <option>Select Facility</option>
        </select>
      </div>

      <div class="col-md-2">
        <input type="date" class="form-control">
      </div>

      <div class="col-md-2">
        <input type="date" class="form-control">
      </div>

      <div class="col-md-1">
        <button class="btn btn-primary w-100">
          <i class="bi bi-funnel"></i> Filter
        </button>
      </div>

      <div class="col-md-3 ms-auto">
        <select class="form-select">
          <option>Select District</option>
        </select>
      </div>

      <div class="col-md-2">
        <button class="btn btn-primary w-100">
          <i class="bi bi-download"></i> Download CSV
        </button>
      </div>
    </div>
  </div>

  <!-- STAT CARDS -->
  <div class="row g-4 bg-light">

    <!-- CARD -->
    <div class="col-xl-3 col-md-6">
      <div class="stat-card">
        <div class="stat-title">Total Patient Received</div>
        <div class="stat-value">1,384.0</div>
        <div class="stat-today text-danger">30.0 Today</div>
        <div class="stat-icon bg-danger">
          <i class="bi bi-hospital"></i>
        </div>
      </div>
    </div>

    <div class="col-xl-3 col-md-6">
      <div class="stat-card">
        <div class="stat-title">Total OPD Patients</div>
        <div class="stat-value">710</div>
        <div class="stat-today text-success">23 Today</div>
        <div class="stat-icon bg-info">
          <i class="bi bi-stethoscope"></i>
        </div>
      </div>
    </div>

    <div class="col-xl-3 col-md-6">
      <div class="stat-card">
        <div class="stat-title">Total Lab Exams</div>
        <div class="stat-value">610</div>
        <div class="stat-today text-warning">0 Today</div>
        <div class="stat-icon bg-warning">
          <i class="bi bi-beaker"></i>
        </div>
      </div>
    </div>

    <div class="col-xl-3 col-md-6">
      <div class="stat-card">
        <div class="stat-title">Total Pharmacy Dispensed</div>
        <div class="stat-value">935</div>
        <div class="stat-today text-success">0 Today</div>
        <div class="stat-icon bg-success">
          <i class="bi bi-capsule"></i>
        </div>
      </div>
    </div>

    <!-- SECOND ROW -->
    <div class="col-xl-3 col-md-6">
      <div class="stat-card">
        <div class="stat-title">IMCI Visits</div>
        <div class="stat-value">195</div>
        <div class="stat-today text-primary">7 Today</div>
        <div class="stat-icon bg-primary">
          <i class="bi bi-person"></i>
        </div>
      </div>
    </div>

    <div class="col-xl-3 col-md-6">
      <div class="stat-card">
        <div class="stat-title">Sales Invoices</div>
        <div class="stat-value">1,556</div>
        <div class="stat-today text-dark">31 Today</div>
        <div class="stat-icon bg-dark">
          <i class="bi bi-receipt"></i>
        </div>
      </div>
    </div>

    <div class="col-xl-3 col-md-6">
      <div class="stat-card">
        <div class="stat-title">Maternity Visits</div>
        <div class="stat-value">3</div>
        <div class="stat-today text-danger">0 Today</div>
        <div class="stat-icon bg-pink" style="background:#e83e8c">
          <i class="bi bi-gender-female"></i>
        </div>
      </div>
    </div>

    <div class="col-xl-3 col-md-6">
      <div class="stat-card">
        <div class="stat-title">ANC Visits</div>
        <div class="stat-value">36</div>
        <div class="stat-today text-muted">0 Today</div>
        <div class="stat-icon bg-secondary">
          <i class="bi bi-heart-pulse"></i>
        </div>
      </div>
    </div>

  </div>
</div>

</body>
</html>
