<?php require_once __DIR__ . '/../config/user_privileges.php'; ms_require_page('invoices'); /* 9 Dec 2026: Settings -> User privileges */ ?>
<?php
require __DIR__ . '/sections/auth.php';
/* ---------------------------------------------------------------------------
   Insurance dashboard - UI redesign on the Medisoft template kit.
   Back-end wiring is unchanged: same API endpoint (app/api/invoice/
   factures-data.php) for the overview, same factures.php for the invoices tab.
   --------------------------------------------------------------------------- */
$serverName = $_SERVER['SERVER_NAME'] ?? 'localhost';
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';

$apiBaseUrl = $isHttps . '://' . $serverName;
require_once __DIR__ . '/../config/app_paths.php';
$apiRoot = app_url('app/api/');
$facturesBase = $apiRoot . 'invoice/';
$invoicereporturl = $facturesBase . 'factures-data.php';

require_once __DIR__ . '/sections/reports_shell.php';

reports_shell_head([
    'title'    => 'Insurance billing',
    'crumb'    => 'Insurance dashboard',
    'subtitle' => 'What the facility billed each month, and to which insurer.',
    'active'   => 'dashboard',
    'actions'  => '<button class="btn" type="button" data-action="print"><span class="h-icon" data-icon="print"></span> Print</button>'
                . '<button class="btn" type="button" id="exportCsv" disabled><span class="h-icon" data-icon="download"></span> Export CSV</button>',
    'head'     => '<script>window.INVOICE_REPORT_URL = ' . json_encode($invoicereporturl) . ';</script>',
]);
?>
      <div class="print-header print-only">
        <h1>Insurance billing</h1>
        <div class="meta"><span id="printScope">-</span><br>Printed <?= date('d M Y H:i') ?><?= !empty($_SESSION['name']) ? ' by ' . rep_h($_SESSION['name']) : '' ?></div>
      </div>

      <!-- Page tabs -->
      <nav class="subnav" role="tablist" id="repTabs">
        <button type="button" class="active" data-tab="overview" role="tab" aria-selected="true">Overview</button>
        <button type="button" data-tab="invoices" role="tab" aria-selected="false">Invoices by month</button>
      </nav>

      <!-- ================= Overview ================= -->
      <div class="rep-pane" id="tab-overview">

        <div class="rep-filters no-print">
          <div class="seg-tabs" data-tabs="range" id="rangeTabs">
            <div class="seg-tab active" data-value="12m">Last 12 months</div>
            <div class="seg-tab" data-value="ytd">This year</div>
            <div class="seg-tab" data-value="all">All time</div>
          </div>
          <div class="filter-wrap">
            <button class="filter-chip" type="button" data-dropdown="#insurerDropdown" aria-haspopup="true" aria-expanded="false">
              Insurer: <span class="chip-value">All</span> <span class="h-icon" data-icon="chevron-down"></span>
            </button>
            <div class="dropdown left" id="insurerDropdown">
              <div class="dropdown-header">Show one insurer</div>
              <div class="dropdown-item selected" data-val="All" data-chip="All"><span class="lead">All insurers</span></div>
            </div>
          </div>
          <span class="rep-scope muted small" id="scopeLabel"></span>
        </div>

        <div id="errorBox" class="alert-box danger hidden" role="alert">
          <span class="h-icon" data-icon="alert"></span>
          <div><b>Could not load the dashboard</b><span id="errorText">-</span></div>
          <button class="btn small" type="button" id="retryBtn" style="margin-left:auto">Retry</button>
        </div>

        <div id="dqBox" class="alert-box warn hidden" role="status"></div>

        <!-- KPIs -->
        <div class="kpi-grid cols-4" id="kpis">
          <div class="kpi-card"><div class="skel line" style="width:50%"></div><div class="skel line" style="height:24px;width:70%"></div><div class="skel line" style="width:40%"></div></div>
          <div class="kpi-card"><div class="skel line" style="width:50%"></div><div class="skel line" style="height:24px;width:70%"></div><div class="skel line" style="width:40%"></div></div>
          <div class="kpi-card"><div class="skel line" style="width:50%"></div><div class="skel line" style="height:24px;width:70%"></div><div class="skel line" style="width:40%"></div></div>
          <div class="kpi-card"><div class="skel line" style="width:50%"></div><div class="skel line" style="height:24px;width:70%"></div><div class="skel line" style="width:40%"></div></div>
        </div>

        <!-- Charts -->
        <div class="dash-grid-2">
          <div class="dash-card">
            <div class="dash-card-head">
              <div><h3>Billed per month</h3><p id="trendSub">RWF, gross order value</p></div>
              <div class="legend" id="trendLegend"></div>
            </div>
            <div id="chartTrend" class="rep-chart"><div class="skel" style="height:220px"></div></div>
          </div>
          <div class="dash-card">
            <div class="dash-card-head">
              <div><h3>By insurer</h3><p>Share of the period. Click an insurer to focus on it.</p></div>
            </div>
            <div id="insurerBars" class="rep-bars"><div class="skel line"></div><div class="skel line"></div><div class="skel line"></div></div>
          </div>
        </div>

        <!-- Insurer table -->
        <div class="panel">
          <div class="panel-header">
            <h2>Insurers</h2>
            <span class="sub" id="tableSub">-</span>
          </div>
          <div class="table-wrap">
            <table class="tbl rep-table" id="insurerTable">
              <thead>
                <tr>
                  <th>Insurer</th>
                  <th class="num" id="thLatest">Latest month</th>
                  <th class="num" id="thPrev">Previous</th>
                  <th class="num" id="thChange">Change</th>
                  <th class="num">Period total</th>
                  <th class="num">Share</th>
                  <th class="no-print">Trend</th>
                </tr>
              </thead>
              <tbody><tr><td colspan="7"><div class="skel line"></div><div class="skel line"></div></td></tr></tbody>
              <tfoot></tfoot>
            </table>
          </div>
        </div>
      </div>

      <!-- ================= Invoices by month ================= -->
      <div class="rep-pane hidden" id="tab-invoices">
        <div id="invoicesContent">
          <div class="panel"><div class="empty-state"><div class="skel line" style="width:260px"></div><p>Loading invoices...</p></div></div>
        </div>
      </div>

<?php reports_shell_foot([
    'scripts' => '<script src="assets/js/charts.js?v=' . reports_shell_ver() . '"></script>'
               . '<script src="assets/js/dashboard.js?v=' . reports_shell_ver() . '"></script>',
]); ?>
