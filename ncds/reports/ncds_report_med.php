<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
  <meta charset="utf-8">
  <title>Dashboard - Home</title>
  <link rel="stylesheet" href="../../bootstrap/css/bootstrap.min.css">
  <script src="https://code.jquery.com/jquery-3.5.1.js"></script>
  <script src="../../bootstrap/js/bootstrap.min.js"></script>

  <!-- Font Awesome & Icons -->
  <link href="../../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link href="../../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
  <link href="../../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
  <link rel="shortcut icon" href="../../img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="../../css/sidenav-home.css">
  <link rel="stylesheet" href="../../css/sidemenu.css">

  <!-- DataTables -->
  <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css">

  <!-- DataTables Buttons (Excel export) -->
  <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap4.min.css">
  <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
  <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap4.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
  <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
  <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>

  <style>
    body {
      margin: 0;
      padding: 0;
      background-image: url('../../img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Arial', sans-serif;
    }

    table th,
    table td {
      font-size: 0.875rem;
      white-space: normal;
      word-break: break-word;
    }
  </style>
<?php require_once __DIR__ . '/../../lang/i18n_tag.php'; ?>
</head>

<body>
  <?php include "sections/sidenav.html"; ?>
  <div class="container-fluid">
    <div class="container">
      <!-- header section -->
      <?php
      require "../../php/reports-ncds-header.php";
      createHeaderDash('home', 'Dashboard', 'NCDs - Records');
      ?>

      <div class="container">
        <h4 class="mb-4">Diabetes Follow-up Reports</h4>

        <!-- Filter inputs -->
        <div class="mb-3 d-flex gap-2 flex-wrap align-items-center">
          <input type="date" id="fromDate" class="form-control form-control-sm w-auto mx-2" />
          <input type="date" id="toDate" class="form-control form-control-sm w-auto mx-2" />
          <button id="filterBtn" class="btn btn-primary btn-sm">Filter</button>
        </div>

        <!-- Table -->
        <table class="table table-bordered table-striped table-hover align-middle w-100" id="reportTable">
          <thead class="table-primary">
            <tr class="text-nowrap">
              <th>ID</th>
              <th>Patient</th>
              <th>Full Name</th>
              <th>Date Enrollment</th>
              <th>Date Follow-up</th>
              <th colspan="">Glycemia</th>
              <th>Unit</th>
              <!-- <th colspan="">Glucose Test Method</th> -->
              <!-- <th>Unit</th> -->
              <th colspan="">HbA1C</th>
              <th>Unit</th>
              <th>Height</th>
              <th>Systole</th>
              <th>Diastole</th>
              <th>Weight</th>
              <th>BMI</th>
              <th>Diagnosis Title</th>
              <th>Diagnosis Follow-up Name</th>
              <th>Selected Diagnosis Name</th>
            </tr>
          </thead>
          <tbody id="reportBody">
            <!-- Rows here -->
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <script>
    document.getElementById('filterBtn').addEventListener('click', function(e) {
      e.preventDefault();

      const fromDate = document.getElementById('fromDate').value;
      const toDate = document.getElementById('toDate').value;

      const from = fromDate || getToday();
      const to = toDate || getToday();

      fetchDataForDates(from, to);
    });

    function fetchDataForDates(from, to) {
      const base_url = "../../app";
      const apiUrl = `${base_url}/api/diabetes-report.php?from=${from}&to=${to}`;

      fetch(apiUrl)
        .then(response => {
          if (!response.ok) throw new Error('Network response was not ok');
          return response.json();
        })
        .then(res => {
          if (res.status === 'success' && Array.isArray(res.data)) {
            populateTable(res.data);
          } else {
            alert(res.message || 'No records found.');
            populateTable([]);
          }
        })
        .catch(error => {
          console.error('Fetch error:', error);
          alert('Failed to fetch data.');
        });
    }

    function populateTable(data) {
      const tbody = document.getElementById('reportBody');
      tbody.innerHTML = '';

      if (!Array.isArray(data) || data.length === 0) {
        tbody.innerHTML = '<tr><td colspan="16" class="text-center">No records found.</td></tr>';
      } else {
        data.forEach((item, index) => {
          let hba1cDisplay = '';
          switch (Number(item.hba1c)) {
            case 1:
              hba1cDisplay = 'Positive';
              break;
            case 2:
              hba1cDisplay = item.hba1c_comment || '';
              break;
            case 3:
              hba1cDisplay = 'Negative';
              break;
            case 4:
              hba1cDisplay = 'Not Done';
              break;
            default:
              hba1cDisplay = '';
              break;
          }
          const glycemiaValue = item.glycemia || '';
          const hb1acValue = item.hba1c_comment || '';
          const glucoseValue = item.glucose_test_method || '';
          const glycemiaMatch = glycemiaValue.match(/^([\d.]+)\s*(.*)$/) || [];
          const hb1acMatch = hb1acValue.match(/^([\d.]+)\s*(.*)$/) || [];
          const glucoseMatch = glucoseValue.match(/^([\d.]+)\s*(.*)$/) || [];
          const glycemiaNumber = glycemiaMatch[1] || '';
          const glycemiaUnit = glycemiaMatch[2] || '';
          const hb1acNumber = hb1acMatch[1] || '';
          const hb1acUnit = hb1acMatch[2] || '';
          const glucoseNumber = glucoseMatch[1] || '';
          const glucoseUnit = glucoseMatch[2] || '';

          const row = document.createElement('tr');
          row.innerHTML = `
            <td>${index + 1}</td>
            <td>${item.patient_id || ''}</td>
            <td>${item.full_name || ''}</td>
            <td>${item.date_erollement || ''}</td>
            <td>${item.date_followup || item.date_erollement || ''}</td>
            <td>${glycemiaNumber}</td>
            <td>${glycemiaUnit}</td>
            <td>${hb1acNumber}</td>
            <td>${hb1acUnit}</td>
            <td>${item.height || ''}</td>
            <td>${item.systole || ''}</td>
            <td>${item.diastole || ''}</td>
            <td>${item.weight || ''}</td>
            <td>${item.bmi || ''}</td>
            <td>Diabetes</td>
            <td>${item.enrolled_by || ''}</td>
            <td>Diabetes</td>
          `;


          // ✅ Optional debug: check td count
          const tdCount = row.querySelectorAll('td').length;
          if (tdCount !== 16) {
            console.warn(`⚠️ Row ${index + 1} has ${tdCount} <td> elements. Expected 16.`);
          }

          tbody.appendChild(row);
        });
      }

      // 🔁 Reinitialize DataTable safely
      if ($.fn.DataTable.isDataTable('#reportTable')) {
        $('#reportTable').DataTable().clear().destroy();
      }

      $('#reportTable').DataTable({
        dom: 'Bfrtip',
        buttons: [{
            extend: 'excelHtml5',
            title: 'Diabetes_Followup_Report'
          },
          {
            extend: 'csvHtml5',
            title: 'Diabetes_Followup_Report'
          },
          {
            extend: 'print',
            title: 'Diabetes Follow-up Report'
          }
        ]
      });
    }

    function getToday() {
      const today = new Date();
      return today.toISOString().split('T')[0];
    }
  </script>

</body>

</html>