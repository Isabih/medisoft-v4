<?php
/**
 * HIE Transfer Upload Manager — track FULL_E_TRANSFER sync progress,
 * preview payloads, resync, and control RHIE sync service.
 */
$umCssVer = @filemtime(__DIR__ . '/assets/css/upload-manager.css') ?: time();
$umJsVer = @filemtime(__DIR__ . '/assets/js/upload-manager.js') ?: time();
$umLightVer = @filemtime(__DIR__ . '/assets/css/upload-manager-light.css') ?: time();
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
$umUser = isset($_SESSION['name']) ? (string) $_SESSION['name'] : '';
$umPost = isset($_SESSION['post']) ? (string) $_SESSION['post'] : '';
$umInitials = $umUser !== '' ? strtoupper(substr(trim($umUser), 0, 1)) : '?';
if (preg_match('/\s([A-Za-z])/', trim($umUser), $umM)) $umInitials .= strtoupper($umM[1]);
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>HIE Transfer Upload Manager</title>
  <link rel="stylesheet" href="assets/css/upload-manager.css?v=<?= (int) $umCssVer ?>">
  <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/hearts-launcher.css?v=14">
  <link rel="stylesheet" href="../care/css/hearts.css?v=114"> <!-- only for .hz-acctmodal-* (the My Account popup) -->
  <link rel="stylesheet" href="assets/css/upload-manager-light.css?v=<?= (int) $umLightVer ?>">
<?php require_once __DIR__ . '/../lang/i18n_tag.php'; ?>
</head>
<body class="um-light">
  <header class="hzl-topbar">
    <a href="../applicationsx.php" class="hzl-brand">
      <img src="../img/medisoft.jpeg" alt="Medisoft" class="hzl-logo">
    </a>
    <div class="hzl-head-text">
      <h1>HIE Transfer Upload Manager</h1>
      <p>Track FULL_E_TRANSFER create/update · today’s queue · start sync</p>
    </div>
    <div class="hzl-spacer"></div>
    <span id="connBadge" class="um-badge offline">Checking…</span>
    <button type="button" class="um-btn" id="btnRefresh">Refresh</button>
    <a href="ops-dashboard.php" class="hzl-btn">Ops Dashboard</a>
    <a href="../transfert/transfers_dashboard.php" class="hzl-btn">Transfers</a>
    <span data-ms-lang-slot></span>
    <a href="../homex.php" class="hzl-icon-btn" title="Reception"><i class="fas fa-home"></i></a>
    <?php if ($umUser !== ''): ?>
      <a class="hzl-user" id="hzAcctBtn" href="../care/myaccount.php" title="My account" aria-haspopup="dialog" aria-controls="hzAcctModal">
        <span class="hzl-avatar"><?= htmlspecialchars($umInitials) ?></span>
        <span>
          <b><?= htmlspecialchars(substr($umUser, 0, 28)) ?></b>
          <i><?= htmlspecialchars($umPost) ?></i>
        </span>
      </a>
    <?php endif; ?>
    <a href="../logout.php" class="hzl-btn hzl-btn-primary">Logout</a>
  </header>

  <div class="um-app">

    <div id="migrationWarn" class="um-alert hidden">
      Sync tracking columns missing. Run migration:
      <code>db/migrations/2026_09_06_rhie_transfer_sync_tracking.sql</code>
    </div>

    <div id="bridgeAlert" class="um-alert um-alert-info hidden"></div>

    <section class="um-cards" id="summaryCards">
      <div class="um-card bridge"><span class="um-card-label">EMR referrals</span><strong id="cReferrals">—</strong></div>
      <div class="um-card bridge staged"><span class="um-card-label">Staged for HIE</span><strong id="cStaged">—</strong></div>
      <div class="um-card bridge gap"><span class="um-card-label">Not staged yet</span><strong id="cNotStaged">—</strong></div>
      <div class="um-card"><span class="um-card-label">HIE queue</span><strong id="cTotal">—</strong></div>
      <div class="um-card ok"><span class="um-card-label">Uploaded</span><strong id="cUploaded">—</strong></div>
      <div class="um-card timing"><span class="um-card-label">Avg time to HIE</span><strong id="cAvgUpload">—</strong></div>
      <div class="um-card timing"><span class="um-card-label">Fastest / Slowest</span><strong id="cMinMaxUpload">—</strong></div>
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
        <button type="button" class="um-btn" id="btnRestart" title="Restarts sync + health + monitor + dashboard">Start / restart all services</button>
        <button type="button" class="um-btn" id="btnPause">Pause uploads</button>
        <button type="button" class="um-btn" id="btnResume">Resume uploads</button>
        <button type="button" class="um-btn" id="btnGenerate">Run generate now</button>
        <button type="button" class="um-btn primary" id="btnRunUpload" title="Upload pending FULL_E_TRANSFER now">Upload pending now</button>
        <button type="button" class="um-btn warn" id="btnResetErrors">Reset all errors → pending</button>
      </div>
      <p class="um-hint">Transfers need the <strong>full pipeline</strong> (patients → visits → generate → FULL_E_TRANSFER → clinical). Use <strong>Start / restart all services</strong>. One-time HC setup: <code>cd rhie-local/deploy &amp;&amp; sudo ./allow-web-control.sh</code>.</p>
      <div class="um-services" id="servicesList"></div>
      <div id="gapReasons" class="um-gap-reasons hidden"></div>
      <pre class="um-console" id="toolConsole" hidden></pre>
    </section>

    <section class="um-panel">
      <div class="um-panel-head">
        <h2>Transfer upload queue</h2>
        <div class="um-filters">
          <input type="date" id="filterFrom" title="From">
          <input type="date" id="filterTo" title="To">
          <button type="button" class="um-btn sm" id="btnRangeToday" title="Same as Transfers Dashboard default">Today</button>
          <button type="button" class="um-btn sm" id="btnRange30">Last 30 days</button>
          <button type="button" class="um-btn sm" id="btnRangePending" title="All pending FULL_E_TRANSFER (any date)">All pending</button>
          <button type="button" class="um-btn sm" id="btnRangeAll" title="Show all staged FULL_E_TRANSFER">All staged</button>
          <select id="filterStatus">
            <option value="">All statuses</option>
            <option value="not_staged">Not staged</option>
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
              <th>Time to HIE</th>
              <th>Last action</th>
              <th>Cause</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody id="queueBody">
            <tr><td colspan="8">Loading…</td></tr>
          </tbody>
        </table>
      </div>
      <div class="um-pager" id="queuePager" hidden>
        <button type="button" class="um-btn sm" id="btnPagePrev">Prev</button>
        <span id="queuePageLabel">Page 1</span>
        <button type="button" class="um-btn sm" id="btnPageNext">Next</button>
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
    <div class="um-modal-card um-modal-wide">
      <div class="um-modal-head">
        <h3 id="previewTitle">Transfer preview</h3>
        <div class="um-preview-tabs">
          <button type="button" class="um-btn sm active" id="btnTabForm" data-tab="form">External Transfer Form</button>
          <button type="button" class="um-btn sm" id="btnTabJson" data-tab="json">FHIR JSON</button>
        </div>
        <button type="button" class="um-btn" id="btnClosePreview">Close</button>
      </div>
      <div id="previewMeta" class="um-preview-meta"></div>
      <div id="previewFormWrap" class="um-form-wrap">
        <div id="previewForm" class="xfer-paper" aria-label="External Transfer Form"></div>
      </div>
      <pre id="previewJson" class="um-json" hidden></pre>
    </div>
  </div>

  <div class="um-modal" id="fixModal" hidden>
    <div class="um-modal-card">
      <div class="um-modal-head">
        <h3 id="fixTitle">View / Fix referral</h3>
        <button type="button" class="um-btn" id="btnCloseFix">Close</button>
      </div>
      <div id="fixMeta" class="um-preview-meta"></div>
      <div id="fixNext" class="um-alert um-alert-warn" style="margin-top:8px"></div>
      <ul id="fixChecks" class="um-fix-checks"></ul>
      <div id="fixLinks" class="um-fix-links"></div>
      <div class="um-fix-footer">
        <button type="button" class="um-btn sm" id="btnFixRefresh">Re-check</button>
        <button type="button" class="um-btn sm primary" id="btnFixGenerate">Run generate now</button>
      </div>
    </div>
  </div>

  <script src="assets/js/upload-manager.js?v=<?= (int) $umJsVer ?>"></script>

  <!-- "My Account" popup: same markup and script as the other launcher pages -->
  <div class="hz-acctmodal" id="hzAcctModal" hidden>
    <div class="hz-acctmodal-box" role="dialog" aria-modal="true" aria-labelledby="hzAcctModalTitle">
      <div class="hz-acctmodal-head">
        <div>
          <h2 id="hzAcctModalTitle">My Account</h2>
          <p class="hz-acctmodal-sub">Profile, password and security questions.</p>
        </div>
        <button type="button" class="hz-acctmodal-x" data-acct-close aria-label="Close">&times;</button>
      </div>
      <div class="hz-acctmodal-body">
        <div class="hz-acctmodal-msg" id="hzAcctMsg">Loading your account&hellip;</div>
        <iframe id="hzAcctFrame" title="My Account" src="about:blank"></iframe>
      </div>
    </div>
  </div>
  <script src="../care/js/account-modal.js?v=1"></script>
</body>
</html>
