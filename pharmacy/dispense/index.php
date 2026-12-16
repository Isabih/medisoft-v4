<?php require_once __DIR__ . '/../../config/user_privileges.php'; ms_require_page('pointage'); /* 9 Dec 2026: Settings -> User privileges */ ?>
<?php
/**
 * Pharmacy > Dispensing (distribution counter). New UI on the Medisoft module template.
 *
 * Replaces the DISTRIBUTION path (pharmacy/pointage.php, pharmacyx.php, prescribe.php, pending_pharmacy.php,
 * lib/section/inservice.php). The database is untouched: api/*.php run the host's own statements against
 * the same tables. Confirming a visit sets orders.done = 2 server-side (the legacy screen took it from a
 * hidden form field) and returns any reduced quantity to the counter, in one transaction.
 *
 * Access: any logged-in user can look; dispensing needs one of the roles the legacy screen allowed
 * (pharmacist, nurse, accountant, titulaire, admin, Verification, manager). The API enforces it.
 */
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['valid_user'])) { header('Location: ../../login.php'); exit; }
// Pharmacy-wide schema self-heal: creates any missing pharmacy tables (and seeds a few
// catalogue tables on a first-ever run) so a fresh install doesn't need the reference SQL
// dump imported by hand. See pharmacy/setup_verification.php for exact scope. Independent
// of, and redundant-safe alongside, the RMS/stock-count/dist-count bootstraps in api/*.php.
require_once __DIR__ . '/../setup_verification.php';
require_once __DIR__ . '/../../link.php';
ensure_pharmacy_tables($dbh);
$role = isset($_SESSION['post']) ? trim((string) $_SESSION['post']) : '';
require_once __DIR__ . '/../../config/user_privileges.php';
$canDispense = ms_can('pharmacy_dispense');   // 9 Dec 2026: privileges (role defaults: the same role lists as before)
$canOverride = ms_can('pharmacy_override');
$canManage   = isset($_SESSION['levels']) && (string) $_SESSION['levels'] === '3';
$v = '20261216-items3';   // cache-buster, bump after every change
/* Open one visit straight away. `client` is our own name for it; `code` and a POST body are what the old
   screens send (lib/section/inservice.php posts to pointage.php?code=..&date=.., and so does medecines1x.php),
   so the same links keep working now that they point here. */
$openRaw    = isset($_REQUEST['client']) ? $_REQUEST['client'] : (isset($_REQUEST['code']) ? $_REQUEST['code'] : '');
$openClient = is_string($openRaw) ? preg_replace('/[^A-Za-z0-9_-]/', '', $openRaw) : '';
$openDateRaw = isset($_REQUEST['date']) ? $_REQUEST['date'] : '';
$openDate   = is_string($openDateRaw) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $openDateRaw) ? $openDateRaw : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dispensing - Pharmacy - Medisoft</title>
<link rel="icon" href="../../img/favicon.ico">
<link rel="stylesheet" href="../assets/css/variables.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/css/base.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/css/layout.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/css/components.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/css/forms.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/css/modals.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/css/pages.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/css/print.css?v=<?= $v ?>" media="print">
<link rel="stylesheet" href="module.css?v=<?= @filemtime(__DIR__ . '/module.css') ?: $v ?>">
<?php require_once __DIR__ . '/../../lang/i18n_tag.php'; ?>
</head>
<body>

<header class="topbar">
  <button class="icon-btn ghost no-print" data-action="toggle-sidebar" aria-label="Toggle menu"><span class="h-icon" data-icon="menu"></span></button>
  <div class="logo">
    <img alt="Medisoft - Advanced EMR by Dynasoft" data-fallback="text" src="../assets/images/medisoft.jfif">
    <div class="logo-fallback hidden">Medisoft <span class="logo-fallback-tagline">ADVANCED EMR</span></div>
  </div>
  <div class="logo-divider"></div>
  <div class="crumbs"><span>Pharmacy</span><span class="sep">-</span><span>Dispensing</span><span class="sep">-</span><strong id="crumbPage">Queue</strong></div>
  <a class="btn small" href="../../applications0x.php"><span class="h-icon" data-icon="home"></span> Pharmacy</a>
  <div class="spacer"></div>
  <span class="ctx-chip"><span class="h-icon" data-icon="home"></span><span id="currentFacility">Facility</span></span>
  <a class="icon-btn ghost" href="../../homex.php" title="Home" aria-label="Home"><span class="h-icon" data-icon="home"></span></a>
  <a class="icon-btn ghost" href="../../applicationsx.php" title="Applications" aria-label="Applications"><span class="h-icon" data-icon="dashboard"></span></a>
  <button class="icon-btn round" aria-label="Waiting" data-tip="Patients waiting" data-page-jump="Queue"><span class="h-icon" data-icon="bell"></span><span class="badge-dot hidden" id="alertCount">0</span></button>
  <div class="user-chip">
    <div class="avatar" id="currentUserInitials">--</div>
    <div><div class="name" id="currentUserName">Loading</div><div class="role" id="currentUserRole"></div></div>
    <button id="logoutBtn" class="btn btn-primary small" style="margin-left:10px">Logout</button>
  </div>
</header>

<div class="shell">
  <aside class="sidebar">
    <div class="nav-section">Dispensing</div>
    <div class="nav-item" data-page="Dashboard"><span class="nav-icon" data-icon="dashboard"></span><span class="nav-label">Dashboard</span></div>
    <div class="nav-item active" data-page="Queue"><span class="nav-icon" data-icon="list"></span><span class="nav-label">Queue</span><span class="nav-count hot hidden" id="navWaiting">0</span></div>
    <div class="nav-item" data-page="Dispense"><span class="nav-icon" data-icon="pill"></span><span class="nav-label">Dispense</span></div>
    <div class="nav-item" data-page="History"><span class="nav-icon" data-icon="clock"></span><span class="nav-label">History</span></div>
    <div class="nav-item" data-page="Reports"><span class="nav-icon" data-icon="chart"></span><span class="nav-label">Reports</span></div>
    <!-- <div class="nav-item" data-page="Count"><span class="nav-icon" data-icon="check"><span class="nav-alert-dot hidden" id="navCountDot"></span></span><span class="nav-label">Stock count</span><span class="nav-count hidden" id="navCountPending">0</span></div> -->
    <div class="nav-item" data-page="DistCount"><span class="nav-icon" data-icon="pill"><span class="nav-alert-dot hidden" id="navDistDot"></span></span><span class="nav-label">Distribution count</span><span class="nav-count hidden" id="navDistPending">0</span></div>
  </aside>

  <main class="content">

    <!-- ---------- Dashboard ---------- -->
    <section class="page hidden" id="page-Dashboard">
      <div class="page-header">
        <div class="page-title"><h1>Dispensing dashboard</h1><p><span id="dbDateLabel">Today</span>. The day at a glance. <span class="muted" id="dbStamp">loading</span></p></div>
        <div class="page-actions">
          <div class="date-wrap" id="dbDateWrap"><span class="date-label">Day</span><input type="date" id="dbDate"><button type="button" id="dbToday" disabled>Today</button></div>
          <button class="btn" data-action="refresh-dashboard"><span class="h-icon" data-icon="refresh"></span> Refresh</button>
        </div>
      </div>
      <div class="kpi-grid" id="dbKpis"></div>
      <div class="grid-2 r-charts">
        <div class="panel"><div class="panel-header"><h2>Last 14 days</h2><span class="sub">patients diagnosed and patients with medicine</span></div><div class="panel-body" id="dbTrend"></div></div>
        <div class="panel"><div class="panel-header"><h2>Where patients come from</h2><span class="sub">diagnosed that day, by service</span></div><div class="panel-body" id="dbSvc"></div></div>
      </div>
      <div class="panel" style="margin-bottom:8px"><div class="panel-header"><h2>Nurses and diagnosed patients</h2><span class="sub" id="dbStaffSub"></span></div>
        <div class="table-wrap"><table class="tbl" id="dbStaff"><thead><tr><th>Nurse</th><th>Post</th><th class="num">Patients diagnosed</th><th class="num">Patients with medicine</th><th class="num">Medicines ordered</th><th class="num">Units</th></tr></thead><tbody></tbody></table></div></div>
    </section>
    <!-- ---------- Queue ---------- -->
    <section class="page" id="page-Queue">
      <div class="page-header">
        <div class="page-title"><h1>Pharmacy queue</h1><p><span id="qDateLabel">Today</span>. Patients with medicines to collect. <span class="muted" id="qStamp">loading</span></p></div>
        <div class="page-actions">
          <div class="date-wrap" id="qDateWrap"><span class="date-label">Day</span><input type="date" id="qDate"><button type="button" id="qToday" disabled>Today</button></div>
          <button class="btn" data-action="refresh-queue"><span class="h-icon" data-icon="refresh"></span> Refresh</button>
        </div>
      </div>

      <div class="next-up" id="qNext" hidden></div>

      <div class="grid-2">
        <div class="panel">
          <div class="panel-header"><h2>Patients</h2>
            <div class="status-tabs ml-auto" data-tabs="qFilter" id="qTabs">
              <div class="status-tab active" data-value="diagnosed">Diagnosed <span class="pill-count" id="pc-diagnosed">0</span></div>
              <div class="status-tab warning" data-value="waiting">Waiting <span class="pill-count" id="pc-waiting">0</span></div>
              <div class="status-tab danger" data-value="unpaid">Not paid <span class="pill-count" id="pc-unpaid">0</span></div>
              <div class="status-tab success" data-value="dispensed">Dispensed <span class="pill-count" id="pc-dispensed">0</span></div>
              <div class="status-tab" data-value="all">All <span class="pill-count" id="pc-all">0</span></div>
            </div>
          </div>
          <div class="toolbar">
            <div class="search"><span class="h-icon" data-icon="search"></span><input id="qSearch" placeholder="Type a name or patient code (or press /)"><button class="clear" aria-label="Clear">×</button></div>
            <label class="switch ml-auto" title="Reloads the queue every minute"><input type="checkbox" id="qAuto" checked><span class="track"></span><span class="small muted">Auto-refresh</span></label>
          </div>
          <div class="table-wrap">
            <table class="tbl clickable" id="qTable">
              <thead><tr>
                <th data-sort="since" class="sortable">Since <span class="h-icon" data-icon="sort"></span></th>
                <th data-sort="name" class="sortable">Patient <span class="h-icon" data-icon="sort"></span></th>
                <th>Insurance</th>
                <th data-sort="service" class="sortable">Service <span class="h-icon" data-icon="sort"></span></th>
                <th class="num">To collect</th>
                <th class="no-print"></th>
              </tr></thead>
              <tbody></tbody>
            </table>
          </div>
          <div class="pagination" id="qPager"></div>
          <div class="kbd-hint no-print"><kbd>↑</kbd><kbd>↓</kbd> move &nbsp; <kbd>Enter</kbd> open &nbsp; <kbd>/</kbd> search</div>
        </div>
        <aside>
          <div class="insight">
            <h3><span class="h-icon" data-icon="search"></span> Not in the list?</h3>
            <div class="field typeahead"><input id="pSearch" placeholder="Name, patient code or insurance code" autocomplete="off"></div>
            <div class="hint" style="margin-top:6px">Finds any patient who has a token on the day chosen above, even one without a diagnosis.</div>
            <div id="pResult"></div>
          </div>
        </aside>
      </div>
    </section>

    <!-- ---------- Dispense ---------- -->
    <section class="page hidden" id="page-Dispense">
      <div class="page-header">
        <div class="page-title"><h1 id="dTitle">Dispense</h1><p id="dSub">Pick a patient from the queue</p></div>
        <div class="page-actions">
          <button class="btn" data-page-jump="Queue" title="Esc"><span class="h-icon" data-icon="arrow-left"></span> Queue</button>
          <button class="btn" data-action="reload-visit" id="dReload" hidden><span class="h-icon" data-icon="refresh"></span> Reload</button>
          <button class="btn btn-primary" id="dNext" hidden><span id="dNextLabel">Next patient</span> <span class="h-icon" data-icon="arrow-right"></span></button>
        </div>
      </div>
      <div id="dEmpty" class="empty-state"><span class="h-icon" data-icon="pill"></span><h4>No patient open</h4><p>Go to the queue and pick the next patient.</p><button class="btn btn-primary" data-page-jump="Queue">Open the queue</button></div>
      <div id="dBody" class="hidden">
        <div class="visit-hero" id="dHero"></div>
        <div class="alert-box danger hidden" id="dUnpaid"><span class="h-icon" data-icon="alert"></span><div><b>Not paid. Send the patient to reception.</b><span id="dUnpaidText"></span></div><button class="btn small" data-action="reload-visit">Check again</button></div>
        <div class="alert-box success hidden" id="dDone"><span class="h-icon" data-icon="check"></span><div><b>Dispensed</b><span id="dDoneText">These medicines were handed over.</span></div><div class="alert-actions" id="dDoneActions"></div></div>
        <div class="alert-box info hidden" id="dFicheNote"><span class="h-icon" data-icon="info"></span><div><b>MUSA on this site</b><span>On this site a MUSA visit is confirmed by printing the fiche, not with the Confirm button.</span></div></div>
        <div class="grid-2 dispense-grid">
          <div>
            <div class="panel">
              <div class="panel-header"><h2><span class="step-no">1</span> Medicines</h2><span class="sub" id="dMedSub"></span><span class="sub ml-auto muted">Giving less? Press the minus button or type the quantity.</span></div>
              <div class="table-wrap"><table class="tbl" id="dMeds"><thead><tr><th>Medicine</th><th>How to take</th><th class="num">Prescribed</th><th class="num give-col">Give</th><th class="num">At counter</th></tr></thead><tbody></tbody></table></div>
            </div>
            <div class="panel">
              <div class="panel-header"><h2><span class="step-no">2</span> Consumables</h2><span class="sub" id="dConsSub"></span></div>
              <div class="table-wrap"><table class="tbl" id="dCons"><thead><tr><th>Item</th><th class="num">Prescribed</th><th class="num give-col">Give</th><th class="num">At counter</th></tr></thead><tbody></tbody></table></div>
            </div>
            <!-- 16 Dec 2026: the rest of the visit (lab exams, acts, consultation, hospitalisation, TM), read-only, with Insured / Not insured -->
            <div class="panel">
              <div class="panel-header"><h2><span class="step-no">3</span> Other items of this visit</h2><span class="sub" id="dOtherSub"></span><span class="sub ml-auto muted">Lab exams, acts, consultation… insured first</span></div>
              <div class="table-wrap"><table class="tbl" id="dOther"><thead><tr><th>Type</th><th>Item</th><th class="num">Qty</th><th class="num">Unit (RWF)</th><th>Coverage</th></tr></thead><tbody></tbody></table></div>
            </div>
          </div>
          <aside>
            <div class="insight sticky-aside" id="dSummary">
              <h3><span class="step-no">4</span> Confirm</h3>
              <div id="dSummaryBody"></div>
              <div class="dispense-actions">
                <button class="btn btn-primary btn-xl block" id="dConfirm" data-need-dispense><span class="h-icon" data-icon="check"></span> <span id="dConfirmLabel">Confirm</span></button>
                <div class="hint" id="dConfirmHint">You can also press Ctrl+Enter</div>
                <button class="btn block hidden" id="dFiche"><span class="h-icon" data-icon="print"></span> Print MUSA fiche</button>
                <button class="btn btn-outline-danger block hidden" id="dOverride"><span class="h-icon" data-icon="lock"></span> Dispense anyway (unpaid)</button>
              </div>
            </div>
            <div class="insight" id="dVisits"><h3><span class="h-icon" data-icon="clock"></span> Other visits</h3><div id="dVisitsBody"></div></div>
          </aside>
        </div>
      </div>
    </section>

    <!-- ---------- Reports ---------- -->
    <section class="page hidden" id="page-Reports">
      <div class="page-header">
        <div class="page-title"><h1>Pharmacy reports</h1><p id="rSub">The pharmacy reports, one tab each</p></div>
        <div class="page-actions">
          <div class="date-wrap" id="rMonthWrap"><span class="date-label">Month</span><input type="month" id="rMonth"><button type="button" id="rThisMonth" disabled>This month</button></div>
          <div class="date-wrap hidden" id="rRangeWrap"><span class="date-label">From</span><input type="date" id="rFrom"><span class="muted">to</span><input type="date" id="rTo"><button type="button" id="rApply">Apply</button></div>
          <button class="btn" id="rPrintClassic" title="The printable version from the old screens" hidden><span class="h-icon" data-icon="print"></span> <span id="rPrintLabel">Print</span></button>
          <a class="btn" id="rClassic" href="../reporting/housing.php" title="The same report in the old layout"><span class="h-icon" data-icon="external"></span> Classic</a>
        </div>
      </div>
      <div class="status-tabs r-tabs" id="rTabs">
        <div class="status-tab active" data-value="overview"><span class="h-icon" data-icon="dashboard"></span>Overview</div>
        <div class="status-tab" data-value="consumption"><span class="h-icon" data-icon="pill"></span>Consumption</div>
        <div class="status-tab" data-value="daily"><span class="h-icon" data-icon="calendar"></span>Daily</div>
        <div class="status-tab" data-value="inventory"><span class="h-icon" data-icon="stock"></span>Inventory</div>
        <div class="status-tab" data-value="inventory_cons"><span class="h-icon" data-icon="clipboard"></span>Consumables inventory</div>
        <div class="status-tab" data-value="requisitions"><span class="h-icon" data-icon="file"></span>Requisitions</div>
        <div class="status-tab" data-value="losses"><span class="h-icon" data-icon="alert"></span>Losses</div>
      </div>

      <div class="r-tab" id="rt-overview">
        <div class="kpi-grid r-kpis" id="rKpis"></div>
        <div class="grid-2 r-charts">
          <div class="panel"><div class="panel-header"><h2>Top 10 medicines</h2><span class="sub" id="rTopSub"></span></div><div class="panel-body" id="rTop"></div></div>
          <div class="panel"><div class="panel-header"><h2>Units per day</h2><span class="sub" id="rTrendSub"></span></div><div class="panel-body" id="rTrend"></div></div>
        </div>
        <div class="grid-2 r-tables">
          <div class="panel"><div class="panel-header"><h2>Most recent losses</h2><span class="sub">last 5 recorded</span></div>
            <div class="table-wrap"><table class="tbl" id="rLosses"><thead><tr><th>Product</th><th>Date</th><th class="num">Qty</th><th class="num">Value (RWF)</th><th>Comment</th></tr></thead><tbody></tbody></table></div></div>
          <div class="panel"><div class="panel-header"><h2>Lowest stock at the counter</h2><span class="sub">5 products</span></div>
            <div class="table-wrap"><table class="tbl" id="rLow"><thead><tr><th>Product</th><th class="num">Quantity</th><th class="num">Unit price (RWF)</th></tr></thead><tbody></tbody></table></div></div>
        </div>
      </div>

      <div class="r-tab hidden" id="rt-consumption">
        <div class="panel r-panel">
          <div class="toolbar"><div class="search"><span class="h-icon" data-icon="search"></span><input id="rConsSearch" placeholder="Search a medicine"><button class="clear" aria-label="Clear">×</button></div><span class="result-count ml-auto" id="rConsCount"></span></div>
          <div class="table-wrap r-scroll"><table class="tbl" id="rConsTable"><thead><tr><th>#</th><th data-sort="description" class="sortable">Medicine <span class="h-icon" data-icon="sort"></span></th><th class="spark-cell">Over the period</th><th class="num sortable" data-sort="qty">Ordered <span class="h-icon" data-icon="sort"></span></th><th class="num">Handed over</th><th class="num sortable" data-sort="amount">Amount (RWF) <span class="h-icon" data-icon="sort"></span></th><th class="num">At counter</th><th class="num">Stock value (RWF)</th></tr></thead><tbody></tbody><tfoot id="rConsFoot"></tfoot></table></div>
        </div>
      </div>

      <div class="r-tab hidden" id="rt-daily">
        <div class="panel r-panel">
          <div class="toolbar"><div class="search"><span class="h-icon" data-icon="search"></span><input id="rDailySearch" placeholder="Search a medicine"><button class="clear" aria-label="Clear">×</button></div><span class="result-count ml-auto" id="rDailyCount"></span></div>
          <div class="table-wrap r-scroll"><table class="tbl daily-tbl" id="rDailyTable"><thead></thead><tbody></tbody><tfoot></tfoot></table></div>
        </div>
      </div>

      <div class="r-tab hidden" id="rt-inventory">
        <div class="panel r-panel">
          <div class="toolbar"><div class="search"><span class="h-icon" data-icon="search"></span><input id="rInvSearch" placeholder="Search a medicine"><button class="clear" aria-label="Clear">×</button></div><span class="result-count ml-auto" id="rInvCount"></span></div>
          <div class="table-wrap r-scroll"><table class="tbl" id="rInvTable"><thead><tr><th>#</th><th data-sort="description" class="sortable">Medicine <span class="h-icon" data-icon="sort"></span></th><th class="num sortable" data-sort="unit_price">Unit price <span class="h-icon" data-icon="sort"></span></th><th class="num sortable" data-sort="qty">Quantity <span class="h-icon" data-icon="sort"></span></th><th class="num sortable" data-sort="value">Value (RWF) <span class="h-icon" data-icon="sort"></span></th></tr></thead><tbody></tbody><tfoot id="rInvFoot"></tfoot></table></div>
        </div>
      </div>

      <div class="r-tab hidden" id="rt-inventory_cons">
        <div class="panel r-panel">
          <div class="toolbar"><div class="search"><span class="h-icon" data-icon="search"></span><input id="rInvcSearch" placeholder="Search an item"><button class="clear" aria-label="Clear">×</button></div><span class="result-count ml-auto" id="rInvcCount"></span></div>
          <div class="table-wrap r-scroll"><table class="tbl" id="rInvcTable"><thead><tr><th>#</th><th data-sort="description" class="sortable">Item <span class="h-icon" data-icon="sort"></span></th><th class="num sortable" data-sort="unit_price">Unit price <span class="h-icon" data-icon="sort"></span></th><th class="num sortable" data-sort="qty">Quantity <span class="h-icon" data-icon="sort"></span></th><th class="num sortable" data-sort="value">Value (RWF) <span class="h-icon" data-icon="sort"></span></th></tr></thead><tbody></tbody><tfoot id="rInvcFoot"></tfoot></table></div>
        </div>
      </div>

      <div class="r-tab hidden" id="rt-requisitions">
        <div class="rq-layout">
          <div class="panel r-panel rq-panel" id="rqPanel">
            <div class="rq-top">
              <div class="rq-id"><span class="rq-lbl">Requisition</span><span class="rq-code" id="rqCode">-</span><span class="badge b-neutral" id="rqState">loading</span></div>
              <div class="rq-fields">
                <label class="rq-field"><span>Date</span><input type="date" id="rqDate"></label>
                <label class="rq-field rq-comment"><span>Comment</span><input type="text" id="rqComment" placeholder="Optional, for example: weekly order" maxlength="120"></label>
              </div>
            </div>
            <div class="rq-steps"><span class="on" id="rqStep1"><b>1</b> Add the medicines</span><span id="rqStep2"><b>2</b> Check the quantities</span><span id="rqStep3"><b>3</b> Send to the store</span></div>
            <div class="rq-add">
              <div class="field typeahead rq-product"><input id="rqProduct" placeholder="Type a medicine name, then pick it from the list" autocomplete="off"><input type="hidden" id="rqProductId"></div>
              <input type="number" class="rq-qty" id="rqQty" min="1" inputmode="numeric" placeholder="Qty">
              <button class="btn btn-primary" id="rqAdd" data-need-dispense><span class="h-icon" data-icon="plus"></span> Add</button>
              <div class="rq-hint" id="rqProductHint">Search a medicine. Enter in the quantity box adds it and comes back here.</div>
            </div>
            <div class="table-wrap"><table class="tbl rq-lines" id="rqLines"><thead><tr><th>#</th><th>Medicine</th><th class="num">At counter</th><th class="num rq-store-col">In store</th><th class="num">Requested</th><th class="no-print"></th></tr></thead><tbody></tbody></table></div>
          </div>
          <aside class="rq-aside">
            <div class="insight rq-summary">
              <h3><span class="h-icon" data-icon="send"></span> Send</h3>
              <div id="rqSummaryBody"></div>
              <div class="dispense-actions">
                <button class="btn btn-primary btn-xl block" id="rqSend" data-need-dispense><span class="h-icon" data-icon="send"></span> <span id="rqSendLabel">Send to the store</span></button>
                <button class="btn block" id="rqPrint" hidden><span class="h-icon" data-icon="print"></span> Print requisition</button>
              </div>
            </div>
            <div class="insight" id="rqLowBox">
              <h3><span class="h-icon" data-icon="alert"></span> Running low at the counter <span class="pill-count" id="rqLowCount">0</span></h3>
              <div class="hint" style="margin:-4px 0 8px">One click adds it with a suggested quantity (about a month of dispensing).</div>
              <div id="rqLow"></div>
            </div>
          </aside>
        </div>
        <div class="panel r-panel rq-waiting" id="rqWaitPanel">
          <div class="panel-header"><h2><span class="h-icon" data-icon="clock"></span> Waiting for the store</h2><span class="pill-count" id="rqWaitCount">0</span><span class="sub" id="rqWaitSub">the store confirms these, then the stock moves to the counter</span></div>
          <div class="table-wrap"><table class="tbl clickable" id="rqWaitTable"><thead><tr><th>Code</th><th>Sent for</th><th class="num">Medicines</th><th class="num">Units</th><th>Comment</th><th>By</th><th class="no-print"></th></tr></thead><tbody></tbody></table></div>
        </div>
        <div class="panel r-panel">
          <div class="panel-header"><h2>Confirmed by the store</h2><span class="sub" id="rReqSub"></span>
            <div class="status-tabs ml-auto" id="rReqKind"><div class="status-tab active" data-value="meds">Medicines <span class="pill-count" id="rReqMedN">0</span></div><div class="status-tab" data-value="cons">Consumables <span class="pill-count" id="rReqConsN">0</span></div></div>
          </div>
          <div class="table-wrap r-scroll"><table class="tbl clickable" id="rReqTable"><thead><tr><th>Code</th><th>Date</th><th>Comment</th><th>By</th><th class="no-print"></th></tr></thead><tbody></tbody></table></div>
        </div>
      </div>

      <div class="r-tab hidden" id="rt-losses">
        <div class="status-tabs ls-tabs" id="lsTabs">
          <div class="status-tab active" data-value="record"><span class="h-icon" data-icon="plus"></span>Record losses</div>
          <div class="status-tab" data-value="history"><span class="h-icon" data-icon="clock"></span>Losses historic</div>
        </div>

        <div class="panel r-panel ls-pane" id="ls-record">
          <div class="panel-header"><h2>Record a loss</h2><span class="sub">Medicine lost at the counter (expired, damaged, missing...). The quantity is taken off the counter stock.</span></div>
          <div class="ls-form">
            <div class="field ls-wide ls-reason"><label for="lsReason">Reason <span class="req">*</span></label><select id="lsReason"><option value="">Select a reason</option></select></div>
            <div class="field ls-med"><label for="lsProduct">Medicine <span class="req">*</span></label>
              <div class="typeahead"><input id="lsProduct" placeholder="Type a medicine name, then pick it from the list" autocomplete="off"><input type="hidden" id="lsProductId"></div>
              <div class="hint" id="lsProductHint">Search a medicine to see how much is at the counter.</div>
            </div>
            <div class="field"><label for="lsQty">Quantity lost <span class="req">*</span></label><input type="number" id="lsQty" min="1" inputmode="numeric" placeholder="Qty"></div>
            <div class="field"><label for="lsDate">Date of the loss <span class="req">*</span></label><input type="date" id="lsDate"></div>
            <div class="field ls-comment hidden" id="lsCommentWrap"><label for="lsComment">Comment <span class="req">*</span></label><textarea id="lsComment" rows="1" maxlength="250" placeholder="What happened?"></textarea></div>
          </div>
          <div class="ls-summary" id="lsSummary"></div>
          <div class="ls-actions">
            <button class="btn" id="lsClear" type="button">Clear</button>
            <button class="btn btn-primary" id="lsSave" type="button" data-need-dispense><span class="h-icon" data-icon="check"></span> Record loss</button>
          </div>
        </div>

        <div class="ls-pane hidden" id="ls-history">
        <div class="panel r-panel">
          <div class="toolbar"><div class="search"><span class="h-icon" data-icon="search"></span><input id="rLossSearch" placeholder="Search a medicine or comment"><button class="clear" aria-label="Clear">×</button></div><span class="result-count ml-auto" id="rLossCount"></span></div>
          <div class="table-wrap r-scroll"><table class="tbl" id="rLossTable"><thead><tr><th>#</th><th data-sort="description" class="sortable">Medicine <span class="h-icon" data-icon="sort"></span></th><th data-sort="date" class="sortable">Date <span class="h-icon" data-icon="sort"></span></th><th>Comment</th><th class="num">Qty</th><th class="num">Unit price</th><th class="num sortable" data-sort="value">Value (RWF) <span class="h-icon" data-icon="sort"></span></th><th>Recorded by</th></tr></thead><tbody></tbody><tfoot id="rLossFoot"></tfoot></table></div>
        </div>
        </div>
      </div>
    </section>

    <!-- ---------- History ---------- -->
    <section class="page hidden" id="page-History">
      <div class="page-header">
        <div class="page-title"><h1>Dispensing history</h1><p>Visits where the medicines were handed over</p></div>
        <div class="page-actions">
          <div class="date-wrap"><span class="date-label">From</span><input type="date" id="hFrom"><span class="muted">→</span><input type="date" id="hTo"><button type="button" id="hApply">Apply</button></div>
          <button class="btn" data-action="print"><span class="h-icon" data-icon="print"></span> Print</button>
        </div>
      </div>
      <div class="panel">
        <div class="toolbar"><div class="search"><span class="h-icon" data-icon="search"></span><input id="hSearch" placeholder="Search by patient, insurance or service"><button class="clear" aria-label="Clear">×</button></div><span class="result-count ml-auto" id="hCount"></span></div>
        <div class="table-wrap"><table class="tbl clickable" id="hTable"><thead><tr><th data-sort="date" class="sortable">Date <span class="h-icon" data-icon="sort"></span></th><th data-sort="name" class="sortable">Patient <span class="h-icon" data-icon="sort"></span></th><th>Insurance</th><th>Service</th><th class="num">Lines</th><th class="num">Units</th><th class="num">Value</th><th>Fiche</th></tr></thead><tbody></tbody></table></div>
        <div class="pagination" id="hPager"></div>
      </div>
    </section>

    <!-- ---------- Stock count (initial-stock migration checklist; shared with the Stock module) ---------- -->
    <section class="page hidden" id="page-Count">
      <div class="page-header">
        <div class="page-title"><h1>Stock count</h1><p>Physical count checklist, built from the RMS product catalogue for medicines already linked to a local product (RMS &gt; Consumption mapping). Enter what is actually on the shelf for each medicine - it autosaves as you go and will not touch live stock until you finalize. Count in any order, pause any time; nothing here blocks dispensing or receiving. Shared with the Stock module - the same count either place.</p></div>
        <div class="page-actions">
          <button class="btn" data-action="refresh-count"><span class="h-icon" data-icon="refresh"></span> Refresh</button>
          <button class="btn btn-primary" data-action="finalize-count" data-need-manage><span class="h-icon" data-icon="check"></span> Finalize count</button>
        </div>
      </div>
      <div class="alert-box warn hidden" id="cntNoAccess"><span class="h-icon" data-icon="lock"></span><div><b>Finalizing needs store-manager (level 3) access</b>Anyone logged in can enter counts below - only finalizing (writing them into live stock) is restricted.</div></div>
      <div class="stats cols-4">
        <div class="stat s1"><div class="icon-pill"><span class="h-icon" data-icon="pill"></span></div><div class="label">Products</div><div class="value" id="cntTotal">0</div></div>
        <div class="stat s2"><div class="icon-pill"><span class="h-icon" data-icon="check"></span></div><div class="label">Counted</div><div class="value" id="cntCounted">0</div></div>
        <div class="stat s4"><div class="icon-pill"><span class="h-icon" data-icon="clock"></span></div><div class="label">Pending</div><div class="value" id="cntPending">0</div></div>
        <div class="stat s6"><div class="icon-pill"><span class="h-icon" data-icon="alert"></span></div><div class="label">Variance</div><div class="value" id="cntVariance">0</div><div class="stat-sub">counted differs from system balance</div></div>
      </div>
      <div class="panel">
        <div class="panel-header"><h2>Products</h2>
          <div class="status-tabs ml-auto" data-tabs="cntFilter" id="cntTabs">
            <div class="status-tab" data-value="all">All <span class="pill-count" id="cntc-all">0</span></div>
            <div class="status-tab active" data-value="pending">Pending <span class="pill-count" id="cntc-pending">0</span></div>
            <div class="status-tab" data-value="counted">Counted <span class="pill-count" id="cntc-counted">0</span></div>
            <div class="status-tab warning" data-value="variance">Variance <span class="pill-count" id="cntc-variance">0</span></div>
          </div>
        </div>
        <div class="toolbar">
          <div class="search"><span class="h-icon" data-icon="search"></span><input id="cntSearch" placeholder="Search by name or code  ( / )"><button class="clear" aria-label="Clear">×</button></div>
          <div class="muted small ml-auto" id="cntSessionNote"></div>
        </div>
        <div class="table-wrap">
          <table class="tbl" id="cntTable">
            <thead><tr>
              <th data-sort="description" class="sortable">Medicine <span class="h-icon" data-icon="sort"></span></th>
              <th>RSSB NPC code</th>
              <th>RMS NPC code</th>
              <th data-sort="store_balance" class="sortable num">System balance <span class="h-icon" data-icon="sort"></span></th>
              <th class="num">Counted qty</th>
              <th class="num col-variance">Variance</th>
              <th class="col-countedby">Counted by</th>
              <th>Status</th>
            </tr></thead>
            <tbody></tbody>
          </table>
        </div>
        <div class="pagination" id="cntPager"></div>
      </div>
    </section>

    <section class="page hidden" id="page-DistCount">
      <div class="page-header">
        <div class="page-title"><h1>Distribution count</h1><p>Physical count of what's already at the dispensing counter, separate from the store count - built from the same RMS-mapped medicine list, but counted against the counter's own quantity (<code>products.qtty</code>), not the store ledger. Enter what is actually at the counter for each medicine - it autosaves as you go and will not touch live figures until you finalize. Count in any order, pause any time; nothing here blocks dispensing or receiving. Shared with the Stock module - the same count either place.</p></div>
        <div class="page-actions">
          <button class="btn" data-action="refresh-distcount"><span class="h-icon" data-icon="refresh"></span> Refresh</button>
          <button class="btn btn-primary" data-action="finalize-distcount" data-need-manage><span class="h-icon" data-icon="check"></span> Finalize count</button>
        </div>
      </div>
      <div class="alert-box warn hidden" id="dcntNoAccess"><span class="h-icon" data-icon="lock"></span><div><b>Finalizing needs store-manager (level 3) access</b>Anyone logged in can enter counts below - only finalizing (writing them into the live counter quantity) is restricted.</div></div>
      <div class="stats cols-4">
        <div class="stat s1"><div class="icon-pill"><span class="h-icon" data-icon="pill"></span></div><div class="label">Products</div><div class="value" id="dcntTotal">0</div></div>
        <div class="stat s2"><div class="icon-pill"><span class="h-icon" data-icon="check"></span></div><div class="label">Counted</div><div class="value" id="dcntCounted">0</div></div>
        <div class="stat s4"><div class="icon-pill"><span class="h-icon" data-icon="clock"></span></div><div class="label">Pending</div><div class="value" id="dcntPending">0</div></div>
        <div class="stat s6"><div class="icon-pill"><span class="h-icon" data-icon="alert"></span></div><div class="label">Variance</div><div class="value" id="dcntVariance">0</div><div class="stat-sub">counted differs from the counter's current quantity</div></div>
      </div>
      <div class="panel">
        <div class="panel-header"><h2>Products</h2>
          <div class="status-tabs ml-auto" data-tabs="dcntFilter" id="dcntTabs">
            <div class="status-tab" data-value="all">All <span class="pill-count" id="dcntc-all">0</span></div>
            <div class="status-tab active" data-value="pending">Pending <span class="pill-count" id="dcntc-pending">0</span></div>
            <div class="status-tab" data-value="counted">Counted <span class="pill-count" id="dcntc-counted">0</span></div>
            <div class="status-tab warning" data-value="variance">Variance <span class="pill-count" id="dcntc-variance">0</span></div>
          </div>
        </div>
        <div class="toolbar">
          <div class="search"><span class="h-icon" data-icon="search"></span><input id="dcntSearch" placeholder="Search by name or code  ( / )"><button class="clear" aria-label="Clear">×</button></div>
          <div class="muted small ml-auto" id="dcntSessionNote"></div>
        </div>
        <div class="table-wrap">
          <table class="tbl" id="dcntTable">
            <thead><tr>
              <th data-sort="description" class="sortable">Medicine <span class="h-icon" data-icon="sort"></span></th>
              <th>RSSB NPC code</th>
              <th>RMS NPC code</th>
              <th data-sort="dist_qty" class="sortable num">Counter qty <span class="h-icon" data-icon="sort"></span></th>
              <th class="num">Counted qty</th>
              <th class="num col-variance">Variance</th>
              <th class="col-countedby">Counted by</th>
              <th>Status</th>
            </tr></thead>
            <tbody></tbody>
          </table>
        </div>
        <div class="pagination" id="dcntPager"></div>
      </div>
    </section>
  </main>
</div>

<!-- hidden POST form: the MUSA fiche print page expects code/date/pharmacy like the legacy screen -->
<form id="ficheForm" method="post" target="_blank" class="hidden" action=""><input type="hidden" name="pharmacy" value="2"><input type="hidden" name="code" value=""><input type="hidden" name="date" value=""></form>
<div class="modal-overlay" id="rqViewModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal lg">
    <div class="modal-header plain">
      <div class="ava-lg" style="background:var(--primary-light);color:var(--primary-dark)"><span class="h-icon" data-icon="file" style="width:24px;height:24px"></span></div>
      <div class="hd-body"><h2 id="rqvTitle">Requisition</h2><div class="pat-sub" id="rqvSub">-</div></div>
      <button class="close-btn" data-close aria-label="Close"><span class="h-icon" data-icon="close"></span></button>
    </div>
    <div class="modal-body"><div class="modal-content">
      <table class="tbl" id="rqvTable"><thead><tr><th>#</th><th>Medicine</th><th class="num">Counter before</th><th class="num">Requested</th></tr></thead><tbody></tbody></table>
    </div></div>
    <div class="modal-footer">
      <div class="left"><button class="btn" id="rqvPrint"><span class="h-icon" data-icon="print"></span> Print</button></div>
      <button class="btn" data-close>Close</button>
    </div>
  </div>
</div>
<div class="modal-overlay" id="cntModal" role="dialog" aria-modal="true" aria-hidden="true" data-static>
  <div class="modal lg">
    <div class="modal-header plain">
      <div class="ava-lg" style="background:var(--primary-light);color:var(--primary-dark)"><span class="h-icon" data-icon="pill" style="width:24px;height:24px"></span></div>
      <div class="hd-body"><h2 id="cntmTitle">Count</h2><div class="pat-sub" id="cntmSub">-</div></div>
      <button class="close-btn" data-close aria-label="Close"><span class="h-icon" data-icon="close"></span></button>
    </div>
    <div class="modal-body"><div class="modal-content">
      <div class="stats auto" style="margin-bottom:16px">
        <div class="stat s1"><div class="label">System balance</div><div class="value" id="cntmSystem">-</div></div>
        <div class="stat s2"><div class="label">Counted total</div><div class="value" id="cntmTotal">-</div></div>
      </div>
      <table class="lab-table" id="cntmTable"><thead><tr><th>Batch</th><th>Expiry</th><th class="num">Qty</th><th>Counted by</th><th class="no-print"></th></tr></thead><tbody></tbody></table>
      <div class="panel-header" style="padding:0;border:0;margin-top:18px"><h2 style="font-size:13px">Add a batch</h2></div>
      <form id="cntmAddForm" class="form-grid cols-4">
        <div class="field"><label>Batch</label><input name="batchno" placeholder="Batch / lot (optional)"></div>
        <div class="field"><label>Expiry <span class="req">*</span></label><input type="date" name="expdate" required><div class="error"></div></div>
        <div class="field"><label>Quantity <span class="req">*</span></label><input type="number" name="counted_qty" min="0" inputmode="numeric" required placeholder="0"><div class="error"></div></div>
        <div class="field"><label>&nbsp;</label><button class="btn btn-primary" type="submit"><span class="h-icon" data-icon="plus"></span> Add batch</button></div>
      </form>
    </div></div>
    <div class="modal-footer">
      <button class="btn" data-close>Close</button>
    </div>
  </div>
</div>
<div class="modal-overlay" id="dcntModal" role="dialog" aria-modal="true" aria-hidden="true" data-static>
  <div class="modal lg">
    <div class="modal-header plain">
      <div class="ava-lg" style="background:var(--primary-light);color:var(--primary-dark)"><span class="h-icon" data-icon="pill" style="width:24px;height:24px"></span></div>
      <div class="hd-body"><h2 id="dcntmTitle">Count</h2><div class="pat-sub" id="dcntmSub">-</div></div>
      <button class="close-btn" data-close aria-label="Close"><span class="h-icon" data-icon="close"></span></button>
    </div>
    <div class="modal-body"><div class="modal-content">
      <div class="stats auto" style="margin-bottom:16px">
        <div class="stat s1"><div class="label">Counter qty</div><div class="value" id="dcntmSystem">-</div></div>
        <div class="stat s2"><div class="label">Counted total</div><div class="value" id="dcntmTotal">-</div></div>
      </div>
      <table class="lab-table" id="dcntmTable"><thead><tr><th>Batch</th><th>Expiry</th><th class="num">Qty</th><th>Counted by</th><th class="no-print"></th></tr></thead><tbody></tbody></table>
      <div class="panel-header" style="padding:0;border:0;margin-top:18px"><h2 style="font-size:13px">Add a batch</h2></div>
      <form id="dcntmAddForm" class="form-grid cols-4">
        <div class="field"><label>Batch</label><input name="batchno" placeholder="Batch / lot (optional)"></div>
        <div class="field"><label>Expiry <span class="req">*</span></label><input type="date" name="expdate" required><div class="error"></div></div>
        <div class="field"><label>Quantity <span class="req">*</span></label><input type="number" name="counted_qty" min="0" inputmode="numeric" required placeholder="0"><div class="error"></div></div>
        <div class="field"><label>&nbsp;</label><button class="btn btn-primary" type="submit"><span class="h-icon" data-icon="plus"></span> Add batch</button></div>
      </form>
    </div></div>
    <div class="modal-footer">
      <button class="btn" data-close>Close</button>
    </div>
  </div>
</div>
<!-- hidden POST form for the old printable reports (they read their inputs from POST) -->
<form id="printForm" method="post" target="_blank" class="hidden" action=""></form>

<script>
  window.API_MODE = 'php';
  window.LOGIN_URL = '../../login.php';
  window.CAN_DISPENSE = <?= $canDispense ? 'true' : 'false' ?>;
  window.CAN_OVERRIDE = <?= $canOverride ? 'true' : 'false' ?>;
  window.CAN_MANAGE = <?= $canManage ? 'true' : 'false' ?>;
  window.OPEN_VISIT = <?= $openClient !== '' ? json_encode(['client' => $openClient, 'date' => $openDate ?: date('Y-m-d')]) : 'null' ?>;
</script>
<script src="../assets/js/icons.js?v=<?= $v ?>"></script>
<script src="../assets/js/helpers.js?v=<?= $v ?>"></script>
<script src="../assets/js/i18n.js?v=<?= $v ?>"></script>
<script src="../assets/js/loader.js?v=<?= $v ?>"></script>
<script src="../assets/js/api.js?v=<?= $v ?>"></script>
<script src="../assets/js/ui.js?v=<?= $v ?>"></script>
<script src="../assets/js/charts.js?v=<?= $v ?>"></script>
<script src="../assets/js/navigation.js?v=<?= $v ?>"></script>
<script src="module.js?v=<?= @filemtime(__DIR__ . '/module.js') ?: $v ?>"></script><!-- 16 Dec 2026: the file date, because lang/i18n_tag.php (line 53) reuses $v -->
<script src="../assets/js/app.js?v=<?= $v ?>"></script>
</body>
</html>
