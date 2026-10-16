<?php
/* =============================================================================
   pricingx.php — Global tarification (Medisoft UI template, v2026-09-26)
   -----------------------------------------------------------------------------
   One page for the three price lists: Medicines · Consumables · Medical acts.
   Compact list; prices are changed in place (click a price, Enter to save).
   Layout follows /template (NCD canonical look): topbar · navy sidebar ·
   page header · list panel. Styles/icons: assets/ui/ (private copy of the kit).

   BACKEND: add / price change / delete are POSTed with the exact same field
   names to the existing endpoints (2026-10-11: their DELETE branch now only
   accepts admin / accountant / titulaire). Renaming (small pencil beside the name) goes to pricing-rename.php, the
   Insured Yes/No change (small pencil beside it) to pricing-insured.php.
   Existing endpoints:
       medicines   → tarifxy.php      (description, insured, unit_price, code, type | tarif, pid | mid)
       consumables → tarif-consox.php (item, medical, insured, unityp | tarif, pid | mid)
       acts        → tarif-actsx.php  (act, cat, insured, ta..te | tta, tb..te, pid | mid)
   This file only READS (?json=med|conso|act) to draw the lists.
   Admin reset tools load their existing pages (corrections/…) in a panel.

   Previous version: pricingx.php.2026-09-26.bak (the old page and
   tabs-tarifx.php are left in place).
   ============================================================================= */
session_start();

$signedIn = !empty($_SESSION['valid_user']) || !empty($_SESSION['name']);

/* ---------- Read-only JSON feed for the lists ---------- */
if (isset($_GET['json'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    if (!$signedIn) { http_response_code(401); echo json_encode(['error' => 'session']); exit; }

    include(__DIR__ . '/link.php');
    $today = date('Y-m-d');
    $out = [];
    $kind = (string)$_GET['json'];

    if ($kind === 'med') {
        $res = mysqli_query($link, "SELECT prod_id, description, insured, unit_price, date FROM products ORDER BY description ASC");
        while ($res && ($r = mysqli_fetch_assoc($res))) {
            $pv = (float)$r['unit_price'];
            $out[] = [
                'id'    => (int)$r['prod_id'],
                'name'  => (string)$r['description'],
                'ins'   => ((string)$r['insured'] === '1') ? 1 : 0,
                'sell'  => $pv,
                'buy'   => round($pv / 1.2, 2),          // selling = buying × 1.2 (tarifxy.php)
                'today' => ((string)$r['date'] === $today) ? 1 : 0,
                'date'  => (string)$r['date'],
            ];
        }
    } elseif ($kind === 'conso') {
        $res = mysqli_query($link, "SELECT id, name_consommable, type, insured, unit_price, date FROM consommables ORDER BY name_consommable ASC");
        while ($res && ($r = mysqli_fetch_assoc($res))) {
            $out[] = [
                'id'    => (int)$r['id'],
                'name'  => (string)$r['name_consommable'],
                'type'  => (string)$r['type'],
                'ins'   => ((string)$r['insured'] === '1') ? 1 : 0,
                'price' => (float)$r['unit_price'],
                'today' => ((string)$r['date'] === $today) ? 1 : 0,
                'date'  => (string)$r['date'],
            ];
        }
    } elseif ($kind === 'act') {
        $res = mysqli_query($link, "SELECT act_id, act, type, insured, ta, tb, tc, td, te, date FROM acts ORDER BY act ASC");
        while ($res && ($r = mysqli_fetch_assoc($res))) {
            $out[] = [
                'id'    => (int)$r['act_id'],
                'name'  => (string)$r['act'],
                'type'  => (string)$r['type'],
                'ins'   => ((string)$r['insured'] === '1') ? 1 : 0,
                'ta' => (float)$r['ta'], 'tb' => (float)$r['tb'], 'tc' => (float)$r['tc'],
                'td' => (float)$r['td'], 'te' => (float)$r['te'],
                'today' => ((string)$r['date'] === $today) ? 1 : 0,
                'date'  => (string)$r['date'],
            ];
        }
    } else {
        http_response_code(400); echo json_encode(['error' => 'kind']); exit;
    }
    echo json_encode(['rows' => $out], JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (!$signedIn) {
    header('Location: login.php');
    exit;
}

/* Same idle rule as the old page chain (tabs-tarifx.php) */
$idletime = 900;
if (isset($_SESSION['timeout']) && (time() - $_SESSION['timeout']) > $idletime) {
    header('Location: logout.php');
    exit;
}
$_SESSION['timeout'] = time();

$userName = (string)($_SESSION['name'] ?? $_SESSION['valid_user'] ?? '');
$userPost = (string)($_SESSION['post'] ?? '');
$isAdmin  = ($userPost === 'admin');
/* Who may delete price-list items (button hidden for others; the endpoints also refuse) */
$canDelete = in_array(strtolower(trim($userPost)), ['admin', 'accountant', 'titulaire'], true);

$facility = '';
try {
    include(__DIR__ . '/link.php');
    if (isset($link) && $link) {
        $res = mysqli_query($link, "SELECT hc FROM address WHERE address_id = 1 LIMIT 1");
        if ($res && ($row = mysqli_fetch_assoc($res))) $facility = trim((string)$row['hc']);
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

$v = '20261011a';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pricing · Medisoft</title>
<link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon">
<?php foreach (['variables', 'base', 'layout', 'components', 'forms', 'modals'] as $c): ?>
<link rel="stylesheet" href="assets/ui/css/<?= $c ?>.css?v=<?= $v ?>">
<?php endforeach; ?>
<link rel="stylesheet" href="assets/ui/css/print.css?v=<?= $v ?>" media="print">
<style>
  /* ---- pricingx page layer (tokens only) ---- */
  body { overflow-x: hidden; }
  .logo img { height: 34px; border-radius: var(--r-sm); }
  .topbar .top-links { display: flex; gap: 6px; align-items: center; }
  .topbar .top-links .icon-btn { width: 36px; height: 36px; text-decoration: none; }
  .topbar .top-links .icon-btn .h-icon { width: 18px; height: 18px; }
  .topbar .top-links .btn.small { height: 36px; text-decoration: none; }
  .user-chip a.name { color: var(--text); }
  .user-chip .logout { margin-left: 6px; }
  .sidebar a.nav-item { text-decoration: none; }
  .sidebar .nav-item { padding-top: 8px; padding-bottom: 8px; }
  @media (min-width: 901px) { .sidebar { position: sticky; top: var(--topbar-h); height: calc(100vh - var(--topbar-h)); overflow-y: auto; } }
  .sidebar-foot .facility { display: block; margin-top: 2px; }

  /* One panel that fills the screen; only the table scrolls */
  .content { padding: 12px 16px; display: flex; flex-direction: column; }
  .pz { display: flex; flex-direction: column; min-height: 0; }
  .pz { width: fit-content; max-width: 100%; min-width: min(100%, 760px); }

  /* Head bar: title · search · filters · actions — one line on wide screens */
  .pz-bar { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; padding: 6px 8px; border-bottom: 1px solid var(--border); }
  .pz-title { display: flex; align-items: center; gap: 8px; margin-right: 4px; min-width: 0; }
  .pz-title .t-ico { width: 30px; height: 30px; border-radius: var(--r-md); background: var(--primary-light); color: var(--primary); display: grid; place-items: center; flex-shrink: 0; }
  .pz-title .t-ico .h-icon { width: 16px; height: 16px; }
  .pz-title h1 { font-size: 15px; font-weight: 700; line-height: 1.15; white-space: nowrap; }
  .pz-title .rule { display: none; }
  .pz-bar .search { flex: 0 0 210px; max-width: 210px; padding: 5px 9px; }
  .pz-bar .status-tab { padding: 4px 10px; font-size: 12px; }
  .pz-bar .grow { flex: 1; }
  .pz-bar .btn { padding: 6px 11px; font-size: 12px; }
  .search kbd { font: 600 10px var(--mono); color: var(--muted-2); border: 1px solid var(--border); border-radius: 4px; padding: 0 5px; background: var(--surface); }
  .search.has-value kbd { display: none; }
  .tb-select { border: 1px solid var(--border); border-radius: var(--r-md); padding: 5px 26px 5px 9px; font-size: 12px; background: var(--surface) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%236B7280' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M6 9.5 12 15l6-5.5'/%3E%3C/svg%3E") no-repeat right 7px center / 12px; appearance: none; -webkit-appearance: none; color: var(--text); }
  .tb-select.is-set { background-color: var(--primary-light); border-color: var(--primary-light); color: var(--primary-dark); font-weight: 600; }

  /* Table: dense, sticky header, single-line rows */
  .pz-scroll { overflow-x: auto; }
  .pz .tbl { width: 100%; }
  .pz .tbl thead th { position: sticky; top: 0; z-index: 2; padding: 7px 10px; font-size: 10.5px; box-shadow: inset 0 -1px 0 var(--border); border-bottom: 0; }
  .pz .tbl tbody td { padding: 4px 10px; font-size: 12.5px; height: 30px; line-height: 1.2; }
  .pz .tbl th.num, .pz .tbl td.num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
  .tbl td.idx, .tbl th.idx { width: 42px; color: var(--muted-2); font-variant-numeric: tabular-nums; }
  .tbl td.name { color: var(--text); font-weight: 600; white-space: nowrap; min-width: 280px; }
  .tbl td.name .nm { display: inline-block; max-width: 420px; overflow: hidden; text-overflow: ellipsis; vertical-align: bottom; }
  .tbl td.name .cat { font-weight: 500; font-size: 10.5px; color: var(--muted); background: var(--gray-bg); border-radius: 4px; padding: 1px 6px; margin-left: 6px; vertical-align: 1px; }
  .tbl td.name .new { display: inline-block; width: 7px; height: 7px; border-radius: 50%; background: var(--success); margin-right: 7px; vertical-align: 1px; }
  .tbl td.sell { font-weight: 700; }
  .tbl td.soft { color: var(--muted); }
  .tbl .zero { color: var(--muted-2); }
  .tbl mark { background: #FFF3C4; color: inherit; padding: 0 1px; border-radius: 2px; }
  .ins { font-size: 11px; font-weight: 600; }
  .ins.y { color: var(--success); } .ins.n { color: var(--muted-2); }
  .ins.y::before { content: ''; display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: currentColor; margin-right: 5px; vertical-align: 1px; }
  .tbl tbody tr:hover { background: #F4F8FE; }

  /* Editable price cells */
  .tbl td.ed { cursor: text; position: relative; }
  .tbl tbody tr:hover td.ed:not(.editing) { box-shadow: inset 0 -1px 0 var(--primary); }
  .tbl td.ed.editing { padding: 3px 6px; }
  .cell-in { width: 92px; height: 26px; border: 1px solid var(--primary); border-radius: var(--r-sm); padding: 2px 7px; font: inherit; font-variant-numeric: tabular-nums; text-align: right; outline: none; box-shadow: var(--focus-ring); background: #fff; }
  .tbl td.name.editing { padding: 3px 6px; }
  .tbl .nm-edit { display: inline-flex; align-items: center; justify-content: center; width: 20px; height: 20px; margin-left: 4px; padding: 0; border: 0; border-radius: var(--r-sm); background: transparent; color: var(--muted); cursor: pointer; vertical-align: -3px; opacity: .45; transition: opacity .12s, background .12s, color .12s; }
  .tbl .nm-edit .h-icon { width: 13px; height: 13px; display: inline-flex; }
  .tbl .nm-edit .h-icon svg { width: 13px; height: 13px; }
  .tbl tbody tr:hover .nm-edit, .tbl .nm-edit:focus-visible { opacity: 1; }
  .tbl .nm-edit:hover { background: var(--primary-light); color: var(--primary-dark); }
  .cell-in.cell-name { width: 100%; min-width: 260px; max-width: 460px; text-align: left; font-weight: 600; font-variant-numeric: normal; }
  .cell-in.cell-ins { width: auto; min-width: 74px; text-align: left; padding-right: 4px; }
  .tbl td.ins-td.editing { padding: 3px 6px; }
  .cell-in.dirty { background: var(--warning-bg); }
  .cell-in.bad { border-color: var(--danger); background: var(--danger-bg); }
  .tbl tr.row-edit { background: var(--primary-light) !important; }
  .tbl tr.row-edit td.sell { color: var(--primary-dark); }
  .tbl tr.saving { opacity: .55; pointer-events: none; }
  .tbl tr.flash td { animation: flash 1.4s ease-out; }
  @keyframes flash { from { background: var(--success-bg); } to { background: transparent; } }

  /* Row actions: visible on hover / keyboard focus / touch */
  .tbl td.acts { width: 72px; padding-top: 0; padding-bottom: 0; }
  .row-actions { gap: 4px; justify-content: flex-end; opacity: 0; transition: opacity .1s; }
  .tbl tbody tr:hover .row-actions, .tbl tbody tr:focus-within .row-actions, .tbl tr.row-edit .row-actions { opacity: 1; }
  @media (hover: none) { .row-actions { opacity: 1; } }
  .row-actions button { width: 26px; height: 26px; }
  .row-actions button .h-icon { width: 13px; height: 13px; }
  .row-actions button.del:hover { color: var(--danger); border-color: var(--danger); background: var(--danger-bg); }
  .row-actions button.ok { background: var(--primary); border-color: var(--primary); color: #fff; }
  .row-actions button.ok:hover { background: var(--primary-dark); color: #fff; }

  .skel-row td { padding: 10px; }
  .skel-row .bar { height: 9px; border-radius: 5px; background: linear-gradient(90deg, var(--gray-bg) 25%, #e9edf2 50%, var(--gray-bg) 75%); background-size: 200% 100%; animation: shimmer 1.2s infinite; }
  @keyframes shimmer { from { background-position: 200% 0; } to { background-position: -200% 0; } }

  /* Footer */
  .pz-foot { display: flex; align-items: center; gap: 12px; padding: 6px 10px; border-top: 1px solid var(--border); background: var(--surface-alt); font-size: 11.5px; color: var(--muted); flex-wrap: wrap; border-radius: 0 0 var(--r-lg) var(--r-lg); }
  .pz-foot .hint kbd { font: 600 10px var(--mono); border: 1px solid var(--border); border-radius: 4px; padding: 0 4px; background: #fff; color: var(--text); }
  .pz-foot .grow { flex: 1; }
  .pz-foot .pager button { min-width: 26px; height: 26px; font-size: 12px; }
  .pz-foot select { border: 1px solid var(--border); border-radius: var(--r-sm); padding: 2px 4px; font-size: 11.5px; background: #fff; }

  /* Add modal (compact) */
  .modal.md { max-width: 560px; }
  .modal-header { padding: 14px 18px; }
  .modal-header h2 { font-size: 16px; }
  .modal-content { padding: 16px 18px; }
  .modal-footer { padding: 10px 18px; }
  .modal .form-grid { gap: 10px; margin-bottom: 10px; }
  .modal .form-grid:last-child { margin-bottom: 0; }
  .field input, .field select { padding: 7px 10px; }
  .field input[type=number] { font-variant-numeric: tabular-nums; }
  .calc { margin-top: 10px; font-size: 12px; color: var(--muted); background: var(--surface-alt); border: 1px solid var(--border); border-radius: var(--r-md); padding: 8px 12px; display: flex; gap: 14px; flex-wrap: wrap; }
  .calc b { color: var(--text); font-variant-numeric: tabular-nums; }
  .calc .sell b { color: var(--primary-dark); font-size: 14px; }
  .seg-choice { display: inline-flex; border: 1px solid var(--border); border-radius: var(--r-sm); overflow: hidden; }
  .seg-choice label { padding: 7px 12px; font-size: 12px; cursor: pointer; border-left: 1px solid var(--border); text-transform: none; letter-spacing: 0; color: var(--text); font-weight: 500; margin: 0; }
  .seg-choice label:first-child { border-left: 0; }
  .seg-choice input { position: absolute; opacity: 0; pointer-events: none; }
  .seg-choice label:has(input:checked) { background: var(--primary-light); color: var(--primary-dark); font-weight: 600; }
  .seg-choice label:has(input:focus-visible) { box-shadow: inset var(--focus-ring); }
  .tariff-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 8px; }
  @media (max-width: 640px) { .tariff-grid { grid-template-columns: repeat(2, 1fr); } }

  /* Admin tool frame */
  .tool-frame { display: block; width: 100%; border: 0; flex: 1; min-height: 400px; border-radius: 0 0 var(--r-lg) var(--r-lg); background: var(--surface); }

  .scrim { display: none; }
  @media (max-width: 1180px) { .pz-title .rule, .pz-bar .btn .lbl.opt { display: none; } }
  @media (max-width: 900px) {
    body.sidebar-open .scrim { display: block; position: fixed; inset: var(--topbar-h) 0 0 0; background: rgba(0,0,0,.3); z-index: 55; }
    .topbar .ctx-chip, .user-chip .txt, .topbar .crumbs, .topbar .logo-divider, .topbar .top-links .btn.small { display: none; }
    .content { padding: 8px; }
    .pz-bar .search { max-width: none; flex: 1 1 100%; order: 5; }
    .tbl .hide-sm { display: none; }
    .pz-foot .hint { display: none; }
  }
  @media print {
    .pz { height: auto !important; }
    .pz-scroll { overflow: visible; }
    .pz-bar .search, .pz-bar .status-tabs, .pz-bar .tb-select, .pz-bar .btn, .pz-foot, .tbl td.acts, .tbl th.acts { display: none !important; }
    .pz .tbl thead th { position: static; }
  }
</style>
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
  <div class="crumbs">Pricing<span class="sep">—</span><strong id="crumbPage">Medicines</strong></div>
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
      <div class="role"><?= e($userPost !== '' ? $userPost : 'User') ?></div>
    </div>
    <a class="btn btn-primary small logout" href="logout.php" title="Sign out"><span class="h-icon" data-icon="logout"></span></a>
  </div>
</header>

<div class="shell">
  <!-- ===== Sidebar ===== -->
  <aside class="sidebar" id="sidebar" aria-label="Price lists">
    <div class="nav-section">Price lists</div>
    <a class="nav-item" href="#med"   data-view="med"><span class="nav-icon" data-icon="pill"></span><span class="nav-label">Medicines</span><span class="nav-count" id="cnt-med"></span></a>
    <a class="nav-item" href="#conso" data-view="conso"><span class="nav-icon" data-icon="stock"></span><span class="nav-label">Consumables</span><span class="nav-count" id="cnt-conso"></span></a>
    <a class="nav-item" href="#act"   data-view="act"><span class="nav-icon" data-icon="stethoscope"></span><span class="nav-label">Medical acts</span><span class="nav-count" id="cnt-act"></span></a>
    <?php if ($isAdmin): ?>
    <div class="nav-section">Admin tools</div>
    <a class="nav-item" href="#reset" data-view="reset" data-url="corrections/reset_tables.php"><span class="nav-icon" data-icon="refresh"></span><span class="nav-label">Reset medicines</span></a>
    <a class="nav-item" href="#reset_conso" data-view="reset_conso" data-url="corrections/reset_tables_conso.php"><span class="nav-icon" data-icon="refresh"></span><span class="nav-label">Reset consumables</span></a>
    <?php endif; ?>
    <div class="sidebar-foot"><b>Medisoft</b> · Global tarification<?php if ($facility !== ''): ?><span class="facility"><?= e($facility) ?></span><?php endif; ?></div>
  </aside>
  <div class="scrim" id="scrim"></div>

  <!-- ===== Content ===== -->
  <main class="content">

    <!-- Price list -->
    <section class="panel pz" id="listPanel">
      <div class="pz-bar">
        <div class="pz-title">
          <span class="t-ico"><span class="h-icon" id="tIco" data-icon="pill"></span></span>
          <div><h1 id="viewTitle">Medicines</h1><div class="rule" id="viewRule">Selling = buying + 20%</div></div>
        </div>
        <label class="search no-print" id="searchBox">
          <span class="h-icon" data-icon="search"></span>
          <input type="search" id="q" placeholder="Search…" autocomplete="off" aria-label="Search">
          <kbd title="Press / to search">/</kbd>
          <button type="button" class="clear" id="qClear" aria-label="Clear search">×</button>
        </label>
        <div class="status-tabs no-print" role="tablist" aria-label="Filter">
          <button class="status-tab active" data-f="all" role="tab">All <span class="pill-count" id="f-all">0</span></button>
          <button class="status-tab" data-f="ins" role="tab">Insured <span class="pill-count" id="f-ins">0</span></button>
          <button class="status-tab" data-f="noins" role="tab">Not insured <span class="pill-count" id="f-noins">0</span></button>
          <button class="status-tab" data-f="today" role="tab" title="Added or re-priced today">Today <span class="pill-count" id="f-today">0</span></button>
        </div>
        <select class="tb-select no-print" id="typeFilter" aria-label="Category" hidden></select>
        <span class="grow"></span>
        <button class="btn no-print" id="btnCsv" title="Download as CSV (current filters)"><span class="h-icon" data-icon="download"></span><span class="lbl opt">CSV</span></button>
        <button class="btn no-print" id="btnPrint" title="Print (current filters)"><span class="h-icon" data-icon="print"></span><span class="lbl opt">Print</span></button>
        <button class="btn btn-primary no-print" id="btnAdd" title="Add (N)"><span class="h-icon" data-icon="plus"></span><span class="lbl" id="btnAddLbl">Add</span></button>
      </div>

      <div class="pz-scroll" id="scroller">
        <table class="tbl" id="tbl">
          <thead id="thead"></thead>
          <tbody id="tbody"></tbody>
        </table>
      </div>

      <div class="pz-foot no-print">
        <span id="pageInfo"></span>
        <span class="hint">Click a price to change it, or the small pencil beside a name or Insured to change it · <kbd>Enter</kbd> save · <kbd>Esc</kbd> cancel</span>
        <span class="grow"></span>
        <div class="pager" id="pager"></div>
      </div>
    </section>

    <!-- Admin tool panel (existing reset pages, unchanged) -->
    <section class="panel pz" id="toolPanel" style="width:100%" hidden>
      <div class="pz-bar">
        <div class="pz-title">
          <span class="t-ico" style="background:var(--warning-bg);color:var(--warning)"><span class="h-icon" data-icon="alert"></span></span>
          <div><h1 id="toolTitle">Reset</h1><div class="rule">Admin only · rewrites the whole price table</div></div>
        </div>
      </div>
      <iframe id="toolFrame" class="tool-frame" title="Admin tool" src="about:blank"></iframe>
    </section>
  </main>
</div>

<!-- ===== Add modal ===== -->
<div class="modal-overlay" id="editModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="editTitle">
  <form class="modal md" id="editForm" novalidate>
    <div class="modal-header plain">
      <div class="hd-body"><h2 id="editTitle">Add medicine</h2></div>
      <button type="button" class="close-btn" data-close aria-label="Close"><span class="h-icon" data-icon="close"></span></button>
    </div>
    <div class="modal-body"><div class="modal-content" id="editBody"></div></div>
    <div class="modal-footer">
      <button type="button" class="btn" data-close>Cancel</button>
      <button type="submit" class="btn btn-primary" id="editSave"><span class="h-icon" data-icon="save"></span><span id="editSaveLbl">Add</span></button>
    </div>
  </form>
</div>

<!-- ===== Delete confirm ===== -->
<div class="modal-overlay" id="delModal" role="alertdialog" aria-modal="true" aria-hidden="true" aria-labelledby="delTitle">
  <div class="modal confirm danger">
    <div class="modal-content">
      <div class="c-ico"><span class="h-icon" data-icon="trash"></span></div>
      <div><h3 id="delTitle">Delete this item?</h3><p id="delText"></p></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn" data-close>Cancel</button>
      <button type="button" class="btn btn-danger" id="delGo"><span class="h-icon" data-icon="trash"></span>Delete</button>
    </div>
  </div>
</div>

<script src="assets/ui/js/icons.js?v=<?= $v ?>"></script>
<script src="assets/ui/js/rui.js?v=<?= $v ?>"></script>
<script>
(function () {
  'use strict';
  var CAN_DELETE = <?= $canDelete ? 'true' : 'false' ?>;
  var $ = function (id) { return document.getElementById(id); };
  var NS = 'live:'; // localStorage namespace of the live Medisoft copy (this page is always served by Medisoft PHP)
  var STORE = NS + 'pricingx-last', COLLAPSE = NS + 'pricingx-collapsed', PSIZE = NS + 'pricingx-psize2';
  function store(k, val) { try { localStorage.setItem(k, val); } catch (e) {} }
  function recall(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  var nf = new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 });
  function r2(n) { return Math.round((Number(n) || 0) * 100) / 100; }
  function money(n) { n = r2(n); return n === 0 ? '<span class="zero">0</span>' : nf.format(n); }
  function plain(n) { return nf.format(r2(n)); }
  function norm(s) { return String(s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }

  /* ---------- Catalogues ----------
     edit: keys that can be changed in place, and how a row turns into the POST the old endpoint expects */
  var ACT_CATS = ['laboratoire', 'soins', 'consultation', 'ambulance', 'hospitalisation', 'nfs'];
  var VIEWS = {
    med: {
      title: 'Medicines', noun: 'medicine', icon: 'pill', endpoint: 'tarifxy.php', rule: 'Selling = buying + 20% · you enter the buying price',
      cols: [
        { k: 'ins',  label: 'Insured', cls: 'hide-sm', w: 90 },
        { k: 'buy',  label: 'Buying',  cls: 'num ed', w: 110 },
        { k: 'margin', label: '+20%',  cls: 'num soft hide-sm', w: 90, get: function (r) { return r2(r.sell - r.buy); } },
        { k: 'sell', label: 'Selling', cls: 'num sell', w: 110 }
      ],
      edit: ['buy'],
      apply: function (r, v) { r.buy = v.buy; r.sell = r2(v.buy + (20 * v.buy) / 100); },
      body: function (r, v) { return { tarif: v.buy, pid: r.id }; },
      csv: [['Designation', 'name'], ['Insured', 'ins'], ['Buying price', 'buy'], ['Selling price', 'sell'], ['Last change', 'date']]
    },
    conso: {
      title: 'Consumables', noun: 'consumable', icon: 'stock', endpoint: 'tarif-consox.php', rule: 'Unit price per item',
      typeLabel: function (t) { var x = String(t || '').toLowerCase(); return /^non/.test(x) ? 'Non-medical' : (/^med/.test(x) ? 'Medical' : (t || '—')); },
      cols: [
        { k: 'type',  label: 'Type',    cls: 'hide-sm', w: 110 },
        { k: 'ins',   label: 'Insured', cls: 'hide-sm', w: 90 },
        { k: 'price', label: 'Unit price', cls: 'num sell ed', w: 120 }
      ],
      edit: ['price'],
      apply: function (r, v) { r.price = v.price; },
      body: function (r, v) { return { tarif: v.price, pid: r.id }; },
      csv: [['Designation', 'name'], ['Type', 'type'], ['Insured', 'ins'], ['Unit price', 'price'], ['Last change', 'date']]
    },
    act: {
      title: 'Medical acts', noun: 'act', icon: 'stethoscope', endpoint: 'tarif-actsx.php', rule: 'One tariff per payer',
      cols: [
        { k: 'ins', label: 'Insured', cls: 'hide-sm', w: 80 },
        { k: 'ta', label: 'MUSA', cls: 'num ed', w: 104 },
        { k: 'tb', label: 'RSSB', cls: 'num ed', w: 104 },
        { k: 'tc', label: 'MMI',  cls: 'num ed', w: 104 },
        { k: 'td', label: 'P. Insur.', cls: 'num ed', w: 104 },
        { k: 'te', label: 'Private', cls: 'num ed', w: 104 }
      ],
      edit: ['ta', 'tb', 'tc', 'td', 'te'],
      apply: function (r, v) { ['ta', 'tb', 'tc', 'td', 'te'].forEach(function (k) { r[k] = v[k]; }); },
      body: function (r, v) { return { tta: v.ta, tb: v.tb, tc: v.tc, td: v.td, te: v.te, pid: r.id }; },
      csv: [['Designation', 'name'], ['Category', 'type'], ['Insured', 'ins'], ['MUSA', 'ta'], ['RSSB', 'tb'], ['MMI', 'tc'], ['P. Insurance', 'td'], ['Private', 'te'], ['Last change', 'date']]
    }
  };

  /* ---------- State ---------- */
  var data = { med: null, conso: null, act: null };
  var st = { view: 'med', q: '', f: 'all', type: '', sort: 'name', dir: 1, page: 1, size: 15 };
  var edit = null;   // { id, tr }  — the row being edited in place

  /* ---------- Loading ---------- */
  function sessionEnded() {
    RUI.toast('Your session has ended', 'Sign in again to keep working.', { type: 'danger', ms: 12000 });
    setTimeout(function () { location.href = 'login.php'; }, 2500);
  }
  function load(kind, quiet) {
    return fetch('pricingx.php?json=' + kind + '&_=' + Date.now(), { credentials: 'same-origin' })
      .then(function (r) { if (r.status === 401) { sessionEnded(); throw new Error('session'); } return r.json(); })
      .then(function (j) {
        data[kind] = j.rows || [];
        var c = $('cnt-' + kind); if (c) c.textContent = data[kind].length;
        if (kind === st.view && !edit) render();
      })
      .catch(function (err) {
        if (err && err.message === 'session') return;
        if (!quiet) RUI.toast('Could not load ' + VIEWS[kind].title.toLowerCase(), 'Check the connection and reload.', { type: 'danger' });
        if (kind === st.view) { data[kind] = data[kind] || []; render(); }
      });
  }
  function post(endpoint, fields) {
    var body = new URLSearchParams();
    Object.keys(fields).forEach(function (k) { body.append(k, fields[k]); });
    return fetch(endpoint, { method: 'POST', credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' }, body: body })
      .then(function (r) {
        return r.text().then(function (t) {
          if (/(^|>)\s*Unauthorized\s*$/.test(t)) { sessionEnded(); throw new Error('session'); }
          if (/(^|>)\s*Forbidden\s*$/.test(t)) throw new Error('forbidden');
          if (!r.ok || /Error In The|Error:\s|Fatal error|mysqli_sql_exception/i.test(t)) throw new Error('server');
          return t;
        });
      });
  }

  /* ---------- Filter / sort ---------- */
  function typeKey(t) { var V = VIEWS[st.view]; return V && V.typeLabel ? V.typeLabel(t) : t; }
  function colOf(k) { return VIEWS[st.view].cols.filter(function (c) { return c.k === k; })[0]; }
  function valueOf(r, k) { var c = colOf(k); return c && c.get ? c.get(r) : r[k]; }
  function filtered(ignoreStatus) {
    var q = norm(st.q).trim(), terms = q ? q.split(/\s+/) : [];
    return (data[st.view] || []).filter(function (r) {
      if (terms.length) { var n = norm(r.name + ' ' + (r.type || '')); for (var i = 0; i < terms.length; i++) if (n.indexOf(terms[i]) < 0) return false; }
      if (st.type && typeKey(r.type) !== st.type) return false;
      if (ignoreStatus) return true;
      if (st.f === 'ins' && !r.ins) return false;
      if (st.f === 'noins' && r.ins) return false;
      if (st.f === 'today' && !r.today) return false;
      return true;
    });
  }
  function sorted(rows) {
    var k = st.sort, d = st.dir;
    return rows.slice().sort(function (a, b) {
      var x = valueOf(a, k), y = valueOf(b, k);
      if (typeof x === 'number' && typeof y === 'number') return (x - y) * d;
      return String(x).localeCompare(String(y), undefined, { sensitivity: 'base', numeric: true }) * d;
    });
  }
  function hl(text) {
    var t = esc(text), q = st.q.trim();
    if (!q) return t;
    q.split(/\s+/).forEach(function (w) {
      if (w) t = t.replace(new RegExp('(' + esc(w).replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'ig'), '<mark>$1</mark>');
    });
    return t;
  }

  /* ---------- Render ---------- */
  function th(k, label, cls, w) {
    var on = st.sort === k;
    return '<th class="sortable ' + cls + (on ? ' sorted' : '') + '" data-sort="' + k + '"' + (w ? ' style="min-width:' + w + 'px;width:' + w + 'px"' : '') +
      ' aria-sort="' + (on ? (st.dir > 0 ? 'ascending' : 'descending') : 'none') + '">' + esc(label) +
      '<span class="h-icon" data-icon="' + (on ? (st.dir > 0 ? 'chevron-up' : 'chevron-down') : 'sort') + '"></span></th>';
  }
  function renderHead() {
    var V = VIEWS[st.view];
    $('thead').innerHTML = '<tr><th class="idx hide-sm">#</th>' + th('name', 'Designation', '') +
      V.cols.map(function (c) { return th(c.k, c.label, c.cls.replace(/\b(sell|soft|ed)\b/g, ''), c.w); }).join('') +
      '<th class="acts no-print"></th></tr>';
  }
  function cellHtml(r, c) {
    var V = VIEWS[st.view], v = valueOf(r, c.k);
    if (c.k === 'ins') return '<td class="ins-td ' + c.cls + '" data-k="ins"><span class="ins ' + (r.ins ? 'y">Yes' : 'n">No') + '</span>' +
      '<button type="button" class="nm-edit ins-edit no-print" title="Change insured" aria-label="Change insured of ' + esc(r.name) + '"><span class="h-icon" data-icon="edit"></span></button></td>';
    if (c.k === 'type') return '<td class="' + c.cls + '"><span class="badge ' + (/^non/i.test(r.type || '') ? 'b-outline' : 'b-info') + '" style="padding:1px 8px">' + esc(V.typeLabel(r.type)) + '</span></td>';
    return '<td class="' + c.cls + '" data-k="' + c.k + '"' + (c.cls.indexOf('ed') > -1 ? ' title="Click to change"' : '') + '>' + money(v) + '</td>';
  }
  function rowHtml(r, n) {
    var V = VIEWS[st.view];
    return '<tr data-id="' + r.id + '"><td class="idx hide-sm">' + n + '</td>' +
      '<td class="name" title="' + esc(r.name) + '">' + (r.today ? '<span class="new" title="Changed today"></span>' : '') + '<span class="nm">' + hl(r.name) + '</span>' +
      '<button type="button" class="nm-edit no-print" title="Rename" aria-label="Rename ' + esc(r.name) + '"><span class="h-icon" data-icon="edit"></span></button>' +
      (st.view === 'act' && r.type ? '<span class="cat">' + esc(r.type) + '</span>' : '') + '</td>' +
      V.cols.map(function (c) { return cellHtml(r, c); }).join('') +
      '<td class="acts no-print"><div class="row-actions">' +
      '<button type="button" class="edit" title="Change price" aria-label="Change price of ' + esc(r.name) + '"><span class="h-icon" data-icon="edit"></span></button>' +
      (CAN_DELETE ? '<button type="button" class="del" title="Delete" aria-label="Delete ' + esc(r.name) + '"><span class="h-icon" data-icon="trash"></span></button>' : '') +
      '</div></td></tr>';
  }
  function render() {
    var V = VIEWS[st.view], span = V.cols.length + 3;
    edit = null;
    renderHead();
    var all = data[st.view];
    if (all === null) {
      var sk = '';
      for (var s = 0; s < 14; s++) sk += '<tr class="skel-row"><td colspan="' + span + '"><div class="bar" style="width:' + (35 + (s * 37) % 55) + '%"></div></td></tr>';
      $('tbody').innerHTML = sk; $('pager').innerHTML = ''; $('pageInfo').textContent = 'Loading…';
      Icons.hydrate($('thead')); return;
    }
    var base = filtered(true);
    $('f-all').textContent = base.length;
    $('f-ins').textContent = base.filter(function (r) { return r.ins; }).length;
    $('f-noins').textContent = base.filter(function (r) { return !r.ins; }).length;
    $('f-today').textContent = base.filter(function (r) { return r.today; }).length;

    var list = sorted(filtered(false)), total = list.length;
    var size = st.size || total || 1, pages = Math.max(1, Math.ceil(total / size));
    if (st.page > pages) st.page = pages;
    var from = (st.page - 1) * size, part = st.size ? list.slice(from, from + size) : list;

    if (!total) {
      var none = all.length === 0;
      $('tbody').innerHTML = '<tr><td colspan="' + span + '"><div class="table-empty"><span class="h-icon" data-icon="' + (none ? V.icon : 'search') + '"></span>' +
        (none ? '<b>No ' + esc(V.title.toLowerCase()) + ' yet</b><span>Use Add to create the first one.</span>'
              : '<b>Nothing matches</b><span>Try another spelling, or <a href="#" id="resetFilters">clear the filters</a>.</span>') + '</div></td></tr>';
      var rf = $('resetFilters'); if (rf) rf.addEventListener('click', function (e) { e.preventDefault(); resetFilters(); });
    } else {
      $('tbody').innerHTML = part.map(function (r, i) { return rowHtml(r, from + i + 1); }).join('');
    }
    $('pageInfo').textContent = total ? ((from + 1) + '–' + (from + part.length) + ' of ' + total + (total !== all.length ? ' (of ' + all.length + ')' : '')) : '0 items';
    renderPager(pages);
    Icons.hydrate($('thead')); Icons.hydrate($('tbody'));
  }
  function renderPager(pages) {
    var p = st.page, h = '', last = 0;
    if (pages <= 1) { $('pager').innerHTML = ''; return; }
    h += '<button data-p="' + (p - 1) + '"' + (p === 1 ? ' disabled' : '') + ' aria-label="Previous page">‹</button>';
    for (var n = 1; n <= pages; n++) {
      if (!(n === 1 || n === pages || Math.abs(n - p) <= 1)) continue;
      if (n - last > 1) h += '<button disabled>…</button>';
      h += '<button data-p="' + n + '"' + (n === p ? ' class="active" aria-current="page"' : '') + '>' + n + '</button>'; last = n;
    }
    h += '<button data-p="' + (p + 1) + '"' + (p === pages ? ' disabled' : '') + ' aria-label="Next page">›</button>';
    $('pager').innerHTML = h;
  }
  function resetFilters() {
    st.q = ''; $('q').value = ''; $('searchBox').classList.remove('has-value');
    st.f = 'all'; setTab(); st.type = ''; $('typeFilter').value = ''; $('typeFilter').classList.remove('is-set');
    st.page = 1; render();
  }
  function setTab() { document.querySelectorAll('.status-tab').forEach(function (t) { var on = t.dataset.f === st.f; t.classList.toggle('active', on); t.setAttribute('aria-selected', on); }); }
  function fillTypeFilter() {
    var sel = $('typeFilter'), V = VIEWS[st.view];
    if (!V || st.view === 'med') { sel.hidden = true; return; }
    sel.hidden = false;
    var types = st.view === 'conso' ? ['Medical', 'Non-medical'] : ACT_CATS.slice();
    (data[st.view] || []).forEach(function (r) { var k = typeKey(r.type); if (k && k !== '—' && types.indexOf(k) < 0) types.push(k); });
    sel.innerHTML = '<option value="">' + (st.view === 'conso' ? 'All types' : 'All categories') + '</option>' +
      types.map(function (t) { return '<option value="' + esc(t) + '">' + esc(t === 'nfs' ? 'NFS' : t) + '</option>'; }).join('');
    sel.value = st.type; sel.classList.toggle('is-set', !!st.type);
  }

  /* ---------- In-place price editing ----------
     One row at a time. Click a price (or the pencil, or double-click) → inputs appear in
     the editable cells. Enter / ✓ saves, Esc / ✕ cancels. Clicking elsewhere saves if changed. */
  function rowById(id) { return (data[st.view] || []).filter(function (r) { return String(r.id) === String(id); })[0]; }
  function startEdit(tr, focusKey) {
    // same row already open: just move focus, unless the wanted field (name vs prices) is not open yet
    if (edit && edit.tr === tr) {
      var f = tr.querySelector('.cell-in[data-k="' + (focusKey || '') + '"]');
      if (f) { f.focus(); if (f.select) f.select(); return; }
      if (focusKey) { if (!finishEdit(true)) return; tr = $('tbody').querySelector('tr[data-id="' + tr.dataset.id + '"]'); if (!tr) return; }
      else return;
    } else if (edit) { if (!finishEdit(true)) return; tr = $('tbody').querySelector('tr[data-id="' + tr.dataset.id + '"]'); if (!tr) return; }
    var V = VIEWS[st.view], r = rowById(tr.dataset.id); if (!r) return;
    var nameMode = focusKey === 'name';             // small pencil beside the name → rename only
    var insMode = focusKey === 'ins';               // small pencil beside Insured → Yes/No only
    edit = { id: r.id, tr: tr, mode: nameMode ? 'name' : (insMode ? 'ins' : 'price') };
    tr.classList.add('row-edit');
    if (insMode) {
      var itd = tr.querySelector('td[data-k="ins"]');
      if (itd) {
        itd.classList.add('editing');
        itd.innerHTML = '<select class="cell-in cell-ins" data-k="ins" data-orig="' + (r.ins ? '1' : '0') + '" aria-label="Insured"><option value="1"' + (r.ins ? ' selected' : '') + '>Yes</option><option value="0"' + (r.ins ? '' : ' selected') + '>No</option></select>';
      }
    } else if (nameMode) {
      var ntd = tr.querySelector('td.name');
      if (ntd) {
        ntd.classList.add('editing');
        ntd.innerHTML = '<input class="cell-in cell-name" type="text" maxlength="250" autocomplete="off" data-k="name" value="' + esc(r.name) + '" data-orig="' + esc(r.name) + '" aria-label="Name">';
      }
    } else {
      V.edit.forEach(function (k) {
        var td = tr.querySelector('td[data-k="' + k + '"]'); if (!td) return;
        td.classList.add('editing');
        td.innerHTML = '<input class="cell-in" type="number" min="0" step="any" inputmode="decimal" data-k="' + k + '" value="' + r2(r[k]) + '" data-orig="' + r2(r[k]) + '" aria-label="' + esc(colOf(k).label) + '">';
      });
    }
    tr.querySelector('.row-actions').innerHTML =
      '<button type="button" class="ok" title="Save (Enter)" aria-label="Save"><span class="h-icon" data-icon="check"></span></button>' +
      '<button type="button" class="cancel" title="Cancel (Esc)" aria-label="Cancel"><span class="h-icon" data-icon="close"></span></button>';
    Icons.hydrate(tr);
    var first = tr.querySelector('.cell-in[data-k="' + (nameMode ? 'name' : (insMode ? 'ins' : (focusKey || V.edit[0]))) + '"]') || tr.querySelector('.cell-in');
    first.focus(); if (first.select) first.select();
  }
  function readEdit() {
    var out = { vals: {}, changed: false, bad: null, name: null, nameChanged: false, ins: null, insChanged: false };
    edit.tr.querySelectorAll('.cell-in').forEach(function (inp) {
      if (inp.dataset.k === 'ins') { out.ins = inp.value; if (inp.value !== inp.dataset.orig) out.insChanged = true; return; }
      if (inp.dataset.k === 'name') {
        var nv = inp.value.trim(), nbad = nv === '';
        inp.classList.toggle('bad', nbad);
        if (nbad && !out.bad) out.bad = inp;
        out.name = nv; if (!nbad && nv !== inp.dataset.orig) out.nameChanged = true;
        return;
      }
      var s = inp.value.trim(), n = parseFloat(s), bad = s === '' || isNaN(n) || n < 0;
      inp.classList.toggle('bad', bad);
      if (bad && !out.bad) out.bad = inp;
      out.vals[inp.dataset.k] = bad ? 0 : n;
      if (!bad && n !== parseFloat(inp.dataset.orig)) out.changed = true;
    });
    return out;
  }
  function cancelEdit() {
    if (!edit) return;
    var id = edit.id, V = VIEWS[st.view], r = rowById(id), tr = edit.tr;
    edit = null;
    var n = tr.querySelector('.idx') ? tr.querySelector('.idx').textContent : '';
    var tmp = document.createElement('tbody'); tmp.innerHTML = rowHtml(r, n);
    var fresh = tmp.firstChild; tr.parentNode.replaceChild(fresh, tr); Icons.hydrate(fresh);
    return fresh;
  }
  // returns false when the row must stay open (invalid value)
  function finishEdit(auto) {
    if (!edit) return true;
    var got = readEdit();
    if (got.bad) {
      got.bad.focus(); got.bad.select();
      if (auto) { if (got.bad.dataset.k === 'name') RUI.toast('Name is required', 'Type a name, or press Esc to cancel.', { type: 'warning' }); else RUI.toast('Check the price', 'Enter 0 or more.', { type: 'warning' }); }
      return false;
    }
    if (!got.changed && !got.nameChanged && !got.insChanged) { cancelEdit(); return true; }
    var V = VIEWS[st.view], kind = st.view, r = rowById(edit.id), tr = edit.tr, before = JSON.parse(JSON.stringify(r));
    if (got.nameChanged && edit.dupFor !== norm(got.name).trim()) {
      var dupRow = (data[kind] || []).some(function (x) { return String(x.id) !== String(r.id) && norm(x.name).trim() === norm(got.name).trim(); });
      if (dupRow) {
        edit.dupFor = norm(got.name).trim();
        RUI.toast('Already in the list', '“' + got.name + '” exists. Press Enter again to use the name anyway.', { type: 'warning' });
        var nin = tr.querySelector('.cell-in[data-k="name"]'); if (nin) { nin.focus(); nin.select(); }
        return false;
      }
    }
    var jobs = [];
    if (got.changed) jobs.push(post(V.endpoint, V.body(r, got.vals)));
    if (got.nameChanged) jobs.push(post('pricing-rename.php', { kind: kind, id: r.id, name: got.name }));
    if (got.insChanged) jobs.push(post('pricing-insured.php', { kind: kind, id: r.id, insured: got.ins }));
    edit = null;
    if (got.changed) { V.apply(r, got.vals); r.today = 1; }   // optimistic
    if (got.nameChanged) r.name = got.name;
    if (got.insChanged) r.ins = got.ins === '1' ? 1 : 0;
    var n = tr.querySelector('.idx') ? tr.querySelector('.idx').textContent : '';
    var tmp = document.createElement('tbody'); tmp.innerHTML = rowHtml(r, n);
    var fresh = tmp.firstChild; fresh.classList.add('saving'); tr.parentNode.replaceChild(fresh, tr); Icons.hydrate(fresh);
    Promise.all(jobs).then(function () {
      fresh.classList.remove('saving'); fresh.classList.add('flash');
      var what = [got.nameChanged && 'Name', got.changed && 'price', got.insChanged && 'insured'].filter(Boolean);
      RUI.toast(what.join(' + ').replace(/^./, function (c) { return c.toUpperCase(); }) + ' saved',
                r.name + (got.insChanged ? ' · ' + (r.ins ? 'insured' : 'not insured') : '') + (got.changed && kind === 'med' ? ' · selling ' + plain(r.sell) : ''), { type: 'success', ms: 2500 });
      load(kind, true);                            // reconcile with the database quietly
    }).catch(function (err) {
      Object.keys(before).forEach(function (k) { r[k] = before[k]; });
      if (kind === st.view && !edit) render();
      if (jobs.length > 1) load(kind, true);       // one of the two may have been saved
      if (err.message !== 'session') RUI.toast('Not saved', r.name + ' — the server refused the change.', { type: 'danger' });
    });
    return true;
  }
  // Choosing Yes / No saves straight away
  $('tbody').addEventListener('change', function (e) { if (e.target.classList && e.target.classList.contains('cell-ins')) finishEdit(false); });
  // Live selling price while typing a medicine's buying price
  $('tbody').addEventListener('input', function (e) {
    var inp = e.target.closest('.cell-in'); if (!inp) return;
    inp.classList.remove('bad');
    if (inp.dataset.k === 'ins') return;
    if (inp.dataset.k === 'name') { inp.classList.toggle('dirty', inp.value.trim() !== inp.dataset.orig); return; }
    inp.classList.toggle('dirty', parseFloat(inp.value) !== parseFloat(inp.dataset.orig));
    if (st.view === 'med') {
      var pa = parseFloat(inp.value), tr = inp.closest('tr');
      var sell = tr.querySelector('td[data-k="sell"]'), mg = tr.querySelector('td[data-k="margin"]');
      if (!isNaN(pa) && pa >= 0) { if (sell) sell.innerHTML = money(pa * 1.2); if (mg) mg.innerHTML = money(pa * 0.2); }
    }
  });
  $('tbody').addEventListener('keydown', function (e) {
    if (!e.target.classList.contains('cell-in')) return;
    if (e.key === 'Enter') { e.preventDefault(); var tr = edit && edit.tr, next = tr && tr.nextElementSibling; if (finishEdit(false) && e.shiftKey === false && next && e.ctrlKey) startEdit(next); }
    else if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); var f = cancelEdit(); if (f) { var b = f.querySelector('.edit'); if (b) b.focus(); } }
    else if ((e.key === 'ArrowDown' || e.key === 'ArrowUp') && e.target.tagName !== 'SELECT') {
      // move to the same price in the next / previous row (saves this one first)
      e.preventDefault();
      var k = e.target.dataset.k, cur = edit.tr, sib = e.key === 'ArrowDown' ? cur.nextElementSibling : cur.previousElementSibling;
      var id = sib && sib.dataset.id;
      if (id && finishEdit(true)) { var t2 = $('tbody').querySelector('tr[data-id="' + id + '"]'); if (t2) startEdit(t2, k); }
    }
  });
  // Clicking anywhere outside the row being edited saves it
  document.addEventListener('mousedown', function (e) {
    if (!edit || RUI.modal.top()) return;
    if (edit.tr.contains(e.target)) return;
    var t = e.target.closest('tr[data-id] td.ed');
    if (t) return;                                  // handled by the click → startEdit (saves first)
    finishEdit(true);
  }, true);

  /* ---------- Add ---------- */
  function insuredField() {
    return '<div class="field"><span class="lbl">Insured</span><div class="seg-choice">' +
      '<label><input type="radio" name="insured" value="1" checked>Yes</label><label><input type="radio" name="insured" value="0">No</label></div></div>';
  }
  function num(name, label, val, pos, auto) {
    return '<div class="field"><label for="f_' + name + '">' + label + ' <span class="req">*</span></label>' +
      '<input type="number" id="f_' + name + '" name="' + name + '" min="0" step="any" inputmode="decimal" required' + (val != null ? ' value="' + val + '"' : '') + (pos ? ' data-pos="1"' : '') + (auto ? ' autofocus' : '') + '>' +
      '<div class="error">' + (pos ? 'Enter a price above 0' : 'Enter 0 or more') + '</div></div>';
  }
  function text(name, label) {
    return '<div class="field"><label for="f_' + name + '">' + label + ' <span class="req">*</span></label><input id="f_' + name + '" name="' + name + '" required maxlength="250" autocomplete="off" autofocus><div class="error">Required</div></div>';
  }
  function openAdd() {
    if (edit) finishEdit(true);
    var V = VIEWS[st.view], b = '';
    $('editTitle').textContent = 'Add ' + V.noun;
    $('editSaveLbl').textContent = 'Add ' + V.noun;
    if (st.view === 'med') {
      b = '<div class="form-grid cols-1">' + text('description', 'Medicine name') + '</div>' +
          '<div class="form-grid">' + insuredField() + num('unit_price', 'Buying price', null, true) + '</div>' +
          '<div class="calc" aria-live="polite"><span>Buying <b id="cBuy">—</b></span><span>+20% <b id="cMargin">—</b></span><span class="sell">Selling <b id="cSell">—</b></span></div>';
    } else if (st.view === 'conso') {
      b = '<div class="form-grid cols-1">' + text('item', 'Consumable name') + '</div>' +
          '<div class="form-grid cols-3"><div class="field"><span class="lbl">Type</span><div class="seg-choice"><label><input type="radio" name="medical" value="med" checked>Medical</label><label><input type="radio" name="medical" value="non-med">Non-med.</label></div></div>' +
          insuredField() + num('unityp', 'Unit price', null, true) + '</div>';
    } else {
      b = '<div class="form-grid">' + text('act', 'Act name') +
          '<div class="field"><label for="f_cat">Category <span class="req">*</span></label><select id="f_cat" name="cat" required><option value="">Choose…</option>' +
          ACT_CATS.map(function (c) { return '<option value="' + c + '">' + (c === 'nfs' ? 'NFS' : c) + '</option>'; }).join('') + '</select><div class="error">Choose a category</div></div></div>' +
          '<div class="form-grid cols-1">' + insuredField() + '</div>' +
          '<div class="tariff-grid">' + num('ta', 'MUSA', null, true) + num('tb', 'RSSB', 0) + num('tc', 'MMI', 0) + num('td', 'P. Insur.', 0) + num('te', 'Private', 0) + '</div>';
    }
    $('editBody').innerHTML = b;
    $('editSave').classList.remove('loading');
    delete $('editForm').dataset.dupOk;
    RUI.modal.open('#editModal', { focus: '[autofocus]' });
  }
  $('editBody').addEventListener('input', function (e) {
    var f = e.target.closest('.field'); if (f) f.classList.remove('is-invalid');
    if (e.target.id === 'f_unit_price') {
      var pa = parseFloat(e.target.value), ok = !isNaN(pa);
      $('cBuy').textContent = ok ? plain(pa) : '—'; $('cMargin').textContent = ok ? plain(pa * 0.2) : '—'; $('cSell').textContent = ok ? plain(pa + (20 * pa) / 100) : '—';
    }
    if (e.target.name === 'description' || e.target.name === 'item' || e.target.name === 'act') delete $('editForm').dataset.dupOk;
  });
  function validate(form) {
    var first = null;
    form.querySelectorAll('[required]').forEach(function (inp) {
      var v = inp.value.trim(), bad = v === '' || (inp.type === 'number' && (isNaN(+v) || +v < 0 || (inp.dataset.pos && +v <= 0)));
      var f = inp.closest('.field'); if (f) f.classList.toggle('is-invalid', bad);
      if (bad && !first) first = inp;
    });
    if (first) first.focus();
    return !first;
  }
  $('editForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var form = $('editForm'); if (!validate(form)) return;
    var V = VIEWS[st.view], kind = st.view, fields = {}, name;
    new FormData(form).forEach(function (val, k) { fields[k] = String(val).trim(); });
    if (kind === 'med') { fields.full_desc = ''; fields.code = '0000'; fields.type = 'med'; name = fields.description; }
    if (kind === 'conso') name = fields.item;
    if (kind === 'act') name = fields.act;
    var dup = (data[kind] || []).some(function (r) { return norm(r.name).trim() === norm(name).trim(); });
    if (dup && !form.dataset.dupOk) {
      form.dataset.dupOk = '1';
      RUI.toast('Already in the list', '“' + name + '” exists. Press Add again to add it anyway.', { type: 'warning' });
      return;
    }
    $('editSave').classList.add('loading');
    post(V.endpoint, fields).then(function () {
      RUI.modal.close('#editModal');
      RUI.toast('Added', name, { type: 'success', ms: 2500 });
      st.q = name; $('q').value = name; $('searchBox').classList.add('has-value'); st.f = 'all'; setTab(); st.page = 1;
      return load(kind);
    }).catch(function (err) {
      $('editSave').classList.remove('loading');
      if (err.message !== 'session') RUI.toast('Not saved', 'The server refused the change. Check the values and try again.', { type: 'danger' });
    });
  });

  /* ---------- Delete ---------- */
  var toDelete = null;
  function openDelete(r) {
    if (!CAN_DELETE) return;
    toDelete = { row: r, view: st.view };
    $('delTitle').textContent = 'Delete ' + VIEWS[st.view].noun + '?';
    $('delText').innerHTML = '<b style="color:var(--text)">' + esc(r.name) + '</b> will be removed from the price list. This cannot be undone.';
    $('delGo').classList.remove('loading');
    RUI.modal.open('#delModal', { focus: '[data-close]' });
  }
  $('delGo').addEventListener('click', function () {
    if (!toDelete) return;
    var t = toDelete; $('delGo').classList.add('loading');
    post(VIEWS[t.view].endpoint, { mid: t.row.id }).then(function () {
      RUI.modal.close('#delModal');
      RUI.toast('Deleted', t.row.name, { type: 'success', ms: 2500 });
      return load(t.view);
    }).catch(function (err) {
      $('delGo').classList.remove('loading');
      if (err.message === 'forbidden') { RUI.modal.close('#delModal'); RUI.toast('Not allowed', 'Only admin, accountant or titulaire can delete.', { type: 'danger' }); }
      else if (err.message !== 'session') RUI.toast('Not deleted', 'The server refused the request.', { type: 'danger' });
    });
  });

  /* ---------- Table events ---------- */
  $('tbody').addEventListener('click', function (e) {
    var tr = e.target.closest('tr[data-id]'); if (!tr) return;
    var btn = e.target.closest('button');
    if (btn) {
      if (btn.classList.contains('ok')) finishEdit(false);
      else if (btn.classList.contains('cancel')) cancelEdit();
      else if (btn.classList.contains('edit')) startEdit(tr);
      else if (btn.classList.contains('ins-edit')) startEdit(tr, 'ins');
      else if (btn.classList.contains('nm-edit')) startEdit(tr, 'name');
      else if (btn.classList.contains('del') && CAN_DELETE) { var r = rowById(tr.dataset.id); if (edit) cancelEdit(); if (r) openDelete(r); }
      return;
    }
    var td = e.target.closest('td.ed');
    if (td && !td.classList.contains('editing')) startEdit(tr, td.dataset.k);
  });
  $('tbody').addEventListener('dblclick', function (e) {
    var tr = e.target.closest('tr[data-id]'); if (tr && !e.target.closest('button,input') && !tr.classList.contains('row-edit')) startEdit(tr);
  });
  $('thead').addEventListener('click', function (e) {
    var h = e.target.closest('th[data-sort]'); if (!h) return;
    if (edit && !finishEdit(true)) return;
    var k = h.dataset.sort;
    if (st.sort === k) st.dir = -st.dir; else { st.sort = k; st.dir = (k === 'name' || k === 'ins' || k === 'type') ? 1 : -1; }
    st.page = 1; render();
  });

  /* ---------- Toolbar ---------- */
  var qt = null;
  $('q').addEventListener('input', function () {
    $('searchBox').classList.toggle('has-value', !!this.value);
    clearTimeout(qt); var v = this.value;
    qt = setTimeout(function () { if (edit && !finishEdit(true)) return; st.q = v; st.page = 1; render(); $('scroller').scrollTop = 0; }, 120);
  });
  $('q').addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && this.value) { e.preventDefault(); $('qClear').click(); }
    if (e.key === 'Enter') { e.preventDefault(); var tr = $('tbody').querySelector('tr[data-id]'); if (tr) startEdit(tr); }   // Enter → edit first match
  });
  $('qClear').addEventListener('click', function (e) { e.preventDefault(); $('q').value = ''; $('searchBox').classList.remove('has-value'); st.q = ''; st.page = 1; render(); $('q').focus(); });
  document.querySelectorAll('.status-tab').forEach(function (t) {
    t.addEventListener('click', function () { if (edit && !finishEdit(true)) return; st.f = t.dataset.f; st.page = 1; setTab(); render(); });
  });
  $('typeFilter').addEventListener('change', function () { st.type = this.value; this.classList.toggle('is-set', !!this.value); st.page = 1; render(); });
  $('pager').addEventListener('click', function (e) { var b = e.target.closest('button[data-p]'); if (!b || b.disabled) return; if (edit && !finishEdit(true)) return; st.page = +b.dataset.p; render(); $('scroller').scrollTop = 0; });
  $('btnAdd').addEventListener('click', openAdd);
  $('btnPrint').addEventListener('click', function () {
    if (edit) finishEdit(true);
    var keep = st.size; st.size = 0; render();
    setTimeout(function () { window.print(); st.size = keep; render(); }, 50);
  });
  $('btnCsv').addEventListener('click', function () {
    var V = VIEWS[st.view], rows = sorted(filtered(false));
    var q = function (s) { s = String(s == null ? '' : s); return /[",\n;]/.test(s) ? '"' + s.replace(/"/g, '""') + '"' : s; };
    var lines = [V.csv.map(function (c) { return q(c[0]); }).join(',')];
    rows.forEach(function (r) {
      lines.push(V.csv.map(function (c) {
        var v = r[c[1]];
        if (c[1] === 'ins') v = r.ins ? 'Yes' : 'No';
        if (c[1] === 'type' && V.typeLabel) v = V.typeLabel(r.type);
        return q(v);
      }).join(','));
    });
    var blob = new Blob(['﻿' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8' });
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob); a.download = 'tarif-' + st.view + '-' + new Date().toISOString().slice(0, 10) + '.csv';
    document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
  });

  // Keyboard: "/" search · "n" add
  document.addEventListener('keydown', function (e) {
    if (RUI.modal.top() || e.ctrlKey || e.metaKey || e.altKey || $('listPanel').hidden) return;
    if (/INPUT|SELECT|TEXTAREA/.test((document.activeElement || {}).tagName || '')) return;
    if (e.key === '/') { e.preventDefault(); $('q').focus(); $('q').select(); }
    else if (e.key === 'n' || e.key === 'N') { e.preventDefault(); openAdd(); }
  });

  /* ---------- Views ---------- */
  var navItems = Array.prototype.slice.call(document.querySelectorAll('.sidebar .nav-item[data-view]'));
  function show(view) {
    var el = navItems.filter(function (i) { return i.dataset.view === view; })[0] || navItems[0];
    view = el.dataset.view;
    if (edit) finishEdit(true);
    ['#editModal', '#delModal'].forEach(function (m) { if (RUI.modal.isOpen(document.querySelector(m))) RUI.modal.close(m); });
    navItems.forEach(function (i) { var on = i === el; i.classList.toggle('active', on); if (on) i.setAttribute('aria-current', 'page'); else i.removeAttribute('aria-current'); });
    var label = el.querySelector('.nav-label').textContent;
    $('crumbPage').textContent = label;
    document.title = label + ' · Pricing · Medisoft';
    document.body.classList.remove('sidebar-open');
    try { history.replaceState(null, '', '#' + view); } catch (e) {}
    store(STORE, view);

    if (el.dataset.url) {
      $('listPanel').hidden = true; $('toolPanel').hidden = false; $('toolTitle').textContent = label;
      if ($('toolFrame').getAttribute('src') !== el.dataset.url) $('toolFrame').src = el.dataset.url;
      st.view = view; return;
    }
    var changed = st.view !== view;
    st.view = view;
    var V = VIEWS[view];
    $('listPanel').hidden = false; $('toolPanel').hidden = true;
    $('viewTitle').textContent = V.title; $('viewRule').textContent = V.rule; $('viewTitle').parentNode.title = V.rule;
    var ic = $('tIco'); ic.dataset.icon = V.icon; ic.removeAttribute('data-hydrated'); ic.innerHTML = ''; Icons.hydrate(ic.parentNode);
    $('btnAddLbl').textContent = 'Add ' + V.noun;
    $('q').placeholder = 'Search ' + V.title.toLowerCase() + '…';
    if (changed) { st.type = ''; st.f = 'all'; st.page = 1; st.sort = 'name'; st.dir = 1; st.q = ''; $('q').value = ''; $('searchBox').classList.remove('has-value'); setTab(); }
    fillTypeFilter();
    render(); $('scroller').scrollTop = 0;
    if (data[view] === null) load(view).then(fillTypeFilter);
  }
  navItems.forEach(function (el) { el.addEventListener('click', function (e) { e.preventDefault(); show(el.dataset.view); }); });
  window.addEventListener('hashchange', function () { if (location.hash.slice(1) !== st.view) show(location.hash.slice(1)); });

  $('toggleSidebar').addEventListener('click', function () {
    if (window.matchMedia('(max-width: 900px)').matches) document.body.classList.toggle('sidebar-open');
    else { document.body.classList.toggle('sidebar-collapsed'); store(COLLAPSE, document.body.classList.contains('sidebar-collapsed') ? '1' : '0'); }
  });
  $('scrim').addEventListener('click', function () { document.body.classList.remove('sidebar-open'); });
  if (recall(COLLAPSE) === '1') document.body.classList.add('sidebar-collapsed');
  document.querySelectorAll('img[data-fallback="text"]').forEach(function (img) {
    img.addEventListener('error', function () { img.style.display = 'none'; var n = img.nextElementSibling; if (n) n.classList.remove('hidden'); });
  });
  window.addEventListener('beforeunload', function (e) { if (edit && readEdit().changed) { e.preventDefault(); e.returnValue = ''; } });

  show(location.hash.slice(1) || recall(STORE) || 'med');
  ['med', 'conso', 'act'].forEach(function (k) { if (data[k] === null && k !== st.view) load(k, true); });
})();
</script>
</body>
</html>
