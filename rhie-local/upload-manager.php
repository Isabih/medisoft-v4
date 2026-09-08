<?php
/**
 * HIE Transfer Upload Manager — track FULL_E_TRANSFER sync progress,
 * preview payloads, resync, and control RHIE sync service.
 */
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>HIE Transfer Upload Manager</title>
  <link rel="stylesheet" href="assets/css/upload-manager.css">
</head>
<body>
  <div class="um-app">
    <header class="um-topbar">
      <div>
        <h1>HIE Transfer Upload Manager</h1>
        <p class="um-sub">Track FULL_E_TRANSFER create/update · today’s queue · start sync</p>
      </div>
      <div class="um-topbar-actions">
        <a class="um-link" href="ops-dashboard.php">Ops Dashboard</a>
        <a class="um-link" href="../transfert/transfers_dashboard.php">Transfers</a>
        <span id="connBadge" class="um-badge offline">Checking…</span>
        <button type="button" class="um-btn" id="btnRefresh">Refresh</button>
      </div>
    </header>

    <div id="migrationWarn" class="um-alert hidden">
      Sync tracking columns missing. Run migration:
      <code>db/migrations/2026_09_06_rhie_transfer_sync_tracking.sql</code>
    </div>

    <section class="um-cards" id="summaryCards">
      <div class="um-card"><span class="um-card-label">Total</span><strong id="cTotal">—</strong></div>
      <div class="um-card ok"><span class="um-card-label">Uploaded</span><strong id="cUploaded">—</strong></div>
      <div class="um-card pending"><span class="um-card-label">Pending</span><strong id="cPending">—</strong></div>
      <div class="um-card error"><span class="um-card-label">Error</span><strong id="cError">—</strong></div>
      <div class="um-card dirty"><span class="um-card-label">Needs resync</span><strong id="cDirty">—</strong></div>
    </section>

    <section class="um-cards um-cards-health" id="healthCards">
      <div class="um-card health ok" id="cardLastOk">
        <span class="um-card-label">Last successful upload</span>
        <strong id="cLastOkAt">—</strong>
        <div class="um-card-meta" id="cLastOkMeta">Not yet uploaded</div>
        <div class="um-card-age" id="cLastOkAge"></div>
      </div>
      <div class="um-card health error" id="cardLastFail">
        <span class="um-card-label">Last failed upload</span>
        <strong id="cLastFailAt">—</strong>
        <div class="um-card-meta" id="cLastFailMeta">No failures logged</div>
        <div class="um-card-age" id="cLastFailAge"></div>
      </div>
    </section>

    <section class="um-panel">
      <div class="um-panel-head">
        <h2>Service &amp; tools</h2>
        <span id="pausePill" class="um-pill">—</span>
      </div>
      <div class="um-toolbar">
        <button type="button" class="um-btn primary" id="btnCheckStatus">Check service status</button>
        <button type="button" class="um-btn" id="btnRestart" title="Starts sync_daemon as the web user (no sudo)">Start / restart sync</button>
        <button type="button" class="um-btn" id="btnPause">Pause uploads</button>
        <button type="button" class="um-btn" id="btnResume">Resume uploads</button>
        <button type="button" class="um-btn" id="btnGenerate">Run generate now</button>
        <button type="button" class="um-btn primary" id="btnRunUpload" title="Upload pending FULL_E_TRANSFER now">Upload pending now</button>
        <button type="button" class="um-btn warn" id="btnResetErrors">Reset all errors → pending</button>
      </div>
      <p class="um-hint">Queue defaults to <strong>today</strong>. Use <strong>Start / restart sync</strong> (no sudo) or <strong>Upload pending now</strong> for a one-shot upload. Full systemd restart still needs CLI: <code>sudo systemctl restart rhie-sync</code>.</p>
      <div class="um-services" id="servicesList"></div>
      <pre class="um-console" id="toolConsole" hidden></pre>
    </section>

    <section class="um-panel">
      <div class="um-panel-head">
        <h2>Transfer upload queue</h2>
        <div class="um-filters">
          <input type="date" id="filterFrom" title="From">
          <input type="date" id="filterTo" title="To">
          <select id="filterStatus">
            <option value="">All statuses</option>
            <option value="pending">Pending</option>
            <option value="uploaded">Uploaded</option>
            <option value="error">Error</option>
            <option value="needs_resync">Needs resync</option>
          </select>
          <input type="search" id="filterQ" placeholder="Patient / UPID / transfer id / UUID">
          <button type="button" class="um-btn" id="btnFilter">Filter</button>
        </div>
      </div>
      <div class="um-table-wrap">
        <table class="um-table">
          <thead>
            <tr>
              <th>Date</th>
              <th>Patient</th>
              <th>Transfer ID</th>
              <th>Status</th>
              <th>Last action</th>
              <th>Cause</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody id="queueBody">
            <tr><td colspan="7">Loading…</td></tr>
          </tbody>
        </table>
      </div>
    </section>

    <section class="um-panel">
      <div class="um-panel-head">
        <h2>Recent sync log</h2>
      </div>
      <div class="um-table-wrap">
        <table class="um-table">
          <thead>
            <tr>
              <th>Time</th>
              <th>Encounter</th>
              <th>Action</th>
              <th>HTTP</th>
              <th>OK</th>
              <th>Error / note</th>
            </tr>
          </thead>
          <tbody id="logBody">
            <tr><td colspan="6">Loading…</td></tr>
          </tbody>
        </table>
      </div>
    </section>
  </div>

  <div class="um-modal" id="previewModal" hidden>
    <div class="um-modal-card">
      <div class="um-modal-head">
        <h3 id="previewTitle">Payload preview</h3>
        <button type="button" class="um-btn" id="btnClosePreview">Close</button>
      </div>
      <div id="previewMeta" class="um-preview-meta"></div>
      <pre id="previewJson" class="um-json"></pre>
    </div>
  </div>

  <script src="assets/js/upload-manager.js"></script>
</body>
</html>
