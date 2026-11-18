<?php
/* =============================================================================
   journal/review_dashboard.php — Cashier review dashboard (Medisoft UI template)
   -----------------------------------------------------------------------------
   Same four APIs and the same figures as before; only the page changed.
     ../app/api/cashier/analysis/paid_item_report_api.php     totals + items
     ../app/api/cashier/analysis/payment_method_totals_api.php cash / irembo
     ../app/api/cashier/analysis/patients_by_user_api.php      per receptionist
     ../app/api/cashier/analysis/daily_collection_api.php      daily figures
   Cards compare against the previous equivalent period (same APIs, earlier
   dates). No CDN: styles, icons, charts from ../assets/ui/ (works offline).
   Previous version: review_dashboard.php.2026-09-26.bak
   ============================================================================= */
session_start();

if (!isset($_SESSION['valid_user'])) {
    header("Location: ../login.php");
    exit;
}
$v = '20260926e';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Review Dashboard · Medisoft</title>
<link rel="stylesheet" href="../assets/ui/css/variables.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/base.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/components.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/pages.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/print.css?v=<?= $v ?>" media="print">
<style>
  body { padding: 14px 16px 20px; background: var(--bg); font-size: var(--fs-base); }
  body.framed { padding: 12px 14px 16px; }
  body.framed .standalone-only { display: none !important; }
  .standalone-only h1 { font-size: 18px; margin-bottom: 8px; }

  /* ---- Period bar: one line ---- */
  .period-bar { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 12px; }
  .period-bar .seg-tabs { margin: 0; padding: 3px; }
  .period-bar .seg-tab { padding: 4px 10px; font-size: 12px; }
  .period-bar .dates { display: inline-flex; align-items: center; gap: 4px; }
  .period-bar input[type=date] { border: 1px solid var(--border); border-radius: var(--r-sm); padding: 4px 6px; font-size: 12px; background: var(--surface); }
  .period-bar input[type=date]:focus { outline: none; border-color: var(--primary); box-shadow: var(--focus-ring); }
  .period-bar .cmp { font-size: 11px; color: var(--muted); }

  /* ---- Stats strip: label over value, dividers between ---- */
  .strip { display: flex; background: var(--surface); border: 1px solid var(--border); border-radius: var(--r-lg); margin-bottom: 12px; overflow: hidden; }
  .strip .st { flex: 1 1 0; min-width: 0; padding: 10px 18px; border-left: 1px solid var(--border); }
  .strip .st:first-child { border-left: 0; }
  .strip .lbl { font-size: 10.5px; text-transform: uppercase; letter-spacing: .5px; color: var(--muted); font-weight: 600; display: flex; align-items: center; gap: 5px; white-space: nowrap; }
  .strip .val { font-size: 18px; font-weight: 700; font-variant-numeric: tabular-nums; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .strip .val small { font-size: 11px; color: var(--muted); font-weight: 500; margin-left: 3px; }
  .strip .st.primary .val { color: var(--primary); }
  .strip .rate { display: inline-block; margin-left: 8px; padding: 1px 7px; border-radius: var(--r-pill); background: var(--gray-bg); color: var(--text); font-size: 11px; font-weight: 600; vertical-align: 3px; }
  #s-cash .rate { background: var(--success-bg); color: var(--success); }
  #s-irembo .rate { background: var(--purple-bg); color: var(--purple); }
  .strip .st.is-loading .val { color: var(--muted-2); }
  .strip .warn { color: var(--warning); cursor: help; display: inline-flex; }
  .strip .warn .h-icon { width: 13px; height: 13px; }
  .delta { display: inline-flex; align-items: center; gap: 2px; font-weight: 700; padding: 0 5px; border-radius: 4px; font-size: 10.5px; line-height: 16px; white-space: nowrap; }
  .delta.good { color: var(--success); background: var(--success-bg); }
  .delta.bad  { color: var(--danger);  background: var(--danger-bg); }
  .delta.flat { color: var(--muted);   background: var(--gray-bg); }

  /* ---- Panels ---- */
  .row2 { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(0, 1fr); gap: 10px; margin-bottom: 12px; }
  .box { background: var(--surface); border: 1px solid var(--border); border-radius: var(--r-lg); padding: 10px 12px; min-width: 0; }
  .box-head { display: flex; align-items: baseline; gap: 8px; margin-bottom: 6px; flex-wrap: wrap; }
  .box-head h3 { font-size: 13px; font-weight: 600; }
  .box-head .sub { font-size: 11px; color: var(--muted); }
  .box-head .right { margin-left: auto; font-size: 11px; color: var(--muted); }

  /* Ranked list: one line per item */
  .rank { list-style: none; }
  .rank li { display: grid; grid-template-columns: 16px minmax(0, 1fr) 100px 86px 62px; gap: 8px; align-items: center; padding: 4px 0; border-bottom: 1px dashed var(--border); font-size: 12px; }
  .rank li:last-child { border-bottom: 0; }
  .rank .pos { font-size: 10px; color: var(--muted); text-align: right; }
  .rank .name { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .rank .bar { height: 5px; background: var(--gray-bg); border-radius: 3px; overflow: hidden; }
  .rank .bar i { display: block; height: 100%; background: var(--primary); }
  .rank .amt { text-align: right; font-weight: 600; font-variant-numeric: tabular-nums; }
  .rank .pc { text-align: right; color: var(--muted); font-size: 11px; font-variant-numeric: tabular-nums; }
  .rank li.debt .name { color: var(--danger); }
  .box-foot { display: flex; justify-content: space-between; margin-top: 6px; font-size: 11px; color: var(--muted); }
  .conc { font-size: 11px; color: var(--muted); margin-bottom: 6px; }
  .conc b { color: var(--text); }

  /* Receptionists */
  .who li { grid-template-columns: minmax(0, 1fr) 90px 34px 38px; }

  /* Trend */
  .mchips { display: flex; gap: 12px; flex-wrap: wrap; margin-left: auto; font-size: 11px; color: var(--muted); }
  .mchips b { color: var(--text); font-variant-numeric: tabular-nums; }
  .sw { display: inline-block; width: 12px; height: 3px; border-radius: 2px; vertical-align: middle; margin-right: 4px; }
  #trendChart svg { max-height: 190px; }

  .state { display: flex; align-items: center; justify-content: center; gap: 8px; color: var(--muted); font-size: 12px; padding: 18px 6px; text-align: center; flex-wrap: wrap; }
  .state .h-icon { width: 16px; height: 16px; color: var(--muted-2); }
  .state.error > .h-icon { color: var(--danger); }
  .state .btn .h-icon { width: 13px; height: 13px; color: inherit; }
  .skel { height: 8px; border-radius: 4px; background: linear-gradient(90deg, var(--gray-bg) 25%, var(--border) 37%, var(--gray-bg) 63%); background-size: 400% 100%; animation: sk 1.2s ease infinite; margin: 9px 0; }
  @keyframes sk { 0% { background-position: 100% 50%; } 100% { background-position: 0 50%; } }
  .alert-box { margin-bottom: 10px; padding: 8px 12px; }

  @media (max-width: 1000px) { .strip { flex-wrap: wrap; } .strip .st { flex: 1 1 30%; border-top: 1px solid var(--border); } }
  @media (max-width: 860px)  { .row2 { grid-template-columns: 1fr; } }
  @media (max-width: 520px)  { .strip .st { flex-basis: 45%; padding: 8px 12px; } .strip .val { font-size: 16px; } .rank li { grid-template-columns: 16px minmax(0, 1fr) 84px 62px; } .rank.who li { grid-template-columns: minmax(0, 1fr) 40px 44px; } .rank .bar { display: none; } }
  @media print {
    body, body.framed { padding: 0; background: #fff; }
    .period-bar { display: none; }
    .print-header { display: flex !important; }
    .strip { flex-wrap: nowrap; } .strip .st { border-top: 0; }
  }
</style>
</head>
<body>

<div class="print-header print-only">
  <div><h1>Review dashboard</h1><div id="printFacility"></div></div>
  <div class="meta"><div id="printPeriod"></div><div id="printStamp"></div></div>
</div>
<div class="standalone-only"><h1>Review dashboard</h1></div>

<!-- ===== Period ===== -->
<div class="period-bar" role="group" aria-label="Period">
  <div class="seg-tabs" id="presets">
    <div class="seg-tab" data-preset="today" tabindex="0">Today</div>
    <div class="seg-tab" data-preset="yesterday" tabindex="0">Yesterday</div>
    <div class="seg-tab" data-preset="week" tabindex="0">This week</div>
    <div class="seg-tab active" data-preset="month" tabindex="0">This month</div>
    <div class="seg-tab" data-preset="lastmonth" tabindex="0">Last month</div>
  </div>
  <div class="dates">
    <label class="sr-only" for="p1">From</label><input type="date" id="p1">
    <span class="muted">→</span>
    <label class="sr-only" for="p2">To</label><input type="date" id="p2">
  </div>
  <span class="cmp" id="cmpLabel"></span>
  <button class="btn small ml-auto standalone-only" id="refreshBtn"><span class="h-icon" data-icon="refresh"></span> Refresh</button>
</div>

<div id="alerts"></div>

<!-- ===== Stats strip ===== -->
<div class="strip">
  <div class="st primary" id="s-total"><div class="lbl">Total en caisse <span id="reconFlag"></span></div><div class="val">–</div></div>
  <div class="st" id="s-cash"><div class="lbl">Cash</div><div class="val">–</div></div>
  <div class="st" id="s-irembo"><div class="lbl">Irembo</div><div class="val">–</div></div>
  <div class="st" id="s-items"><div class="lbl">Items paid</div><div class="val">–</div></div>
  <div class="st" id="s-debt"><div class="lbl">Unpaid debts</div><div class="val">–</div></div>
</div>

<!-- ===== Items + receptionists ===== -->
<div class="row2">
  <div class="box">
    <div class="box-head"><h3>Top paid items</h3><span class="sub">by amount</span><span class="right" id="itemsMeta"></span></div>
    <div id="itemsBody"></div>
  </div>
  <div class="box">
    <div class="box-head"><h3>Patients by receptionist</h3><span class="sub">distinct, paid receipt</span></div>
    <div id="usersBody"></div>
  </div>
</div>

<!-- ===== Trend ===== -->
<div class="box">
  <div class="box-head"><h3>Daily collection</h3><span class="sub">last 3 months by day of month</span><div class="mchips" id="monthChips"></div></div>
  <div id="trendChart"></div>
</div>

<script src="../assets/ui/js/icons.js?v=<?= $v ?>"></script>
<script src="../assets/ui/js/charts.js?v=<?= $v ?>"></script>
<script>
(function () {
  'use strict';
  var API = '../app/api/cashier/analysis/';
  var URLS = {
    report: API + 'paid_item_report_api.php',
    split:  API + 'payment_method_totals_api.php',
    users:  API + 'patients_by_user_api.php',
    daily:  API + 'daily_collection_api.php'
  };
  var $ = function (id) { return document.getElementById(id); };
  var css = function (v) { return getComputedStyle(document.documentElement).getPropertyValue(v).trim(); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var ic = function (n) { return Icons.svg(n); };
  if (window.self !== window.top) document.body.classList.add('framed');

  /* ---------- formatting & dates ---------- */
  var nf = new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 });
  function money(v) { return nf.format(Math.round((+v || 0) * 100) / 100); }
  function short(v) { v = +v || 0; var a = Math.abs(v); return a >= 1e6 ? nf.format(Math.round(v / 1e4) / 100) + 'M' : a >= 1e3 ? nf.format(Math.round(v / 100) / 10) + 'k' : nf.format(Math.round(v)); }
  function pct(a, b) { return b > 0 ? Math.round(1000 * a / b) / 10 : 0; }
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function iso(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }   // local, never toISOString()
  function parse(s) { var p = s.split('-'); return new Date(+p[0], +p[1] - 1, +p[2]); }
  function addDays(d, n) { var x = new Date(d); x.setDate(x.getDate() + n); return x; }
  function days(a, b) { return Math.round((parse(b) - parse(a)) / 864e5) + 1; }
  var MON = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  var WD = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
  function human(s) { var d = parse(s); return d.getDate() + ' ' + MON[d.getMonth()] + ' ' + d.getFullYear(); }
  function shortRange(a, b) {
    var A = parse(a), B = parse(b);
    if (a === b) return A.getDate() + ' ' + MON[A.getMonth()];
    if (A.getMonth() === B.getMonth() && A.getFullYear() === B.getFullYear()) return A.getDate() + '–' + B.getDate() + ' ' + MON[B.getMonth()];
    return A.getDate() + ' ' + MON[A.getMonth()] + ' – ' + B.getDate() + ' ' + MON[B.getMonth()];
  }

  /* Delta chip. higherIsGood=false for debts. Absent previous → nothing (unknown, not 0). */
  function delta(cur, prev, higherIsGood, unit) {
    if (prev == null || cur == null) return '';
    if (unit === 'pts') {
      var d = Math.round((cur - prev) * 10) / 10;
      if (Math.abs(d) < 0.1) return '<span class="delta flat">= ' + '</span>';
      return '<span class="delta flat">' + (d > 0 ? '▲ ' : '▼ ') + Math.abs(d) + ' pts</span>';
    }
    if (!prev) return cur ? '<span class="delta ' + (higherIsGood ? 'good' : 'bad') + '">new</span>' : '';
    var p = Math.round(1000 * (cur - prev) / prev) / 10;
    if (Math.abs(p) < 0.5) return '<span class="delta flat">≈ same</span>';
    var good = (p > 0) === higherIsGood;
    return '<span class="delta ' + (good ? 'good' : 'bad') + '" title="Previous: ' + money(prev) + '">' + (p > 0 ? '▲ ' : '▼ ') + Math.abs(p) + '%</span>';
  }

  /* ---------- fetch: HTML/login pages and bad JSON count as errors ---------- */
  function getJSON(url, p) {
    var q = '?' + Object.keys(p).map(function (k) { return k + '=' + encodeURIComponent(p[k]); }).join('&');
    var ctl = 'AbortController' in window ? new AbortController() : null;
    var t = setTimeout(function () { if (ctl) ctl.abort(); }, 30000);
    return fetch(url + q, { credentials: 'same-origin', signal: ctl ? ctl.signal : undefined })
      .then(function (r) { clearTimeout(t); if (!r.ok) throw new Error('Server error ' + r.status); return r.text(); })
      .then(function (txt) { try { return JSON.parse(txt); } catch (e) { throw new Error('Unexpected response from the server'); } },
            function (e) { clearTimeout(t); throw e.name === 'AbortError' ? new Error('The server took too long to answer') : e; });
  }
  var ok = {
    report: function (r) { if (!r || !r.ok || !r.data) throw new Error((r && r.message) || 'Report unavailable'); return r.data; },
    status: function (r) { if (!r || r.status !== 'success') throw new Error((r && r.message) || 'Unavailable'); return r.data; }
  };
  var soft = function (pr) { return pr.then(function (x) { return x; }, function () { return null; }); };   // comparison data is optional

  /* ---------- states ---------- */
  function loading(el, n) { var h = ''; for (var i = 0; i < n; i++) h += '<div class="skel" style="width:' + (94 - i * 9) + '%"></div>'; el.innerHTML = h; }
  function empty(el, msg) { el.innerHTML = '<div class="state">' + ic('inbox') + esc(msg) + '</div>'; }
  function failed(el, msg, retry) {
    el.innerHTML = '<div class="state error">' + ic('alert') + '<span>' + esc(msg) + '</span><button class="btn small" type="button">' + ic('refresh') + ' Retry</button></div>';
    el.querySelector('button').addEventListener('click', retry);
  }
  function stat(id, v, title, state) {
    var c = $(id);
    c.classList.toggle('is-loading', state === 'loading');
    c.querySelector('.val').innerHTML = v;
    if (title) c.title = title; else c.removeAttribute('title');
  }
  var rwf = function (v) { return money(v) + '<small>RWF</small>'; };
  function setAlert(html) {
    $('alerts').innerHTML = html ? '<div class="alert-box danger">' + ic('alert') + '<div>' + html + '</div></div>' : '';
  }

  /* ---------- period + comparison period ---------- */
  function presetRange(key) {
    var t = new Date(); t.setHours(0, 0, 0, 0);
    var a = new Date(t), b = new Date(t);
    if (key === 'yesterday') { a = addDays(t, -1); b = new Date(a); }
    else if (key === 'week') { a = addDays(t, -((t.getDay() + 6) % 7)); }
    else if (key === 'month') { a.setDate(1); }
    else if (key === 'lastmonth') { a = new Date(t.getFullYear(), t.getMonth() - 1, 1); b = new Date(t.getFullYear(), t.getMonth(), 0); }
    return [iso(a), iso(b)];
  }
  /* Month-aligned ranges compare with the same days of the previous month
     (1–26 Sep ↔ 1–26 Aug; full Aug ↔ full Jul); anything else with the
     same number of days immediately before. */
  function prevRange(p1, p2) {
    var A = parse(p1), B = parse(p2);
    if (A.getDate() === 1 && A.getMonth() === B.getMonth() && A.getFullYear() === B.getFullYear()) {
      var pa = new Date(A.getFullYear(), A.getMonth() - 1, 1);
      var lastPrev = new Date(A.getFullYear(), A.getMonth(), 0).getDate();
      var fullMonth = B.getDate() === new Date(B.getFullYear(), B.getMonth() + 1, 0).getDate();
      var pb = new Date(pa.getFullYear(), pa.getMonth(), fullMonth ? lastPrev : Math.min(B.getDate(), lastPrev));
      return [iso(pa), iso(pb)];
    }
    var n = days(p1, p2);
    return [iso(addDays(A, -n)), iso(addDays(A, -1))];
  }
  function isMonthToDate(p1, p2) {
    var t = new Date(); t.setHours(0, 0, 0, 0);
    var A = parse(p1);
    return A.getDate() === 1 && p2 === iso(t) && A.getMonth() === t.getMonth() && t.getDate() < new Date(t.getFullYear(), t.getMonth() + 1, 0).getDate();
  }

  function markPreset() {
    var p1 = $('p1').value, p2 = $('p2').value, hit = false;
    document.querySelectorAll('#presets .seg-tab').forEach(function (el) {
      var r = presetRange(el.dataset.preset), on = !hit && r[0] === p1 && r[1] === p2;
      if (on) hit = true; el.classList.toggle('active', on);
    });
    var pr = prevRange(p1, p2);
    $('cmpLabel').innerHTML = days(p1, p2) + (days(p1, p2) === 1 ? ' day' : ' days') + ' · compared with <b>' + shortRange(pr[0], pr[1]) + '</b>';
    $('printPeriod').textContent = 'Period: ' + (p1 === p2 ? human(p1) : human(p1) + ' – ' + human(p2));
  }
  function setRange(a, b) { if (a > b) { var x = a; a = b; b = x; } $('p1').value = a; $('p2').value = b; markPreset(); loadPeriod(); }
  document.querySelectorAll('#presets .seg-tab').forEach(function (el) {
    var go = function () { var r = presetRange(el.dataset.preset); setRange(r[0], r[1]); };
    el.addEventListener('click', go);
    el.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(); } });
  });
  ['p1', 'p2'].forEach(function (id) { $(id).addEventListener('change', function () { if ($('p1').value && $('p2').value) setRange($('p1').value, $('p2').value); }); });
  $('refreshBtn').addEventListener('click', function () { loadPeriod(); loadTrend(); });

  /* ---------- data helpers ---------- */
  function groupItems(rows) {
    var map = {}, out = [];
    rows.forEach(function (r) {
      var k = String(r.item_name || r.item || 'Unnamed');
      if (!map[k]) { map[k] = { name: k, total: 0, qty: 0, debt: /^Remboursement - Dette$/i.test(k) }; out.push(map[k]); }
      map[k].total += +r.total || 0; map[k].qty += +r.quantity || 0;
    });
    return out.sort(function (a, b) { return b.total - a.total; });
  }

  /* ---------- period load ---------- */
  var seq = 0;
  function loadPeriod() {
    var my = ++seq, p1 = $('p1').value, p2 = $('p2').value, pr = prevRange(p1, p2);
    var cur = { p1: p1, p2: p2 }, prev = { p1: pr[0], p2: pr[1] }, cmp = shortRange(pr[0], pr[1]);
    setAlert('');
    ['s-total', 's-cash', 's-irembo', 's-items', 's-debt'].forEach(function (k) { stat(k, '…', '', 'loading'); });
    $('reconFlag').innerHTML = ''; $('itemsMeta').textContent = '';
    loading($('itemsBody'), 8); loading($('usersBody'), 5);

    var R  = getJSON(URLS.report, cur).then(ok.report);
    var S  = getJSON(URLS.split, cur).then(ok.status);
    var Rp = soft(getJSON(URLS.report, prev).then(ok.report));   // only for the per-item change column

    /* Totals, items, debts */
    R.then(function (d) {
      if (my !== seq) return;
      var total = +d.musa_total || 0, items = groupItems(d.rows || []);
      stat('s-total', rwf(total), 'Same total as the Paid items report');
      stat('s-items', nf.format(+d.total_items || 0), items.length + ' different items');
      stat('s-debt', rwf(+d.total_debt || 0), 'Balance left on debts in the period');
      if (d.address && d.address.hc) $('printFacility').textContent = d.address.hc + (d.address.district ? ' · ' + d.address.district : '');
      var top3 = items.slice(0, 3).reduce(function (s, r) { return s + r.total; }, 0);
      renderItems(items, total, null, top3);
      Rp.then(function (dp) { if (my === seq && dp) renderItems(items, total, groupItems(dp.rows || []), top3); });
      S.then(function (s) { if (my === seq) recon(total, s); }, function () {});
    }).catch(function (e) {
      if (my !== seq) return;
      ['s-total', 's-items', 's-debt'].forEach(function (k) { stat(k, '–', 'Not loaded'); });
      failed($('itemsBody'), 'Could not load paid items. ' + e.message, loadPeriod);
      setAlert('<b>Totals not loaded.</b> ' + esc(e.message) + ' Figures shown as – are unknown, not zero.');
    });

    /* Cash / Irembo */
    S.then(function (s) {
      if (my !== seq) return;
      var c = +s.cash || 0, r = +s.irembo || 0, sum = c + r;
      var rate = function (v) { return sum ? '<span class="rate" title="Share of collections">' + pct(v, sum) + '%</span>' : ''; };
      stat('s-cash', rwf(c) + rate(c), sum ? pct(c, sum) + '% of collections' : '');
      stat('s-irembo', rwf(r) + rate(r), sum ? pct(r, sum) + '% of collections' : '');
    }).catch(function (e) {
      if (my !== seq) return;
      stat('s-cash', '–', 'Not loaded: ' + e.message); stat('s-irembo', '–', 'Not loaded: ' + e.message);
    });

    /* Receptionists */
    getJSON(URLS.users, cur).then(ok.status).then(function (rows) {
      if (my !== seq) return;
      renderUsers(rows || []);
    }).catch(function (e) { if (my === seq) failed($('usersBody'), 'Could not load. ' + e.message, loadPeriod); });
  }

  // Cash + Irembo should sum back to Total en caisse; flag the card when not.
  function recon(total, s) {
    var diff = Math.round(((+s.cash || 0) + (+s.irembo || 0) - total) * 100) / 100;
    $('reconFlag').innerHTML = Math.abs(diff) >= 1
      ? '<span class="warn" title="Cash + Irembo differs from this total by ' + money(diff) + ' RWF. Check Souches for this period.">' + ic('alert') + '</span>' : '';
  }

  var showAll = false;
  function renderItems(items, total, pitems, top3) {
    var el = $('itemsBody');
    if (!items.length) { $('itemsMeta').textContent = ''; return empty(el, 'No paid items in this period'); }
    var sum = items.reduce(function (s, r) { return s + r.total; }, 0), max = items[0].total || 1;
    var prevMap = {}; (pitems || []).forEach(function (r) { prevMap[r.name] = r.total; });
    var list = showAll ? items : items.slice(0, 8);
    $('itemsMeta').textContent = items.length + ' items';
    el.innerHTML = '<div class="conc">Top 3 bring <b>' + pct(top3, sum) + '%</b> of the money' +
      (function () { var nw = pitems ? items.filter(function (r) { return !prevMap[r.name]; }).length : 0; return nw ? ' · <b>' + nw + '</b> new vs ' + esc(shortRange(prevRange($('p1').value, $('p2').value)[0], prevRange($('p1').value, $('p2').value)[1])) : ''; })() + '</div>' +
      '<ol class="rank">' + list.map(function (r, i) {
        var pv = prevMap[r.name], trend = pitems ? (pv ? delta(r.total, pv, !r.debt) : '<span class="delta flat">new</span>') : '';
        return '<li' + (r.debt ? ' class="debt"' : '') + '><span class="pos">' + (i + 1) + '</span><span class="name" title="' + esc(r.name) + ' · ' + nf.format(r.qty) + ' ×">' + esc(r.name) + '</span>' +
          '<span class="bar"><i style="width:' + Math.max(1, 100 * r.total / max) + '%"></i></span><span class="amt">' + money(r.total) + '</span><span class="pc">' + (trend || pct(r.total, sum) + '%') + '</span></li>';
      }).join('') + '</ol>' +
      (items.length > 8 ? '<div class="box-foot"><span>' + money(sum) + ' RWF in total</span><button class="btn-link" type="button" id="toggleItems">' + (showAll ? 'Top 8' : 'All ' + items.length) + '</button></div>' : '');
    var t = $('toggleItems'); if (t) t.addEventListener('click', function () { showAll = !showAll; renderItems(items, total, pitems, top3); });
  }

  function renderUsers(rows) {
    var el = $('usersBody');
    if (!rows.length) return empty(el, 'No receipts in this period');
    var sum = rows.reduce(function (s, r) { return s + (+r.count || 0); }, 0), max = Math.max.apply(null, rows.map(function (r) { return +r.count || 0; })) || 1;
    el.innerHTML = '<ol class="rank who">' + rows.map(function (r) {
      var c = +r.count || 0, un = /^unassigned$/i.test(r.receptionist);
      return '<li><span class="name" title="' + esc(r.receptionist) + '"' + (un ? ' style="color:var(--warning)"' : '') + '>' + esc(r.receptionist) + '</span><span class="bar"><i style="width:' + (100 * c / max) + '%"></i></span><span class="amt">' + nf.format(c) + '</span><span class="pc">' + pct(c, sum) + '%</span></li>';
    }).join('') + '</ol>' + (rows.length >= 8 ? '<div class="box-foot"><span>Top 8 shown</span></div>' : '');
  }

  /* ---------- 3-month trend (fixed window) ---------- */
  function loadTrend() {
    var el = $('trendChart'), t = new Date(); t.setHours(0, 0, 0, 0);
    var months = [-2, -1, 0].map(function (o) { var d = new Date(t.getFullYear(), t.getMonth() + o, 1); return { y: d.getFullYear(), m: d.getMonth(), key: d.getFullYear() + '-' + pad(d.getMonth() + 1), days: new Date(d.getFullYear(), d.getMonth() + 1, 0).getDate() }; });
    loading(el, 4); $('monthChips').innerHTML = '';
    getJSON(URLS.daily, { p1: iso(new Date(months[0].y, months[0].m, 1)), p2: iso(t) }).then(ok.status).then(function (data) {
      var by = {};
      (data || []).forEach(function (r) { var k = String(r.date).slice(0, 7), day = parseInt(String(r.date).slice(8, 10), 10); (by[k] = by[k] || {})[day] = +r.total || 0; });
      var labels = []; for (var i = 1; i <= 31; i++) labels.push(String(i));
      var colors = [css('--muted-2'), css('--teal'), css('--primary')], any = false;
      var series = months.map(function (mo, k) {
        var cur = k === 2;
        return { name: MON[mo.m] + ' ' + mo.y, color: colors[k], dashed: !cur, area: cur, values: labels.map(function (_, i) {
          var day = i + 1;
          if (day > mo.days || (cur && day > t.getDate())) return null;          // future days: unknown, not zero
          var v = (by[mo.key] && by[mo.key][day]) || 0; if (v) any = true; return v;
        }) };
      });
      // Month chips: same-day-of-month comparison so a partial month isn't judged against a full one
      var upto = t.getDate();
      var sumTo = function (mo, lim) { return Object.keys(by[mo.key] || {}).reduce(function (s, d) { return +d <= lim ? s + by[mo.key][d] : s; }, 0); };
      $('monthChips').innerHTML = months.map(function (mo, k) {
        var full = sumTo(mo, 31), same = sumTo(mo, upto);
        return '<span><span class="sw" style="background:' + colors[k] + '"></span>' + MON[mo.m] + ' <b>' + short(full) + '</b>' +
          (k < 2 ? ' <span title="Collected by day ' + upto + ' of the month">(' + short(same) + ' by day ' + upto + ')</span>' : ' so far') + '</span>';
      }).join('');
      if (!any) return empty(el, 'No collections recorded in the last 3 months');
      Charts.line(el, { labels: labels, series: series, height: 170, width: 1000, padLeft: 44, fmt: short, tipFmt: function (v) { return money(v) + ' RWF'; }, title: 'Daily collection, last 3 months' });
    }).catch(function (e) { $('monthChips').innerHTML = ''; failed(el, 'Could not load the daily trend. ' + e.message, loadTrend); });
  }

  /* ---------- start ---------- */
  var now = new Date();
  $('printStamp').textContent = 'Printed ' + human(iso(now)) + ' ' + pad(now.getHours()) + ':' + pad(now.getMinutes());
  var r = presetRange('month'); $('p1').value = r[0]; $('p2').value = r[1];
  markPreset(); loadPeriod(); loadTrend();
})();
</script>
</body>
</html>
