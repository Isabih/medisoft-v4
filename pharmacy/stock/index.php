<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['valid_user'])) {
    header('Location: ../../login.php');
    exit;
}
// Pharmacy-wide schema self-heal: creates any missing pharmacy tables (and seeds a few
// catalogue tables on a first-ever run) so a fresh install doesn't need the reference SQL
// dump imported by hand. See pharmacy/setup_verification.php for exact scope. Independent
// of, and redundant-safe alongside, the RMS/stock-count/dist-count bootstraps in api/*.php.
require_once __DIR__ . '/../setup_verification.php';
require_once __DIR__ . '/../../link.php';
ensure_pharmacy_tables($dbh);
$canManage = isset($_SESSION['levels']) && (string) $_SESSION['levels'] === '3';
$v = '20261211-blueheader2';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Stock · Pharmacy · Medisoft</title>
<link rel="icon" href="../../img/favicon.ico">
<link rel="stylesheet" href="../assets/css/variables.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/css/base.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/css/layout.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/css/components.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/css/forms.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/css/modals.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/css/pages.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/css/print.css?v=<?= $v ?>" media="print">
<link rel="stylesheet" href="module.css?v=<?= $v ?>">
<link rel="stylesheet" href="receive-rms.css?v=<?= $v ?>">
<?php require_once __DIR__ . '/../../lang/i18n_tag.php'; ?>
</head>
<body<?= $canManage ? ' data-can-manage="1"' : '' ?>>

<header class="topbar">
  <button class="icon-btn ghost no-print" data-action="toggle-sidebar" aria-label="Toggle menu"><span class="h-icon" data-icon="menu"></span></button>
  <div class="logo">
    <img alt="Medisoft - Advanced EMR by Dynasoft" data-fallback="text" src="../assets/images/medisoft.jfif">
    <div class="logo-fallback hidden">Medisoft <span class="logo-fallback-tagline">ADVANCED EMR</span></div>
  </div>
  <div class="logo-divider"></div>
  <div class="crumbs"><span>Pharmacy</span><span class="sep">-</span><span>Stock</span><span class="sep">-</span><strong id="crumbPage">Overview</strong></div>
  <a class="btn small" href="../../applications0x.php"><span class="h-icon" data-icon="home"></span> Pharmacy</a>
  <div class="spacer"></div>
  <span class="ctx-chip"><span class="h-icon" data-icon="home"></span><span id="currentFacility">Facility</span></span>
  <a class="icon-btn ghost" href="../../homex.php" title="Home" aria-label="Home"><span class="h-icon" data-icon="home"></span></a>
  <a class="icon-btn ghost" href="../../applicationsx.php" title="Applications" aria-label="Applications"><span class="h-icon" data-icon="dashboard"></span></a>
  <button class="icon-btn round" aria-label="Stock warnings" data-tip="Stock warnings" data-page-jump="Overview"><span class="h-icon" data-icon="bell"></span><span class="badge-dot hidden" id="alertCount">0</span></button>
  <div class="user-chip">
    <div class="avatar" id="currentUserInitials">--</div>
    <div><div class="name" id="currentUserName">Loading...</div><div class="role" id="currentUserRole">-</div></div>
    <button id="logoutBtn" class="btn btn-primary small" style="margin-left:10px">Logout</button>
  </div>
</header>

<div class="shell">
  <aside class="sidebar">
    <div class="nav-section">Stock</div>
    <div class="nav-item active" data-page="Overview"><span class="nav-icon" data-icon="dashboard"></span><span class="nav-label">Overview</span><span class="nav-count hot hidden" id="navAlerts">0</span></div>
    <div class="nav-item" data-page="Inventory"><span class="nav-icon" data-icon="list"></span><span class="nav-label">Inventory</span><span class="nav-count" id="navProducts">0</span></div>
    <div class="nav-item" data-page="Count"><span class="nav-icon" data-icon="check"><span class="nav-alert-dot hidden" id="navCountDot"></span></span><span class="nav-label">Initial Stock count</span><span class="nav-count hidden" id="navCountPending">0</span></div>
    <!-- <div class="nav-item" data-page="DistCount"><span class="nav-icon" data-icon="pill"><span class="nav-alert-dot hidden" id="navDistDot"></span></span><span class="nav-label">Distribution count</span><span class="nav-count hidden" id="navDistPending">0</span></div> -->
    <div class="nav-item" data-page="Movement"><span class="nav-icon" data-icon="activity"></span><span class="nav-label">Stock card</span></div>
    <div class="nav-section">Operations</div>
    <div class="nav-item" data-page="Receive"><span class="nav-icon" data-icon="download"></span><span class="nav-label">Receive stock</span></div>
    <a class="nav-item" href="#Receive" data-rms-jump title="Rwanda Medical Supply"><span class="nav-icon" data-icon="globe"></span><span class="nav-label">RMS</span></a>
    <div class="nav-item" data-page="Requisitions"><span class="nav-icon" data-icon="transfer"></span><span class="nav-label">Requisitions</span><span class="nav-count hidden" id="navReq">0</span></div>
    <div class="nav-item" data-page="Losses"><span class="nav-icon" data-icon="alert"></span><span class="nav-label">Losses</span></div>
    <div class="nav-item" data-page="Consumables"><span class="nav-icon" data-icon="clipboard"></span><span class="nav-label">Consumables</span><span class="nav-count" id="navConsum">0</span></div>
  </aside>

  <main class="content">

    <section class="page" id="page-Overview">
      <div class="page-header">
        <div class="page-title"><h1>Stock overview</h1><p><span id="ovFacility">Pharmacy</span> &middot; <span id="ovDate">today</span> &middot; <span class="muted" id="ovStamp">loading...</span></p></div>
        <div class="page-actions">
          <button class="btn" data-action="refresh-overview"><span class="h-icon" data-icon="refresh"></span> Refresh</button>
          <button class="btn btn-primary" data-page-jump="Receive" data-need-manage><span class="h-icon" data-icon="download"></span> Receive stock</button>
        </div>
      </div>

      <div class="kpi-grid cols-4" id="ovKpis">
        <div class="kpi-card"><div class="skel line" style="width:40%"></div><div class="skel line" style="height:22px;width:60%"></div><div class="skel line" style="width:50%"></div></div>
        <div class="kpi-card"><div class="skel line" style="width:40%"></div><div class="skel line" style="height:22px;width:60%"></div><div class="skel line" style="width:50%"></div></div>
        <div class="kpi-card"><div class="skel line" style="width:40%"></div><div class="skel line" style="height:22px;width:60%"></div><div class="skel line" style="width:50%"></div></div>
        <div class="kpi-card"><div class="skel line" style="width:40%"></div><div class="skel line" style="height:22px;width:60%"></div><div class="skel line" style="width:50%"></div></div>
      </div>

      <div class="dash-grid-2">
        <div class="dash-card">
          <div class="dash-card-head"><div><h3>Dispensing</h3><p id="ovChartSub">Units dispensed to patients per month, last 12 months</p></div>
            <div class="legend" id="ovLegend"><span><i class="swatch" style="background:var(--primary)"></i>Dispensed</span></div></div>
          <div id="ovChart"><div class="skel line" style="height:180px"></div></div>
        </div>
        <div class="dash-card">
          <div class="dash-card-head"><div><h3>Days of cover</h3><p>Counter quantity &divide; average daily dispensing (90 days)</p></div></div>
          <div id="ovCover"><div class="skel line" style="height:120px"></div></div>
          <div class="section-title" style="margin-top:14px" id="ovStoreTitle">Store ledger</div>
          <div id="ovStore"></div>
        </div>
      </div>

      <div class="grid-2">
        <div class="panel">
          <div class="panel-header"><h2>Dispensing detail</h2>
            <div class="status-tabs ml-auto" data-tabs="ovDetail" id="ovDetailTabs">
              <div class="status-tab active" data-value="top">Top medicines, 30 days</div>
              <div class="status-tab" data-value="days">By day</div>
            </div>
          </div>
          <div class="table-wrap" id="ovTopWrap"><table class="tbl compact" id="ovTop"><thead><tr><th>Medicine</th><th class="num">Units</th><th class="num">Patients</th><th class="num">Value</th><th class="num">Counter</th><th class="num">Cover</th></tr></thead><tbody></tbody></table></div>
          <div class="table-wrap hidden" id="ovDaysWrap"><table class="tbl compact" id="ovDays"><thead><tr><th>Day</th><th class="num">Units</th><th class="num">Patients</th><th class="num">Medicines</th><th class="num">Value</th></tr></thead><tbody></tbody></table></div>
        </div>
        <aside>
          <div class="insight" id="ovAttention">
            <h3><span class="h-icon" data-icon="bell" style="color:var(--danger)"></span> Needs attention</h3>
            <div class="status-tabs att-tabs" data-tabs="attention" id="attTabs">
              <div class="status-tab danger active" data-value="cover">Cover <span class="pill-count" id="att-cover">0</span></div>
              <div class="status-tab warning" data-value="counter">Counter <span class="pill-count" id="att-counter">0</span></div>
              <div class="status-tab" data-value="store">Store <span class="pill-count" id="att-store">0</span></div>
              <div class="status-tab" data-value="expiry">Expiry <span class="pill-count" id="att-expiry">0</span></div>
              <div class="status-tab success" data-value="req">Requests <span class="pill-count" id="att-req">0</span></div>
            </div>
            <div class="att-pane" id="att-pane-cover"></div>
            <div class="att-pane hidden" id="att-pane-counter"></div>
            <div class="att-pane hidden" id="att-pane-store"></div>
            <div class="att-pane hidden" id="att-pane-expiry"></div>
            <div class="att-pane hidden" id="att-pane-req"></div>
            <div class="att-foot"><a href="#Inventory" data-inv-filter="low">View all in Inventory &rarr;</a></div>
          </div>
        </aside>
      </div>
    </section>

    <section class="page hidden" id="page-Inventory">
      <div class="page-header">
        <div class="page-title"><h1>Inventory</h1></div>
        <div class="page-actions">
          <button class="btn" data-action="print-inv-dist"><span class="h-icon" data-icon="print"></span> Print distribution</button>
          <button class="btn" data-action="print-inv-store"><span class="h-icon" data-icon="print"></span> Print store</button>
          <button class="btn btn-primary" data-action="export-inventory"><span class="h-icon" data-icon="download"></span> Export CSV</button>
        </div>
      </div>
      <div class="stats cols-4">
        <div class="stat s1"><div class="icon-pill"><span class="h-icon" data-icon="pill"></span></div><div class="label">Medicines</div><div class="value" id="invCount">0</div></div>
        <div class="stat s2"><div class="icon-pill"><span class="h-icon" data-icon="stock"></span></div><div class="label">Store value</div><div class="value" id="invStoreValue">0</div><div class="stat-sub">RWF, latest balance × price</div></div>
        <div class="stat s4"><div class="icon-pill"><span class="h-icon" data-icon="clipboard"></span></div><div class="label">Distribution value</div><div class="value" id="invDistValue">0</div><div class="stat-sub">RWF, counter quantity × price</div></div>
        <div class="stat s6"><div class="icon-pill"><span class="h-icon" data-icon="alert"></span></div><div class="label">Below threshold</div><div class="value" id="invLow">0</div><div class="stat-sub">store or counter</div></div>
      </div>
      <div class="panel">
        <div class="panel-header"><h2>Medicines</h2>
          <div class="status-tabs ml-auto" data-tabs="invFilter" id="invTabs">
            <div class="status-tab active" data-value="all">All <span class="pill-count" id="pc-all">0</span></div>
            <div class="status-tab warning" data-value="low">Low <span class="pill-count" id="pc-low">0</span></div>
            <div class="status-tab danger" data-value="out">Out <span class="pill-count" id="pc-out">0</span></div>
            <div class="status-tab" data-value="expiring">Expiring <span class="pill-count" id="pc-exp">0</span></div>
          </div>
        </div>
        <div class="toolbar">
          <div class="search"><span class="h-icon" data-icon="search"></span><input id="invSearch" placeholder="Search by name or code  ( / )"><button class="clear" aria-label="Clear">×</button></div>
          <div class="page-size ml-auto"><span class="muted small">Rows</span><select id="invPageSize"><option>15</option><option selected>25</option><option>50</option><option>100</option></select></div>
        </div>
        <div class="table-wrap">
          <table class="tbl clickable" id="invTable">
            <thead><tr>
              <th data-sort="description" class="sortable">Medicine <span class="h-icon" data-icon="sort"></span></th>
              <th>Code</th>
              <th data-sort="unit_price" class="sortable num">Price <span class="h-icon" data-icon="sort"></span></th>
              <th data-sort="store_balance" class="sortable num">Store <span class="h-icon" data-icon="sort"></span></th>
              <th data-sort="dist_qty" class="sortable num">Counter <span class="h-icon" data-icon="sort"></span></th>
              <th data-sort="store_value" class="sortable num">Store value <span class="h-icon" data-icon="sort"></span></th>
              <th>Last batch / expiry</th>
              <th>Status</th>
            </tr></thead>
            <tbody></tbody>
          </table>
        </div>
        <div class="pagination" id="invPager"></div>
      </div>
    </section>

    <section class="page hidden" id="page-Count">
      <div class="page-header">
        <div class="page-title"><h1>Stock count</h1><p>Physical count checklist, built from the RMS product catalogue for medicines already linked to a local product (RMS &gt; Consumption mapping). Enter what is actually on the shelf for each medicine - it autosaves as you go and will not touch live stock until you finalize. Count in any order, pause any time; nothing here blocks dispensing or receiving.</p></div>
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
        <div class="page-title"><h1>Distribution count</h1><p>Physical count of what's already at the dispensing counter, separate from the store count - built from the same RMS-mapped medicine list, but counted against the counter's own quantity (<code>products.qtty</code>), not the store ledger. Enter what is actually at the counter for each medicine - it autosaves as you go and will not touch live figures until you finalize. Count in any order, pause any time; nothing here blocks dispensing or receiving.</p></div>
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

    <section class="page hidden" id="page-Movement">
      <div class="page-header">
        <div class="page-title"><h1>Stock card</h1><p>Every movement of one medicine - receipts, issues to distribution and losses</p></div>
        <div class="page-actions"><button class="btn" data-action="open-fiche" id="mvFicheBtn" disabled><span class="h-icon" data-icon="print"></span> Printed stock card (fiche)</button></div>
      </div>

      <div class="panel mv-bar">
        <div class="mv-controls">
          <div class="field typeahead mv-find"><label>Medicine</label><input id="mvSearch" placeholder="Type at least 2 characters...  ( / )" autocomplete="off"></div>
          <div class="mv-period">
            <span class="mv-period-lbl">Period</span>
            <div class="mv-presets" id="mvPresets">
              <button type="button" data-range="30">30 days</button>
              <button type="button" data-range="90">90 days</button>
              <button type="button" data-range="ytd">This year</button>
              <button type="button" data-range="all" class="active">All</button>
            </div>
            <div class="pair mv-dates"><input type="date" id="mvFrom" aria-label="From date"><span class="sep">→</span><input type="date" id="mvTo" aria-label="To date"></div>
          </div>
        </div>
      </div>

      <div id="mvEmpty" class="empty-state"><span class="h-icon" data-icon="search"></span><h4>Pick a medicine</h4><p>Search above, or click a row on the Inventory page.</p></div>

      <div id="mvBody" class="hidden">
        <div class="mv-hero" id="mvInfo"></div>

        <div class="stats cols-3 mv-summary" id="mvSummary"></div>

        <div class="grid-2">
          <div class="panel">
            <div class="panel-header">
              <h2 id="mvTitle">Ledger</h2><span class="sub" id="mvSub"></span>
              <div class="status-tabs ml-auto" data-tabs="mvKind" id="mvKindTabs">
                <div class="status-tab active" data-value="all">All <span class="pill-count" id="pc-mv-all">0</span></div>
                <div class="status-tab success" data-value="receipt">Received <span class="pill-count" id="pc-mv-rec">0</span></div>
                <div class="status-tab" data-value="issue">Issued <span class="pill-count" id="pc-mv-iss">0</span></div>
                <div class="status-tab danger" data-value="loss">Losses <span class="pill-count" id="pc-mv-loss">0</span></div>
              </div>
            </div>
            <div class="table-wrap"><table class="tbl compact" id="mvTable"><thead><tr><th>Date</th><th>Movement</th><th>Batch</th><th>Expiry</th><th class="num">In</th><th class="num">Out</th><th class="num">Balance</th><th>By / note</th></tr></thead><tbody></tbody></table></div>
            <div class="pagination" id="mvPager"></div>
          </div>
          <aside>
            <div class="dash-card"><div class="dash-card-head"><div><h3>Monthly</h3><p>Last 12 months</p></div></div><div id="mvChart"></div><div class="legend mt-2"><span><i class="swatch" style="background:var(--teal)"></i>Received</span><span><i class="swatch" style="background:var(--purple)"></i>Issued</span><span><i class="swatch" style="background:var(--danger)"></i>Losses</span></div></div>
          </aside>
        </div>
      </div>
    </section>

    <section class="page hidden" id="page-Receive">
      <div class="page-header">
        <div class="page-title"><h1>Receive stock</h1><p>Goods received into the store - enter a delivery by hand, or pull it from Rwanda Medical Supply (RMS).</p></div>
      </div>

      <div class="rc-tabrow">
        <div class="seg-tabs" data-tabs="rcSource" id="rcSourceTabs">
          <div class="seg-tab active" data-value="manual"><span class="h-icon" data-icon="edit"></span> Manual entry</div>
          <div class="seg-tab" data-value="rms"><img class="rms-mark" src="../assets/images/rms-mark.png?v=2" alt=""> From RMS</div>
        </div>
        <div class="rms-toolbar hidden" id="rmsToolbar">
          <span class="rc-tab-sep" aria-hidden="true"></span>
          <div class="seg-tabs" data-tabs="rmsView" id="rmsViewTabs">
            <div class="seg-tab active" data-value="orders"><span class="h-icon" data-icon="list"></span> Orders <span class="count hidden" id="rmsCnt-orders" title="Active orders">0</span></div>
            <div class="seg-tab" data-value="po"><span class="h-icon" data-icon="clipboard"></span> Purchase order</div>
            <div class="seg-tab" data-value="delivery"><span class="h-icon" data-icon="download"></span> Delivery confirmation <span class="count hidden" id="rmsCnt-delivery" title="Orders awaiting delivery">0</span></div>
            <div class="seg-tab" data-value="sync"><span class="h-icon" data-icon="upload"></span> Data sync</div>
          </div>
          <div class="rms-conn" id="rmsConn" aria-live="polite"></div>
        </div>
      </div>

      <div class="rc-pane" id="rcPane-manual">
      <div class="alert-box warn hidden" id="rcNoAccess"><span class="h-icon" data-icon="lock"></span><div><b>View only</b>Recording stock needs store-manager (level 3) access.</div></div>
      <div class="grid-2">
        <div>
          <div class="panel">
            <div class="panel-header"><h2>New delivery</h2><span class="sub">Set the date and supplier once, then add one line per medicine and batch</span></div>
            <form id="rcForm" novalidate class="panel-body rc-form">
              <div class="form-grid cols-4 rc-head">
                <div class="field"><label>Date <span class="req">*</span></label><input type="date" name="date" required><div class="error"></div></div>
                <div class="field span-3"><label>From (supplier) <span class="req">*</span></label>
                  <div class="rc-sup-row"><input name="from" placeholder="Start typing a registered supplier..." required list="rcSuppliers" autocomplete="off"><datalist id="rcSuppliers"></datalist>
                    <button type="button" class="btn small" data-rc-act="new-supplier" data-need-manage title="Register a supplier"><span class="h-icon" data-icon="plus"></span> New supplier</button></div>
                  <div class="error"></div></div>
              </div>
              <div class="rc-line">
                <div class="field typeahead rc-med"><label>Medicine <span class="req">*</span></label><input id="rcProduct" placeholder="Type at least 2 characters...  ( / )" autocomplete="off" required><input type="hidden" name="product"><div class="error"></div></div>
                <div class="field rc-qty"><label>Qty <span class="req">*</span></label><input type="number" name="received" min="1" inputmode="numeric" required placeholder="0"><div class="error"></div></div>
                <div class="field rc-batch"><label>Batch</label><input name="batchno" placeholder="Batch / lot"></div>
                <div class="field rc-exp"><label>Expiry <span class="req">*</span></label><input type="date" name="expdate" required><div class="error"></div></div>
                <div class="field rc-pa"><label>Buying price <span class="req">*</span></label><div class="with-unit"><input type="number" name="PA" min="0.01" step="0.01" inputmode="decimal" required placeholder="0"><span class="unit">RWF</span></div><div class="error"></div></div>
                <div class="field rc-save"><label>&nbsp;</label><button class="btn btn-primary" type="submit" data-need-manage><span class="h-icon" data-icon="save"></span> Save line</button></div>
              </div>
              <div class="rc-hints">
                <span class="hint" id="rcProductHint">Pick a medicine - its store balance, counter quantity and current price appear here.</span>
                <span class="hint rc-pv">Selling price (PV) → <b id="rcPV">-</b> RWF <span class="muted">(buying + 20 %)</span></span>
              </div>
            </form>
          </div>

          <div class="panel">
            <div class="panel-header"><h2>Received</h2><span class="sub" id="rcDaySub"></span>
              <div class="toolbar ml-auto" style="margin:0;padding:0;border:0">
                <div class="date-wrap"><span class="date-label">Day</span><input type="date" id="rcDay"><button type="button" id="rcDayToday">Today</button></div>
              </div>
            </div>
            <div class="po-lines"><table class="tbl compact" id="rcTable"><thead><tr><th>Medicine</th><th>From</th><th>Batch</th><th>Expiry</th><th class="num">Received</th><th class="num">Balance after</th><th>By</th><th class="no-print"></th></tr></thead><tbody></tbody></table></div>
            <div class="panel-footer"><span class="muted small">Recent days</span><div class="pill-list" id="rcDays" style="margin:0 0 0 8px"></div></div>
          </div>
        </div>

        <aside>
          <div class="insight"><h3><span class="h-icon" data-icon="download"></span> This delivery day</h3>
            <div class="progress-row"><span>Day</span><b id="rcSumDay">-</b></div>
            <div class="progress-row"><span>Lines</span><b id="rcSumLines">0</b></div>
            <div class="progress-row"><span>Units received</span><b id="rcSumUnits">0</b></div>
            <div class="progress-row"><span>Suppliers</span><b id="rcSumSup" class="rc-sup">-</b></div>
            <div class="flex-col mt-3"><button class="btn" data-action="print-day"><span class="h-icon" data-icon="print"></span> Print this day</button></div>
            <div class="muted small mt-2" id="rcSumNote">Each saved line appends to the store ledger and updates the selling price.</div>
          </div>
          <div class="insight mt-3"><h3><span class="h-icon" data-icon="info"></span> How it counts</h3>
            <div class="alert-row"><span class="ico success"><span class="h-icon" data-icon="plus"></span></span><div><strong>Store balance</strong><span class="meta">previous balance + quantity received</span></div></div>
            <div class="alert-row"><span class="ico warning"><span class="h-icon" data-icon="edit"></span></span><div><strong>Selling price</strong><span class="meta">replaced by buying price + 20 %</span></div></div>
            <div class="alert-row"><span class="ico"><span class="h-icon" data-icon="transfer"></span></span><div><strong>Counter quantity</strong><span class="meta">unchanged - move stock with a requisition</span></div></div>
          </div>
        </aside>
      </div>
      </div><div class="rc-pane hidden" id="rcPane-rms">

        <div class="rms-view" id="rmsView-orders">
          <div class="empty-state"><span class="h-icon" data-icon="list"></span><h4>RMS orders</h4><p>The native orders list arrives in the next step.</p></div>
        </div>
        <div class="rms-view hidden" id="rmsView-po">
          <div class="empty-state"><span class="h-icon" data-icon="clipboard"></span><h4>Purchase order</h4><p>The native purchase-order builder arrives in a later step.</p></div>
        </div>
        <div class="rms-view hidden" id="rmsView-sync">
          <div class="empty-state"><span class="h-icon" data-icon="upload"></span><h4>Data sync</h4><p>Loading...</p></div>
        </div>
        <div class="rms-view hidden" id="rmsView-delivery">
          <div class="empty-state"><span class="h-icon" data-icon="download"></span><h4>Delivery confirmation</h4><p>The native delivery-confirmation flow - the true receive-from-RMS step - arrives in a later step.</p></div>
        </div>

      </div></section>

    <section class="page hidden" id="page-Requisitions">
      <div class="page-header">
        <div class="page-title"><h1>Requisitions</h1><p>Requests from the distribution counter. Confirming moves the quantities from the store to the counter.</p></div>
        <div class="page-actions"><button class="btn" data-action="refresh-req"><span class="h-icon" data-icon="refresh"></span> Refresh</button></div>
      </div>
      <div class="panel">
        <div class="panel-header"><h2>Requests</h2>
          <div class="status-tabs ml-auto" data-tabs="reqFilter" id="reqTabs">
            <div class="status-tab active warning" data-value="pending">Waiting <span class="pill-count" id="pc-req-pending">0</span></div>
            <div class="status-tab success" data-value="done">Confirmed <span class="pill-count" id="pc-req-done">0</span></div>
            <div class="status-tab" data-value="all">All <span class="pill-count" id="pc-req-all">0</span></div>
          </div>
        </div>
        <div class="toolbar"><div class="search"><span class="h-icon" data-icon="search"></span><input id="reqSearch" placeholder="Search by number, user or comment"><button class="clear" aria-label="Clear">×</button></div></div>
        <div class="table-wrap"><table class="tbl clickable" id="reqTable"><thead><tr><th data-sort="req_number" class="sortable">No. <span class="h-icon" data-icon="sort"></span></th><th data-sort="date" class="sortable">Date <span class="h-icon" data-icon="sort"></span></th><th>Requested by</th><th>Comment</th><th class="num">Lines</th><th class="num">Units</th><th>Status</th><th class="no-print">Actions</th></tr></thead><tbody></tbody></table></div>
        <div class="pagination" id="reqPager"></div>
      </div>
    </section>

    <section class="page hidden" id="page-Losses">
      <div class="page-header">
        <div class="page-title"><h1>Losses</h1><p>Expired, broken or missing stock written off from the store</p></div>
      </div>
      <div class="alert-box warn hidden" id="lsNoAccess"><span class="h-icon" data-icon="lock"></span><div><b>View only</b>Recording a loss needs store-manager (level 3) access.</div></div>
      <div class="grid-2">
        <div class="panel">
          <div class="panel-header"><h2>Record a loss</h2></div>
          <form id="lsForm" novalidate class="panel-body">
            <div class="form-grid cols-2">
              <div class="field typeahead span-2"><label>Medicine <span class="req">*</span></label><input id="lsProduct" placeholder="Type at least 2 characters..." autocomplete="off" required><input type="hidden" name="product"><div class="error"></div></div>
              <div class="field"><label>Batch <span class="req">*</span></label><select name="batchno" required disabled><option value="">Pick a medicine first</option></select><div class="hint" id="lsBatchHint"></div><div class="error"></div></div>
              <div class="field"><label>Quantity lost <span class="req">*</span></label><input type="number" name="issued" min="1" inputmode="numeric" required><div class="error"></div></div>
              <div class="field"><label>Date</label><input type="date" name="date"></div>
              <div class="field span-2"><label>Reason / observation</label><textarea name="observation" placeholder="Expired, damaged, count difference..."></textarea></div>
            </div>
            <div class="flex mt-3"><button class="btn btn-danger" type="submit" data-need-manage><span class="h-icon" data-icon="minus"></span> Record loss</button></div>
          </form>
        </div>
        <aside>
          <div class="insight"><h3><span class="h-icon" data-icon="chart"></span> Written off</h3>
            <div class="progress-row"><span>Total value</span><b id="lsTotal">0 RWF</b></div>
            <div class="progress-row"><span>Lines</span><b id="lsCount">0</b></div>
          </div>
        </aside>
      </div>
      <div class="panel">
        <div class="panel-header"><h2>Loss register</h2></div>
        <div class="toolbar"><div class="search"><span class="h-icon" data-icon="search"></span><input id="lsSearch" placeholder="Search medicine, batch or reason"><button class="clear" aria-label="Clear">×</button></div></div>
        <div class="table-wrap"><table class="tbl compact" id="lsTable"><thead><tr><th data-sort="date" class="sortable">Date <span class="h-icon" data-icon="sort"></span></th><th data-sort="description" class="sortable">Medicine <span class="h-icon" data-icon="sort"></span></th><th>Batch</th><th>Reason</th><th class="num">Qty</th><th class="num">Unit price</th><th class="num">Value</th><th>By</th></tr></thead><tbody></tbody></table></div>
        <div class="pagination" id="lsPager"></div>
      </div>
    </section>

    <section class="page hidden" id="page-Consumables">
      <div class="page-header">
        <div class="page-title"><h1>Consumables</h1><p>Gloves, syringes, forms and cards. They leave on the bill with the visit, so this page is about what gets used.</p></div>
        <div class="page-actions"><button class="btn" data-action="refresh-consum"><span class="h-icon" data-icon="refresh"></span> Refresh</button></div>
      </div>
      <div class="alert-box warn hidden" id="cnNoAccess"><span class="h-icon" data-icon="lock"></span><div><b>View only</b>Recording a delivery or a loss needs store-manager (level 3) access.</div></div>

      <div class="cn-entry" id="cnEntry">
        <div class="cn-entry-row">
          <div class="seg-tabs" data-tabs="cnMode" id="cnModeTabs">
            <div class="seg-tab active" data-value="receive"><span class="h-icon" data-icon="download"></span>Delivery</div>
            <div class="seg-tab" data-value="loss"><span class="h-icon" data-icon="alert"></span>Loss</div>
          </div>
          <form id="cnForm" novalidate autocomplete="off">
            <div class="field typeahead cn-f-item"><input id="cnItem" placeholder="Which item? Type a few letters" aria-label="Item"><input type="hidden" name="id"></div>
            <div class="field cn-f-qty"><input type="number" name="qtty" min="1" inputmode="numeric" placeholder="How many" aria-label="Quantity"></div>
            <div class="field cn-f-date"><input type="date" name="date" aria-label="Date"></div>
            <div class="field cn-f-note"><input name="comment" maxlength="100" id="cnNote" placeholder="Delivery note number" aria-label="Note"></div>
            <button class="btn btn-primary" type="submit" id="cnSave" data-need-manage><span class="h-icon" data-icon="check"></span> <span id="cnSaveLabel">Record delivery</span></button>
          </form>
        </div>
        <div class="cn-after hidden" id="cnAfter"></div>
      </div>

      <div class="stats cols-4">
        <div class="stat s1"><div class="icon-pill"><span class="h-icon" data-icon="activity"></span></div><div class="label">In use</div><div class="value" id="cnInUse">0</div><div class="stat-sub" id="cnInUseSub">&nbsp;</div></div>
        <div class="stat s2"><div class="icon-pill"><span class="h-icon" data-icon="transfer"></span></div><div class="label">Used, 12 months</div><div class="value" id="cnUsed12">0</div><div class="stat-sub" id="cnUsed12Sub">&nbsp;</div></div>
        <div class="stat s4"><div class="icon-pill"><span class="h-icon" data-icon="chart"></span></div><div class="label">Used, 30 days</div><div class="value" id="cnUsed">0</div><div class="stat-sub" id="cnUsedSub">&nbsp;</div></div>
        <div class="stat s6"><div class="icon-pill"><span class="h-icon" data-icon="file"></span></div><div class="label">Recorded here</div><div class="value" id="cnEntries">0</div><div class="stat-sub" id="cnEntriesSub">deliveries and losses</div></div>
      </div>

      <div class="panel">
        <div class="toolbar cn-bar">
          <div class="search"><span class="h-icon" data-icon="search"></span><input id="cnSearch" placeholder="Search by name  ( / )"><button class="clear" aria-label="Clear">×</button></div>
          <div class="status-tabs" data-tabs="cnFilter" id="cnTabs">
            <div class="status-tab active" data-value="all">All <span class="pill-count" id="pc-cn-all">0</span></div>
            <div class="status-tab" data-value="inuse">In use <span class="pill-count" id="pc-cn-use">0</span></div>
            <div class="status-tab" data-value="idle">Not used <span class="pill-count" id="pc-cn-idle">0</span></div>
            <div class="status-tab" data-value="medical">Medical <span class="pill-count" id="pc-cn-med">0</span></div>
            <div class="status-tab" data-value="non-med">Other <span class="pill-count" id="pc-cn-oth">0</span></div>
          </div>
          <span class="cn-note ml-auto hidden" id="cnCounterNote" title="Nothing has ever been received or written off here, so the counter column is still the number each item was created with, less what has gone out on bills."><span class="h-icon" data-icon="info"></span> <span class="cn-note-text">Counter figures date from setup, not stock counts</span></span>
        </div>
        <div class="table-wrap">
          <table class="tbl compact" id="cnTable">
            <thead><tr>
              <th data-sort="name" class="sortable">Item <span class="h-icon" data-icon="sort"></span></th>
              <th>Type</th>
              <th data-sort="usedYear" class="sortable num">Used, 12 months <span class="h-icon" data-icon="sort"></span></th>
              <th data-sort="value12" class="sortable num">Value, RWF <span class="h-icon" data-icon="sort"></span></th>
              <th class="cn-th-trend">By month</th>
              <th data-sort="used30" class="sortable num">Last 30 days <span class="h-icon" data-icon="sort"></span></th>
              <th data-sort="unit_price" class="sortable num">Price <span class="h-icon" data-icon="sort"></span></th>
              <th data-sort="qtty" class="sortable num" id="cnThCounter" title="Not a stock count on this install: it is the number each item was created with, less what has gone out on bills.">At the counter <span class="h-icon" data-icon="sort"></span></th>
              <th class="no-print"></th>
            </tr></thead>
            <tbody></tbody>
          </table>
        </div>
        <div class="pagination" id="cnPager"></div>
      </div>

      <div class="panel" id="cnEntriesPanel">
        <div class="toolbar cn-bar"><b class="cn-bar-title">Recorded here</b><span class="muted small ml-auto">Deliveries and losses, newest first</span></div>
        <div class="table-wrap">
          <table class="tbl compact" id="cnEntryTable">
            <thead><tr><th>Date</th><th>What</th><th>Item</th><th class="num">Qty</th><th class="num">Value</th><th>Note</th><th>By</th></tr></thead>
            <tbody></tbody>
          </table>
        </div>
      </div>
    </section>
  </main>
</div>

<div class="modal-overlay" id="reqModal" role="dialog" aria-modal="true" aria-hidden="true" data-static>
  <div class="modal lg">
    <div class="modal-header plain">
      <div class="ava-lg" style="background:var(--primary-light);color:var(--primary-dark)"><span class="h-icon" data-icon="transfer" style="width:24px;height:24px"></span></div>
      <div class="hd-body"><h2 id="rqTitle">Requisition</h2><div class="pat-sub" id="rqSub">-</div></div>
      <button class="close-btn" data-close aria-label="Close"><span class="h-icon" data-icon="close"></span></button>
    </div>
    <div class="modal-body"><div class="modal-content">
      <div class="alert-box warn hidden" id="rqShort"><span class="h-icon" data-icon="alert"></span><div><b>Not enough in the store</b><span id="rqShortText"></span></div></div>
      <table class="lab-table" id="rqTable"><thead><tr><th>Medicine</th><th class="num">Counter before</th><th class="num">Requested</th><th class="num">Store now</th><th class="num">Store after</th><th class="no-print"></th></tr></thead><tbody></tbody></table>
    </div></div>
    <div class="modal-footer">
      <div class="left"><button class="btn" data-action="print-req"><span class="h-icon" data-icon="print"></span> Print</button></div>
      <button class="btn" data-close>Close</button>
      <button class="btn btn-primary" id="rqConfirm" data-need-manage><span class="h-icon" data-icon="check"></span> Confirm &amp; move to counter</button>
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

<form id="pfInvDist"  action="../../inv_print.php"       method="post" target="_blank" class="hidden"><input type="hidden" name="req_code" value="7"></form>
<form id="pfInvStore" action="../../inv_print_stock.php" method="post" target="_blank" class="hidden"><input type="hidden" name="req_code" value="7"></form>
<form id="pfDay"      action="../../print_new_stock.php" method="post" target="_blank" class="hidden"><input type="hidden" name="newsdate" value=""></form>
<form id="pfReq"      action="../../print_req.php"       method="post" target="_blank" class="hidden"><input type="hidden" name="req_code" value=""></form>

<script>
  window.API_MODE = 'php';
  window.LOGIN_URL = '../../login.php';
  window.CAN_MANAGE = <?= $canManage ? 'true' : 'false' ?>;
</script>
<script src="../assets/js/icons.js?v=<?= $v ?>"></script>
<script src="../assets/js/helpers.js?v=<?= $v ?>"></script>
<script src="../assets/js/i18n.js?v=<?= $v ?>"></script>
<script src="../assets/js/loader.js?v=<?= $v ?>"></script>
<script src="../assets/js/api.js?v=<?= $v ?>"></script>
<script src="../assets/js/ui.js?v=<?= $v ?>"></script>
<script src="../assets/js/charts.js?v=<?= $v ?>"></script>
<script src="../assets/js/navigation.js?v=<?= $v ?>"></script>
<script src="module.js?v=<?= $v ?>"></script>
<script src="receive-rms.js?v=<?= $v ?>"></script>
<script src="../assets/js/app.js?v=<?= $v ?>"></script>
</body>
</html>
