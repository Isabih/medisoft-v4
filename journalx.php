<?php require_once __DIR__ . '/config/user_privileges.php'; ms_require_page('cashier'); /* 9 Dec 2026: Settings -> User privileges */ ?>
<?php
/* =============================================================================
   journalx.php — Cashier reports shell (Medisoft UI template, v2026-09-26)
   -----------------------------------------------------------------------------
   Layout follows /template (NCD canonical look): topbar · navy sidebar ·
   page header · report panel. Each report is still its own page under
   journal/ and loads in the iframe — nothing about the reports changed.
   Styles/icons: assets/ui/ (private copy of the template kit).
   Previous version: journalx.php.2026-09-26.bak
   ============================================================================= */
session_start();

if (empty($_SESSION['name']) && empty($_SESSION['valid_user'])) {
    header('Location: login.php');
    exit;
}

$userName = (string)($_SESSION['name'] ?? $_SESSION['valid_user'] ?? '');
$userPost = (string)($_SESSION['post'] ?? 'Cashier');

// Facility name for the context chip (read-only; silently skipped on failure)
$facility = '';
try {
    include(__DIR__ . '/link.php');
    if (isset($link) && $link) {
        $res = mysqli_query($link, "SELECT hc FROM address WHERE address_id = 1 LIMIT 1");
        if ($res && ($row = mysqli_fetch_assoc($res))) {
            $facility = trim((string)$row['hc']);
        }
    }
} catch (Throwable $e) {
    $facility = '';
}

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$initials = '';
foreach (preg_split('/\s+/', trim($userName)) as $part) {
    if ($part !== '' && strlen($initials) < 2) $initials .= mb_strtoupper(mb_substr($part, 0, 1));
}
if ($initials === '') $initials = '--';

/* One definition of the report list: key => [section, label, icon, url, description] */
$reports = [
    'review'   => ['Overview',        'Review dashboard', 'dashboard', 'journal/review_dashboard.php',   'Collections, invoices and trends at a glance'],
    'global'   => ['Overview',        'Paid items',       'chart',     'journal/paid_item_report.php',   'Items paid over the selected period'],
    'irembo'   => ['Overview',        'Irembo',           'globe',     'journal/irembo_invoices.php',    'Invoices settled through Irembo'],
    'finder'   => ['Invoices & cash', 'Invoice finder',   'search',    'journal/invoice_finder.php',     'Look up an invoice by patient or number'],
    'souches'  => ['Invoices & cash', 'Souches',          'file',      'journal/souches_report.php',     'Receipt stubs issued by cashier'],
    'historic' => ['Invoices & cash', 'Historic',         'clock',     'journal/receipt_history.php',    'All receipts of a patient, printable on one page'],
    'debts'    => ['Invoices & cash', 'Debts',            'alert',     'journal/debts.php',              'Patients with outstanding balances'],
    'analysis' => ['Audit',           'Analysis',         'activity',  'journal/analysis_report.php',    'Items not yet paid on a day — the manquant (loss)'],
    'deleted'  => ['Audit',           'Deleted items',    'trash',     'journal/deleted_report.php',     'Invoice lines removed, with who and when'],
    'received' => ['Audit',           'Received clients', 'users',     'journal/receiveduser_report.php','Clients received per user'],
    'hmisfin'  => ['Audit',           'HMIS Finances',    'file',      'journal/hmis_finance.php',       'HMIS form XXIV. Finances, from the billed lines of the period'],
];
$v = '20261011a';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cashier Reports · Medisoft</title>
<link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon">
<link rel="stylesheet" href="assets/ui/css/variables.css?v=<?= $v ?>">
<link rel="stylesheet" href="assets/ui/css/base.css?v=<?= $v ?>">
<link rel="stylesheet" href="assets/ui/css/layout.css?v=<?= $v ?>">
<link rel="stylesheet" href="assets/ui/css/components.css?v=<?= $v ?>">
<link rel="stylesheet" href="assets/ui/css/print.css?v=<?= $v ?>" media="print">
<style>
  /* ---- journalx page layer (tokens only) ---- */
  body { overflow-x: hidden; }
  .logo img { height: 34px; border-radius: var(--r-sm); }
  .topbar .top-links { display: flex; gap: 6px; }
  .topbar .top-links .icon-btn { width: 36px; height: 36px; text-decoration: none; }
  .topbar .top-links .icon-btn .h-icon { width: 18px; height: 18px; }
  .user-chip a.name { color: var(--text); }
  .user-chip .logout { margin-left: 6px; }

  .topbar .top-links { align-items: center; }
  .topbar .top-links .btn.small { height: 36px; text-decoration: none; }
  .sidebar a.nav-item { text-decoration: none; }
  @media (min-width: 901px) { .sidebar { position: sticky; top: var(--topbar-h); height: calc(100vh - var(--topbar-h)); overflow-y: auto; } }
  .sidebar-foot .facility { display: block; margin-top: 2px; }

  .content { display: flex; flex-direction: column; }
  .page-title .eyebrow { font-size: var(--fs-sm); text-transform: uppercase; letter-spacing: 1px; color: var(--muted); font-weight: 600; margin-bottom: 2px; }

  .report-panel { position: relative; flex: 1; display: flex; flex-direction: column; overflow: hidden; }
  .report-frame { display: block; width: 100%; border: 0; min-height: calc(100vh - var(--topbar-h) - 150px); background: var(--surface); border-radius: 0 0 var(--r-lg) var(--r-lg); }
  .report-panel .panel-header .crumb-sub { font-size: 12px; color: var(--muted); }

  /* Loading veil over the frame */
  .frame-veil { position: absolute; inset: 49px 0 0 0; background: rgba(255,255,255,.75); display: none; align-items: flex-start; justify-content: center; padding-top: 90px; z-index: 2; }
  .frame-veil.on { display: flex; }
  .frame-veil .spin { width: 28px; height: 28px; border-radius: 50%; border: 3px solid var(--primary-light); border-top-color: var(--primary); animation: spin .7s linear infinite; }
  .frame-veil .lbl { margin-left: 12px; color: var(--muted); font-size: var(--fs-base); align-self: center; margin-top: -90px; }

  /* Session-expired / error state */
  .frame-state { display: none; }
  .frame-state.on { display: flex; }

  /* Mobile: sidebar slides over, scrim closes it */
  .scrim { display: none; }
  @media (max-width: 900px) {
    body.sidebar-open .scrim { display: block; position: fixed; inset: var(--topbar-h) 0 0 0; background: rgba(0,0,0,.3); z-index: 55; }
    .topbar .ctx-chip, .user-chip .txt, .topbar .crumbs, .topbar .logo-divider, .topbar .top-links .btn.small { display: none; }
    .page-actions .btn .lbl { display: none; }
  }
  @media print {
    .report-panel .panel-header { display: none; }
  }
</style>
<?php require_once __DIR__ . '/lang/i18n_tag.php'; ?>
</head>
<body>

<!-- ===== Topbar ===== -->
<header class="topbar">
  <button class="icon-btn ghost no-print" id="toggleSidebar" aria-label="Toggle menu" title="Menu"><span class="h-icon" data-icon="menu"></span></button>
  <a class="logo" href="homex.php" title="Medisoft home">
    <img src="img/medisoft.jpeg" alt="Medisoft - Advanced EMR by Dynasoft" data-fallback="text">
    <div class="logo-fallback hidden">Medisoft <span class="logo-fallback-tagline">ADVANCED EMR</span></div>
  </a>
  <div class="logo-divider"></div>
  <div class="crumbs">Cashier<span class="sep">—</span><strong id="crumbPage">Reports</strong></div>
  <div class="spacer"></div>
  <?php if ($facility !== ''): ?>
  <span class="ctx-chip"><span class="h-icon" data-icon="home"></span><span><?= e($facility) ?></span></span>
  <?php endif; ?>
  <nav class="top-links" aria-label="Medisoft">
    <a class="btn small" href="kwivuza.php" target="_blank" rel="noopener" title="Kwivuza (opens in a new tab)">Kwivuza</a>
    <a class="icon-btn" href="homex.php" title="Home" aria-label="Home"><span class="h-icon" data-icon="home"></span></a>
    <a class="icon-btn" href="applicationsx.php" title="Applications" aria-label="Applications"><span class="h-icon" data-icon="dashboard"></span></a>
  </nav>
  <div class="user-chip">
    <div class="avatar"><?= e($initials) ?></div>
    <div class="txt">
      <a class="name" href="userprofile.php?user=<?= urlencode($userName) ?>"><?= e(mb_substr($userName, 0, 28)) ?></a>
      <div class="role"><?= e($userPost) ?></div>
    </div>
    <a class="btn btn-primary small logout" href="logout.php" title="Sign out"><span class="h-icon" data-icon="logout"></span></a>
  </div>
</header>

<div class="shell">
  <!-- ===== Sidebar ===== -->
  <aside class="sidebar" id="sidebar" aria-label="Report categories">
    <?php
    $section = null;
    foreach ($reports as $key => $r) {
        if ($r[0] !== $section) {
            $section = $r[0];
            echo '<div class="nav-section">' . e($section) . "</div>\n";
        }
        printf(
            '<a class="nav-item" href="#%1$s" data-report="%1$s" data-url="%2$s" data-desc="%3$s"><span class="nav-icon" data-icon="%4$s"></span><span class="nav-label">%5$s</span></a>' . "\n",
            e($key), e($r[3]), e($r[4]), e($r[2]), e($r[1])
        );
    }
    ?>
    <div class="sidebar-foot"><b>Medisoft</b> · Cashier reports<?php if ($facility !== ''): ?><span class="facility"><?= e($facility) ?></span><?php endif; ?></div>
  </aside>
  <div class="scrim" id="scrim"></div>

  <!-- ===== Content ===== -->
  <main class="content">
    <div class="page-header">
      <div class="page-title">
        <div class="eyebrow" id="reportSection">Overview</div>
        <h1 id="reportTitle">Review dashboard</h1>
        <p id="reportDesc">Collections, invoices and trends at a glance</p>
      </div>
      <div class="page-actions no-print">
        <button class="btn" id="btnReload" title="Reload this report"><span class="h-icon" data-icon="refresh"></span><span class="lbl">Refresh</span></button>
        <a class="btn" id="btnNewTab" href="#" target="_blank" rel="noopener" title="Open this report in a new tab"><span class="h-icon" data-icon="external"></span><span class="lbl">New tab</span></a>
        <button class="btn btn-primary" id="btnPrint" title="Print this report"><span class="h-icon" data-icon="print"></span><span class="lbl">Print</span></button>
      </div>
    </div>

    <section class="panel report-panel">
      <div class="panel-header no-print">
        <span class="h-icon" id="panelIcon" data-icon="dashboard" style="color:var(--primary)"></span>
        <h2 id="panelTitle">Review dashboard</h2>
        <span class="crumb-sub ml-auto" id="loadedAt"></span>
      </div>
      <div class="frame-veil" id="frameVeil" role="status" aria-live="polite"><div class="spin"></div><div class="lbl" id="veilLabel">Loading…</div></div>
      <div class="empty-state frame-state" id="frameState">
        <span class="h-icon" data-icon="lock"></span>
        <h4>Your session has ended</h4>
        <p>Sign in again to keep working. Reports you open afterwards will load normally.</p>
        <a class="btn btn-primary mt-2" href="login.php">Sign in</a>
      </div>
      <iframe id="reportFrame" class="report-frame" title="Report" src="about:blank"></iframe>
    </section>
  </main>
</div>

<script src="assets/ui/js/icons.js?v=<?= $v ?>"></script>
<script>
(function () {
  'use strict';
  var items  = Array.prototype.slice.call(document.querySelectorAll('.sidebar .nav-item[data-report]'));
  var frame  = document.getElementById('reportFrame');
  var veil   = document.getElementById('frameVeil');
  var state  = document.getElementById('frameState');
  var $ = function (id) { return document.getElementById(id); };
  var NS = 'live:'; // localStorage namespace of the live Medisoft copy (this page is always served by Medisoft PHP)
  var STORE = NS + 'journalx-last', COLLAPSE = NS + 'journalx-collapsed';
  var current = null, ro = null, veilTimer = null;

  function store(k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
  function recall(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }

  function sectionOf(el) {
    var n = el.previousElementSibling;
    while (n && !n.classList.contains('nav-section')) n = n.previousElementSibling;
    return n ? n.textContent : '';
  }

  function show(key, force) {
    var el = items.filter(function (i) { return i.dataset.report === key; })[0] || items[0];
    if (!el) return;
    key = el.dataset.report;
    if (key === current && !force) return;
    current = key;

    items.forEach(function (i) {
      var on = i === el;
      i.classList.toggle('active', on);
      if (on) i.setAttribute('aria-current', 'page'); else i.removeAttribute('aria-current');
    });
    var label = el.querySelector('.nav-label').textContent;
    $('crumbPage').textContent   = label;
    $('reportTitle').textContent = label;
    $('panelTitle').textContent  = label;
    $('reportDesc').textContent  = el.dataset.desc || '';
    $('reportSection').textContent = sectionOf(el);
    $('btnNewTab').href = el.dataset.url;
    var pi = $('panelIcon'); pi.dataset.icon = el.querySelector('.nav-icon').dataset.icon; pi.removeAttribute('data-hydrated'); Icons.hydrate(pi.parentNode);
    document.title = label + ' · Cashier Reports · Medisoft';

    load(el.dataset.url, label);
    store(STORE, key);
    try { history.replaceState(null, '', '#' + key); } catch (e) {}
    document.body.classList.remove('sidebar-open');
  }

  function load(url, label) {
    state.classList.remove('on'); frame.style.display = '';
    $('veilLabel').textContent = 'Loading ' + label + '…';
    clearTimeout(veilTimer);
    veilTimer = setTimeout(function () { veil.classList.add('on'); }, 120); // no flash on fast loads
    frame.style.height = '';
    frame.src = url;
  }

  frame.addEventListener('load', function () {
    clearTimeout(veilTimer); veil.classList.remove('on');
    if (frame.src === 'about:blank' || frame.getAttribute('src') === 'about:blank') return;
    var doc;
    try { doc = frame.contentDocument; } catch (e) { doc = null; }
    // Session expired inside the report → show a clear sign-in state instead of a login form squeezed into the panel
    try {
      if (doc && /\/login\.php$/i.test(frame.contentWindow.location.pathname)) {
        frame.style.display = 'none'; state.classList.add('on'); return;
      }
    } catch (e) {}
    var d = new Date();
    $('loadedAt').textContent = 'Loaded ' + ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2);
    // Grow the frame to its content so the page scrolls once, not twice
    if (ro) { ro.disconnect(); ro = null; }
    if (doc && doc.body && 'ResizeObserver' in window) {
      var fit = function () {
        var h = Math.max(doc.documentElement.scrollHeight, doc.body.scrollHeight);
        if (h) frame.style.height = (h + 4) + 'px';
      };
      ro = new ResizeObserver(fit); ro.observe(doc.body); fit();
    }
  });

  items.forEach(function (el) {
    el.addEventListener('click', function (e) { e.preventDefault(); show(el.dataset.report); });
  });
  window.addEventListener('hashchange', function () { show(location.hash.slice(1)); });

  $('btnReload').addEventListener('click', function () { if (current) show(current, true); });
  $('btnPrint').addEventListener('click', function () {
    try { frame.contentWindow.focus(); frame.contentWindow.print(); } catch (e) { window.print(); }
  });

  $('toggleSidebar').addEventListener('click', function () {
    if (window.matchMedia('(max-width: 900px)').matches) document.body.classList.toggle('sidebar-open');
    else { document.body.classList.toggle('sidebar-collapsed'); store(COLLAPSE, document.body.classList.contains('sidebar-collapsed') ? '1' : '0'); }
  });
  $('scrim').addEventListener('click', function () { document.body.classList.remove('sidebar-open'); });
  if (recall(COLLAPSE) === '1') document.body.classList.add('sidebar-collapsed');

  document.querySelectorAll('img[data-fallback="text"]').forEach(function (img) {
    img.addEventListener('error', function () { img.style.display = 'none'; var n = img.nextElementSibling; if (n) n.classList.remove('hidden'); });
  });

  // Start: #hash → last opened → first report
  show(location.hash.slice(1) || recall(STORE) || 'review');
})();
</script>
</body>
</html>
