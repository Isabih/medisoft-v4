<?php
/**
 * RHIE Operations & Monitoring Dashboard — Phase 3.5
 * Read-only monitoring. Does not modify upload logic.
 */
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>RHIE Operations Center</title>
  <link rel="stylesheet" href="assets/css/ops-dashboard.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
  <script src="assets/js/ops-dashboard.js" defer></script>
</head>
<body>
  <div class="ops-dashboard">

    <!-- TOP BAR -->
    <header class="ops-topbar">
      <div class="ops-topbar-left">
        <h1>RHIE Integration Platform</h1>
        <div class="ops-topbar-meta">
          <span>🏥 Facility: <strong id="facilityName">—</strong></span>
          <span>🌍 Environment: <strong id="environment">—</strong></span>
          <span>🕐 <strong id="currentTime">—</strong></span>
          <span>↻ Last refresh: <strong id="lastRefresh">—</strong></span>
        </div>
      </div>
      <div class="ops-topbar-right">
        <div id="connectionBadge" class="connection-badge offline">
          <span class="status-dot"></span> Checking…
        </div>
      </div>
    </header>

    <!-- CONTROLS & FILTERS -->
    <div class="ops-controls">
      <div class="ops-filter-bar">
        <input type="date" id="filterDate" title="Filter by date">
        <input type="text" id="filterUpid" placeholder="UPID">
        <select id="filterResource">
          <option value="">All Resources</option>
          <option value="patient_registry">Patient</option>
          <option value="visit_encounter">Visit Encounter</option>
          <option value="visit_encounter_bulk">Visit Bulk</option>
        </select>
        <select id="filterStatus">
          <option value="">All Status</option>
          <option value="success">Success</option>
          <option value="failed">Failed</option>
        </select>
      </div>
      <select id="refreshInterval" title="Auto refresh">
        <option value="5">5s</option>
        <option value="15" selected>15s</option>
        <option value="30">30s</option>
        <option value="60">60s</option>
        <option value="0">Off</option>
      </select>
      <button type="button" class="primary" id="btnRefresh">↻ Refresh</button>
    </div>

    <!-- OVERVIEW CARDS -->
    <div class="ops-grid-6" id="overviewGrid"></div>

    <!-- LIVE PIPELINE -->
    <section class="pipeline-section">
      <div class="section-title">Live Pipeline</div>
      <div class="pipeline" id="pipeline"></div>
    </section>

    <!-- CHARTS -->
    <div class="chart-row">
      <div class="glass-card"><div class="chart-container"><canvas id="chartHourly"></canvas></div></div>
      <div class="glass-card"><div class="chart-container"><canvas id="chartSuccess"></canvas></div></div>
      <div class="glass-card"><div class="chart-container"><canvas id="chartPending"></canvas></div></div>
    </div>

    <!-- QUEUE + HEALTH -->
    <div class="ops-grid-3">
      <div class="glass-card">
        <h3>📋 Upload Queue</h3>
        <div class="ops-table-wrap">
          <table class="ops-table">
            <thead>
              <tr>
                <th>Time</th><th>Patient</th><th>UPID</th><th>Resource</th><th>Batch</th>
                <th>Status</th><th>Duration</th><th>Retry</th><th>Error</th>
              </tr>
            </thead>
            <tbody id="uploadQueueBody"></tbody>
          </table>
        </div>
      </div>
      <div class="glass-card">
        <h3>💚 System Health</h3>
        <div class="health-grid" id="systemHealth"></div>
      </div>
      <div class="glass-card">
        <h3>⚙️ Production Services</h3>
        <div id="serviceSummary" class="service-summary"></div>
        <div class="ops-table-wrap">
          <table class="ops-table">
            <thead>
              <tr>
                <th>Service</th><th>State</th><th>PID</th><th>Uptime</th>
                <th>Last Run</th><th>Next Run</th><th>Memory</th><th>Message</th>
              </tr>
            </thead>
            <tbody id="servicesTableBody"></tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- FHIR RESOURCES + RECONCILIATION -->
    <div class="ops-grid-2">
      <div class="glass-card">
        <h3>📦 FHIR Resource Status</h3>
        <div class="ops-table-wrap">
          <table class="ops-table">
            <thead><tr><th>Resource</th><th>Uploaded</th><th>Pending</th><th>Failed</th></tr></thead>
            <tbody id="fhirTableBody"></tbody>
          </table>
        </div>
      </div>
      <div class="glass-card">
        <h3>🔍 Reconciliation Panel</h3>
        <div id="reconciliation"></div>
      </div>
    </div>

    <!-- ERRORS + ACTIVITY -->
    <div class="ops-grid-2">
      <div class="glass-card">
        <h3>⚠️ Error Center</h3>
        <div id="errorCenter"></div>
      </div>
      <div class="glass-card">
        <h3>📜 Recent Activity</h3>
        <div class="timeline" id="activityTimeline"></div>
      </div>
    </div>

    <!-- BATCH HISTORY -->
    <div class="glass-card">
      <h3>📁 Batch History</h3>
      <div class="ops-table-wrap">
        <table class="ops-table">
          <thead>
            <tr>
              <th>Batch</th><th>Start</th><th>End</th><th>Duration</th>
              <th>Records</th><th>Success</th><th>Failed</th><th>Operator</th>
            </tr>
          </thead>
          <tbody id="batchHistoryBody"></tbody>
        </table>
      </div>
    </div>

  </div>

  <!-- DRILL-DOWN MODAL -->
  <div class="modal-overlay" id="detailModal">
    <div class="modal">
      <div class="modal-header">
        <strong id="modalTitle">Resource Detail</strong>
        <button type="button" class="modal-close" aria-label="Close">&times;</button>
      </div>
      <div class="modal-body" id="modalBody"></div>
    </div>
  </div>

  <div class="toast-container" id="toastContainer"></div>
</body>
</html>
