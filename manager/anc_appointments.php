<?php
include "../link2.php";
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
  <meta charset="utf-8">
  <title>ANC Appointments Management</title>
  <!-- Bootstrap CSS -->
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <script src="../js/jquery-3.6.0.min.js"></script>
  <script src="../bootstrap/js/bootstrap.min.js"></script>
  <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link href="../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
  <link href="../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
  <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="../css/sidenav-home.css">
  <link rel="stylesheet" href="../css/sidemenu.css">
  
  <style>
    body {
      margin: 0;
      padding: 0;
      background-image: url("../img/31.jpg");
      background-size: cover;
      background-attachment: fixed;
      font-family: "Arial", sans-serif;
    }
    .report-content {
      background: rgba(255, 255, 255, 0.95);
      border-radius: 15px;
      padding: 20px;
      margin: 20px 0;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }
    :root {
      --brand: #0f766e;
      --brand-dark: #134e4a;
      --soft: #f4fbfa;
      --line: #d9ece8;
    }
    .panel {
      background: #fff;
      border: 1px solid #e6edf5;
      border-radius: 18px;
      box-shadow: 0 10px 28px rgba(15, 23, 42, 0.05);
    }
    .section-title {
      color: var(--brand-dark);
      font-weight: 700;
      letter-spacing: .2px;
    }
    .table thead th {
      background: var(--soft);
      color: var(--brand-dark);
      border-color: var(--line);
      font-size: .9rem;
      white-space: nowrap;
      position: sticky;
      top: 0;
      z-index: 1;
    }
    .table td, .table th {
      vertical-align: middle;
      font-size: .92rem;
    }
    .nav-pills .nav-link {
      border-radius: 999px;
      color: #0f172a;
      background: #eef2f7;
      font-weight: 600;
      margin-right: 8px;
      margin-bottom: 8px;
    }
    .nav-pills .nav-link.active {
      background: var(--brand);
      color: #fff;
    }
  </style>
<?php require_once __DIR__ . '/../lang/i18n_tag.php'; ?>
</head>

<body>
  <?php include "sections/sidenav.html"; ?>
  
  <div class="container-fluid">
    <div class="container">
      <?php
      require "../php/reports-header.php";
      createHeaderDash('calendar-alt', 'ANC Appointments Management', 'Manage Scheduled & Missed Appointments');
      ?>
      
      <div class="report-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
          <h4 class="section-title mb-0">ANC Appointments Management</h4>
          <a href="hmis_monthly_report.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> Back to HMIS Report
          </a>
        </div>
        
        <div class="panel p-3 p-lg-4">
          <ul class="nav nav-pills mb-4 d-flex align-items-center" id="apptTabs">
            <li class="nav-item">
              <button class="nav-link active" onclick="showApptTab('scheduledApptTab', this)">Scheduled Appointments</button>
            </li>
            <li class="nav-item">
              <button class="nav-link" onclick="showApptTab('missedApptTab', this)">Missed Appointments</button>
            </li>
          </ul>

          <div class="row border-bottom pb-3 mb-3">
            <div class="col-md-3">
              <label class="fw-bold small">From Date</label>
              <input type="date" id="appt_from" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-md-3">
              <label class="fw-bold small">To Date</label>
              <input type="date" id="appt_to" class="form-control" value="<?= date('Y-m-d', strtotime('+30 days')) ?>">
            </div>
            <div class="col-md-3 d-flex align-items-end">
              <button class="btn btn-primary px-4" onclick="loadAppointments()">
                <i class="fas fa-filter me-1"></i> Filter
              </button>
            </div>
          </div>

          <div id="scheduledApptTab" class="appt-tab-pane" style="display:block;">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <h5 class="mb-0 fw-bold text-success">Total Scheduled Appointments: <span id="scheduledCount" class="badge bg-success text-white" style="font-size: 1.1rem;">0</span></h5>
              <button class="btn btn-success btn-sm" onclick="exportTableToExcel('scheduledApptTable', 'Scheduled_Appointments')"><i class="fas fa-file-excel me-1"></i>Export to Excel</button>
            </div>
            <div class="table-responsive" style="max-height: 60vh;">
              <table class="table table-bordered table-hover" id="scheduledApptTable">
                <thead class="table-light">
                  <tr>
                    <th>Client ID</th>
                    <th>Names</th>
                    <th>Age (DOB)</th>
                    <th>Phone Number</th>
                    <th>Scheduled Visit Date</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody></tbody>
              </table>
            </div>
          </div>

          <div id="missedApptTab" class="appt-tab-pane" style="display:none;">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <h5 class="mb-0 fw-bold text-danger">Total Missed Appointments: <span id="missedCount" class="badge bg-danger text-white" style="font-size: 1.1rem;">0</span></h5>
              <button class="btn btn-success btn-sm" onclick="exportTableToExcel('missedApptTable', 'Missed_Appointments')"><i class="fas fa-file-excel me-1"></i>Export to Excel</button>
            </div>
            <div class="table-responsive" style="max-height: 60vh;">
              <table class="table table-bordered table-hover" id="missedApptTable">
                <thead class="table-light">
                  <tr>
                    <th>Client ID</th>
                    <th>Names</th>
                    <th>Age (DOB)</th>
                    <th>Phone Number</th>
                    <th>Missed Visit Date</th>
                    <th>Rescheduled</th>
                    <th>Follow-up Info</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody></tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Follow up Modal -->
  <div class="modal fade" id="followupModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Follow-up details</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" id="followup_id">
          <div class="mb-3">
            <label class="fw-bold">Phone call (Feedback)</label>
            <textarea class="form-control" id="call_feedback" rows="2"></textarea>
          </div>
          <div class="mb-3">
            <label class="fw-bold">CHW tracing</label>
            <textarea class="form-control" id="chw_tracing" rows="2"></textarea>
          </div>
          <div class="mb-3">
            <label class="fw-bold">Reschedule date</label>
            <input type="date" class="form-control" id="rescheduled_date">
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          <button class="btn btn-primary" onclick="saveFollowup()">Save</button>
        </div>
      </div>
    </div>
  </div>

  <script src="../bootstrap/js/bootstrap.bundle.min.js"></script>
  <script>
    let currentApptTab = 'scheduled';

    function showApptTab(tabId, btn) {
      document.querySelectorAll('.appt-tab-pane').forEach(p => p.style.display = 'none');
      document.querySelectorAll('#apptTabs .nav-link').forEach(b => b.classList.remove('active'));
      document.getElementById(tabId).style.display = 'block';
      btn.classList.add('active');
      currentApptTab = tabId === 'scheduledApptTab' ? 'scheduled' : 'missed';
      
      // Default dates logic
      if (currentApptTab === 'scheduled') {
        document.getElementById('appt_from').value = '<?= date('Y-m-d') ?>';
        document.getElementById('appt_to').value = '<?= date('Y-m-d', strtotime('+30 days')) ?>';
      } else {
        document.getElementById('appt_from').value = '<?= date('Y-m-d', strtotime('-30 days')) ?>';
        document.getElementById('appt_to').value = '<?= date('Y-m-d') ?>';
      }
      
      loadAppointments();
    }

    function loadAppointments() {
      const from = document.getElementById('appt_from').value;
      const to = document.getElementById('appt_to').value;
      const tbody = document.querySelector(`#${currentApptTab}ApptTable tbody`);
      tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4">Loading...</td></tr>';
      
      if (currentApptTab === 'scheduled') {
        document.getElementById('scheduledCount').innerText = '...';
      } else {
        document.getElementById('missedCount').innerText = '...';
      }
      
      fetch(`api/anc_appointments.php?action=${currentApptTab}&from_date=${from}&to_date=${to}`)
        .then(res => res.json())
        .then(data => {
          if (data.status !== 'success') throw new Error(data.message);
          tbody.innerHTML = '';
          
          if (currentApptTab === 'scheduled') {
            document.getElementById('scheduledCount').innerText = data.data.length;
          } else {
            document.getElementById('missedCount').innerText = data.data.length;
          }
          
          if (data.data.length === 0) {
            tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-muted">No ${currentApptTab} appointments found in this date range.</td></tr>`;
            return;
          }
          data.data.forEach(item => {
            const tr = document.createElement('tr');
            if (currentApptTab === 'scheduled') {
              let actionHTML = '';
              if (item.rendezvous_status === 'Done' || item.auto_attended > 0) {
                actionHTML = `<span class="badge bg-success"><i class="fas fa-check-circle me-1"></i>Attended</span>`;
              } else {
                actionHTML = `<button class="btn btn-sm btn-success" onclick="markApptDone(${item.anc_followup_id})"><i class="fas fa-check me-1"></i>Mark Done</button>`;
              }
              tr.innerHTML = `
                <td>${item.patient_id}</td>
                <td><strong>${item.names}</strong></td>
                <td>${item.age}</td>
                <td>${item.phone}</td>
                <td>${item.visit_date}</td>
                <td>${actionHTML}</td>
              `;
            } else {
              const fupInfo = `<span class="d-block mb-1"><strong>Call:</strong> ${item.call_feedback||'N/A'}</span>
                               <span class="d-block"><strong>CHW:</strong> ${item.chw_tracing||'N/A'}</span>`;
              tr.innerHTML = `
                <td>${item.patient_id}</td>
                <td><strong>${item.names}</strong></td>
                <td>${item.age}</td>
                <td>${item.phone}</td>
                <td class="text-danger fw-bold">${item.visit_date}</td>
                <td>${item.rescheduled_date ? `<span class="badge bg-primary">${item.rescheduled_date}</span>` : 'N/A'}</td>
                <td style="font-size: 0.85rem; max-width: 250px;">${fupInfo}</td>
                <td><button class="btn btn-sm btn-outline-primary" onclick="openFollowup(${item.anc_followup_id}, '${item.call_feedback||''}', '${item.chw_tracing||''}', '${item.rescheduled_date||''}')"><i class="fas fa-edit me-1"></i>Follow-up</button></td>
              `;
            }
            tbody.appendChild(tr);
          });
        }).catch(err => {
          tbody.innerHTML = `<tr><td colspan="8" class="text-center text-danger py-4">Error loading data</td></tr>`;
          if (currentApptTab === 'scheduled') {
            document.getElementById('scheduledCount').innerText = '0';
          } else {
            document.getElementById('missedCount').innerText = '0';
          }
        });
    }

    function markApptDone(id) {
      if(!confirm('Mark this appointment as Done?')) return;
      const formData = new FormData();
      formData.append('id', id);
      fetch('api/anc_appointments.php?action=mark_done', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
          if (data.status === 'success') loadAppointments();
          else alert(data.message);
        });
    }

    function openFollowup(id, callF, chwF, reschDate) {
      document.getElementById('followup_id').value = id;
      document.getElementById('call_feedback').value = callF !== 'null' ? callF : '';
      document.getElementById('chw_tracing').value = chwF !== 'null' ? chwF : '';
      document.getElementById('rescheduled_date').value = reschDate !== 'null' ? reschDate : '';
      $('#followupModal').modal('show');
    }

    function saveFollowup() {
      const formData = new FormData();
      formData.append('id', document.getElementById('followup_id').value);
      formData.append('call_feedback', document.getElementById('call_feedback').value);
      formData.append('chw_tracing', document.getElementById('chw_tracing').value);
      formData.append('rescheduled_date', document.getElementById('rescheduled_date').value);
      
      fetch('api/anc_appointments.php?action=save_followup', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
          if (data.status === 'success') {
            $('#followupModal').modal('hide');
            loadAppointments();
          } else {
            alert(data.message);
          }
        });
    }
    
    // Export to Excel
    function exportTableToExcel(tableID, filename = '') {
      var tableSelect = document.getElementById(tableID);
      // Remove the Action column before exporting
      var cloneTable = tableSelect.cloneNode(true);
      
      // Assume Action is the last column
      for (var i = 0; i < cloneTable.rows.length; i++) {
        cloneTable.rows[i].deleteCell(-1);
      }

      var html = `
        <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
        <head><meta charset="UTF-8"><!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet>
        <x:Name>{worksheet}</x:Name>
        <x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet>
        </x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]--></head>
        <body>${cloneTable.outerHTML}</body></html>`;
      
      var downloadLink = document.createElement("a");
      document.body.appendChild(downloadLink);
      downloadLink.href = 'data:application/vnd.ms-excel;base64,' + btoa(unescape(encodeURIComponent(html)));
      downloadLink.download = filename ? filename + '.xls' : 'ANC_Appointments_Report.xls';
      downloadLink.click();
      document.body.removeChild(downloadLink);
    }
    
    // Load initial data
    window.addEventListener('DOMContentLoaded', () => {
        loadAppointments();
    });
  </script>
</body>
</html>
