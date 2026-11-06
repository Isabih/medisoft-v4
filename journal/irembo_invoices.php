<?php
/* =============================================================================
   journal/irembo_invoices.php — Irembo invoices (Medisoft UI template)
   -----------------------------------------------------------------------------
   Same API and figures as before:
     ../app/api/cashier/analysis/irembo_report_api.php?action=list&from=&to=
   The API already returned the invoice rows; the old page showed only the
   totals. This page lists them too. Split 97.64 % / 2.36 % comes from the API.
   No Bootstrap / CDN. Previous version: irembo_invoices.php.2026-09-26.bak
   ============================================================================= */
session_start();

if (empty($_SESSION['valid_user'])) {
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
<title>Irembo Invoices · Medisoft</title>
<link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon">
<link rel="stylesheet" href="../assets/ui/css/variables.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/base.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/components.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/reports.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/modals.css?v=<?= $v ?>">
<style>
  .strip .st.hc .val { color: var(--success); }
  .strip .st.ire .val { color: var(--warning); }
  #s-hc .rate { background: var(--success-bg); color: var(--success); }
  #s-ire .rate { background: var(--warning-bg); color: var(--warning); }
  table.inc td.mono, .mono { font-family: var(--mono); font-size: 11.5px; }
  table.inc td .tm { color: var(--muted); font-size: 11px; margin-left: 4px; }
  table.inc tr.dup td.inv { color: var(--warning); }
  table.inc tbody tr.row-open { cursor: pointer; }
  table.inc tbody tr.row-open:focus-visible { outline: 2px solid var(--primary); outline-offset: -2px; }
  table.inc tbody tr.row-open.current { background: var(--primary-light); }

  /* ---- Invoice modal ---- */
  #invModal .modal { max-width: 520px; }
  #invModal .modal-header { padding: 14px 18px; gap: 12px; }
  #invModal .ava-lg { width: 40px; height: 40px; font-size: 15px; background: var(--warning-bg); color: var(--warning); }
  #invModal .ava-lg .h-icon { width: 20px; height: 20px; }
  #invModal h2 { font-size: 15px; }
  #invModal .modal-content { padding: 14px 18px; }
  #invModal .modal-footer { padding: 10px 18px; }
  .inv-amt { display: flex; align-items: baseline; gap: 10px; flex-wrap: wrap; margin-bottom: 10px; }
  .inv-amt .big { font-size: 24px; font-weight: 700; color: var(--primary); font-variant-numeric: tabular-nums; }
  .inv-amt .big small { font-size: 12px; color: var(--muted); font-weight: 500; margin-left: 3px; }
  .inv-split { display: flex; gap: 6px; flex-wrap: wrap; }
  .inv-split span { font-size: 11px; border-radius: var(--r-pill); padding: 2px 8px; font-weight: 600; }
  .inv-split .hc { background: var(--success-bg); color: var(--success); }
  .inv-split .ir { background: var(--warning-bg); color: var(--warning); }
  .inv-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 16px; font-size: 12px; margin-bottom: 12px; }
  .inv-grid .k { font-size: 10.5px; color: var(--muted); text-transform: uppercase; letter-spacing: .4px; font-weight: 600; }
  .inv-grid .v { font-weight: 600; margin-top: 1px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .inv-lines { width: 100%; border-collapse: collapse; font-size: 12px; }
  .inv-lines th, .inv-lines td { padding: 5px 6px; border-bottom: 1px solid var(--border); text-align: left; }
  .inv-lines th { font-size: 10px; text-transform: uppercase; letter-spacing: .4px; color: var(--muted); background: var(--surface-alt); font-weight: 600; }
  .inv-lines .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
  .inv-lines tfoot td { font-weight: 700; border-bottom: 0; }
  .inv-lines-wrap { max-height: 220px; overflow: auto; border: 1px solid var(--border); border-radius: var(--r-md); }
  .inv-note { font-size: 11px; color: var(--muted); margin-top: 8px; display: flex; gap: 6px; align-items: flex-start; }
  .inv-note .h-icon { width: 14px; height: 14px; flex-shrink: 0; margin-top: 1px; }
  .inv-note.warn { color: var(--warning); }
  .inv-note button { border: 0; background: none; color: var(--primary); padding: 0; font: inherit; text-decoration: underline; cursor: pointer; }
  .inv-sec { font-size: 11px; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: .4px; margin: 4px 0 6px; }
  .modal-footer .pos { font-size: 11px; color: var(--muted); }
  .dup-chip { display: inline-block; margin-left: 6px; font-family: var(--font); font-size: 10px; font-weight: 700; color: var(--warning); background: var(--warning-bg); border-radius: 4px; padding: 0 5px; line-height: 16px; cursor: help; }
  .copy { border: 0; background: transparent; color: var(--muted-2); padding: 0 2px; margin-left: 4px; cursor: pointer; vertical-align: -2px; }
  .copy:hover { color: var(--primary); }
  .copy .h-icon { width: 13px; height: 13px; }
  .day-row { display: grid; grid-template-columns: 74px minmax(0, 1fr) 76px; gap: 8px; align-items: center; font-size: 12px; padding: 3px 0; }
  .day-row .d { color: var(--muted); }
  .day-row .n { text-align: right; font-weight: 600; font-variant-numeric: tabular-nums; }
  .day-row .t { height: 6px; background: var(--gray-bg); border-radius: 3px; overflow: hidden; }
  .day-row .t i { display: block; height: 100%; background: var(--warning); }
  .print-title { display: none; }
  @media print {
    @page { size: A4 portrait; margin: 12mm; }
    .print-title { display: flex; justify-content: space-between; border-bottom: 2px solid #000; padding-bottom: 6px; margin-bottom: 10px; }
    .print-title h1 { font-size: 15px; }
    .print-title .meta { font-size: 10px; text-align: right; }
    .print-sum { display: flex !important; gap: 24px; font-size: 11px; margin-bottom: 8px; }
    .copy, .dup-chip { display: none !important; }
    table.inc tr.dup td.inv { color: #000; }
  }
  .print-sum { display: none; }
  .find input { width: 190px; }
</style>
</head>
<body>

<div class="standalone-only"><h1>Irembo invoices</h1></div>

<!-- ===== Period ===== -->
<div class="period-bar" role="group" aria-label="Period">
  <div class="seg-tabs" id="presets">
    <div class="seg-tab active" data-preset="today" tabindex="0">Today</div>
    <div class="seg-tab" data-preset="yesterday" tabindex="0">Yesterday</div>
    <div class="seg-tab" data-preset="week" tabindex="0">This week</div>
    <div class="seg-tab" data-preset="month" tabindex="0">This month</div>
    <div class="seg-tab" data-preset="lastmonth" tabindex="0">Last month</div>
  </div>
  <div class="dates">
    <label class="sr-only" for="p1">From</label><input type="date" id="p1">
    <span class="muted">→</span>
    <label class="sr-only" for="p2">To</label><input type="date" id="p2">
  </div>
  <span class="cmp" id="rangeLabel"></span>
  <button class="btn small ml-auto standalone-only" id="refreshBtn"><span class="h-icon" data-icon="refresh"></span> Refresh</button>
</div>

<div id="alerts"></div>

<!-- ===== Stats strip ===== -->
<div class="strip">
  <div class="st primary" id="s-gross"><div class="lbl">Gross revenue</div><div class="val">–</div></div>
  <div class="st hc" id="s-hc"><div class="lbl">Health centre share</div><div class="val">–</div></div>
  <div class="st ire" id="s-ire"><div class="lbl">Irembo commission</div><div class="val">–</div></div>
  <div class="st" id="s-avg" title="Gross revenue ÷ number of invoices"><div class="lbl">Average invoice</div><div class="val">–</div></div>
</div>

<!-- ===== Invoice modal ===== -->
<div class="modal-overlay" id="invModal" role="dialog" aria-modal="true" aria-labelledby="imTitle" aria-hidden="true">
  <div class="modal">
    <div class="modal-header plain">
      <div class="ava-lg"><span class="h-icon" data-icon="globe"></span></div>
      <div class="hd-body"><h2 id="imTitle">Irembo invoice</h2><div class="pat-sub" id="imSub"></div></div>
      <button class="close-btn" type="button" data-close aria-label="Close"><span class="h-icon" data-icon="close"></span></button>
    </div>
    <div class="modal-body"><div class="modal-content" id="imBody"></div></div>
    <div class="modal-footer">
      <div class="left">
        <button class="btn small" type="button" id="imPrev" aria-label="Previous invoice"><span class="h-icon" data-icon="chevron-left"></span></button>
        <button class="btn small" type="button" id="imNext" aria-label="Next invoice"><span class="h-icon" data-icon="chevron-right"></span></button>
        <span class="pos" id="imPos"></span>
      </div>
      <button class="btn small" type="button" id="imReceipt"><span class="h-icon" data-icon="print"></span> Receipt copy</button>
      <button class="btn small btn-primary" type="button" data-close>Close</button>
    </div>
  </div>
</div>

<div class="row2">
  <!-- ===== Invoices ===== -->
  <section class="box">
    <div class="print-title"><div><h1>IREMBO INVOICES</h1></div><div class="meta"><div id="printPeriod"></div><div id="printStamp"></div></div></div>
    <div class="print-sum" id="printSum"></div>

    <div class="box-head">
      <h3>Invoices</h3><span class="sub" id="rowsMeta"></span>
      <div class="tools no-print">
        <label class="find"><span class="h-icon" data-icon="search"></span><input id="find" type="search" placeholder="Invoice, receipt or patient…" aria-label="Find invoice"></label>
        <button class="btn small" id="csvBtn" title="Download as CSV (Excel)"><span class="h-icon" data-icon="download"></span> CSV</button>
        <button class="btn small btn-primary" id="printBtn"><span class="h-icon" data-icon="print"></span> Print</button>
      </div>
    </div>

    <div class="tbl-wrap">
      <table class="inc" id="invTable">
        <thead><tr>
          <th class="nosort">#</th>
          <th data-sort="date"><span id="dateHead">Date</span> <span class="ar">↕</span></th>
          <th data-sort="invoice">Irembo invoice <span class="ar">↕</span></th>
          <th data-sort="receipt">Receipt <span class="ar">↕</span></th>
          <th data-sort="client">Patient <span class="ar">↕</span></th>
          <th class="num" data-sort="amount">Amount (RWF) <span class="ar">↕</span></th>
        </tr></thead>
        <tbody id="invBody"></tbody>
        <tfoot id="invFoot"></tfoot>
      </table>
    </div>
    <div class="no-print" id="invPager"></div>
    <div class="note no-print" id="note"></div>
  </section>

  <!-- ===== Side ===== -->
  <aside class="side">
    <div class="box">
      <div class="box-head"><h3>At a glance</h3></div>
      <div class="box-body" id="glance"><div class="skel"></div><div class="skel"></div></div>
    </div>
    <div class="box" id="byDayBox" hidden>
      <div class="box-head"><h3>By day</h3><span class="sub">gross RWF</span></div>
      <div class="box-body" id="byDay"></div>
    </div>
  </aside>
</div>

<script src="../assets/ui/js/icons.js?v=<?= $v ?>"></script>
<script src="../assets/ui/js/pager.js?v=<?= $v ?>"></script>
<script>
(function () {
  'use strict';
  var API = '../app/api/cashier/analysis/irembo_report_api.php';
  var $ = function (id) { return document.getElementById(id); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var ic = function (n) { return Icons.svg(n); };
  if (window.self !== window.top) document.body.classList.add('framed');

  /* ---------- formatting & dates ---------- */
  var nf = new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 });
  var nf2 = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  function money(v) { return nf.format(Math.round((+v || 0) * 100) / 100); }
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function iso(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }   // local, never toISOString()
  function parse(s) { var p = s.split('-'); return new Date(+p[0], +p[1] - 1, +p[2]); }
  function addDays(d, n) { var x = new Date(d); x.setDate(x.getDate() + n); return x; }
  function days(a, b) { return Math.round((parse(b) - parse(a)) / 864e5) + 1; }
  var MON = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  function dmy(s) { var d = parse(s); return pad(d.getDate()) + '/' + pad(d.getMonth() + 1) + '/' + d.getFullYear(); }
  function human(s) { var d = parse(s); return d.getDate() + ' ' + MON[d.getMonth()] + ' ' + d.getFullYear(); }
  var rwf = function (v) { return nf2.format(+v || 0) + '<small>RWF</small>'; };

  /* ---------- fetch ---------- */
  function getJSON(p) {
    var q = '?' + Object.keys(p).map(function (k) { return k + '=' + encodeURIComponent(p[k]); }).join('&');
    var ctl = 'AbortController' in window ? new AbortController() : null;
    var t = setTimeout(function () { if (ctl) ctl.abort(); }, 30000);
    return fetch(API + q, { credentials: 'same-origin', signal: ctl ? ctl.signal : undefined })
      .then(function (r) { clearTimeout(t); return r.text().then(function (txt) { var j; try { j = JSON.parse(txt); } catch (e) { throw new Error(r.ok ? 'Unexpected response from the server' : 'Server error ' + r.status); } return j; }); },
            function (e) { clearTimeout(t); throw e.name === 'AbortError' ? new Error('The server took too long to answer') : e; });
  }
  function stat(id, v, state) { var c = $(id); c.classList.toggle('is-loading', state === 'loading'); c.querySelector('.val').innerHTML = v; }
  function setAlert(html, type) { $('alerts').innerHTML = html ? '<div class="alert-box ' + (type || 'danger') + '">' + ic(type === 'warn' ? 'info' : 'alert') + '<div>' + html + '</div></div>' : ''; }

  /* ---------- period ---------- */
  function presetRange(key) {
    var t = new Date(); t.setHours(0, 0, 0, 0);
    var a = new Date(t), b = new Date(t);
    if (key === 'yesterday') { a = addDays(t, -1); b = new Date(a); }
    else if (key === 'week') { a = addDays(t, -((t.getDay() + 6) % 7)); }
    else if (key === 'month') { a.setDate(1); }
    else if (key === 'lastmonth') { a = new Date(t.getFullYear(), t.getMonth() - 1, 1); b = new Date(t.getFullYear(), t.getMonth(), 0); }
    return [iso(a), iso(b)];
  }
  function markPreset() {
    var p1 = $('p1').value, p2 = $('p2').value, hit = false;
    document.querySelectorAll('#presets .seg-tab').forEach(function (el) {
      var r = presetRange(el.dataset.preset), on = !hit && r[0] === p1 && r[1] === p2;
      if (on) hit = true; el.classList.toggle('active', on);
    });
    $('rangeLabel').innerHTML = p1 === p2 ? '<b>' + human(p1) + '</b>' : '<b>' + human(p1) + ' – ' + human(p2) + '</b> · ' + days(p1, p2) + ' days';
    $('printPeriod').textContent = 'Period: ' + dmy(p1) + (p1 === p2 ? '' : ' – ' + dmy(p2));
  }
  function setRange(a, b) { if (a > b) { var x = a; a = b; b = x; } $('p1').value = a; $('p2').value = b; markPreset(); load(); }
  document.querySelectorAll('#presets .seg-tab').forEach(function (el) {
    var go = function () { var r = presetRange(el.dataset.preset); setRange(r[0], r[1]); };
    el.addEventListener('click', go);
    el.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(); } });
  });
  ['p1', 'p2'].forEach(function (id) { $(id).addEventListener('change', function () { if ($('p1').value && $('p2').value) setRange($('p1').value, $('p2').value); }); });
  $('refreshBtn').addEventListener('click', load);

  /* ---------- data ---------- */
  var seq = 0, rows = [], summary = null, sortKey = null, sortDir = 1, dupCount = {}, viewList = [], openReceipt = null;
  var pager = Pager.create($('invPager'), { sizes: [15, 25, 50, 100, 0], size: 15, storeKey: 'irembo.rows', onChange: renderTable, scrollTo: '.tbl-wrap' });

  function load() {
    var my = ++seq;
    setAlert(''); closeModal();
    ['s-gross', 's-hc', 's-ire', 's-avg'].forEach(function (k) { stat(k, '…', 'loading'); });
    $('invBody').innerHTML = '<tr><td colspan="6"><div class="skel"></div><div class="skel"></div><div class="skel"></div></td></tr>';
    $('invFoot').innerHTML = ''; $('rowsMeta').textContent = ''; $('note').textContent = '';
    $('glance').innerHTML = '<div class="skel"></div><div class="skel"></div>'; $('byDayBox').hidden = true;

    getJSON({ action: 'list', from: $('p1').value, to: $('p2').value }).then(function (res) {
      if (my !== seq) return;
      if (!res || !res.ok || !res.data || !res.data.summary) throw new Error((res && res.message) || 'Report unavailable');
      summary = res.data.summary;
      rows = (res.data.rows || []).map(function (r, i) {
        var dt = String(r.receipt_date || '');
        return { i: i, date: dt.slice(0, 10), time: dt.length > 10 ? dt.slice(11, 16) : '', invoice: String(r.irembo_invoice || ''), receipt: String(r.receipt_id || ''), client: String(r.client_id || ''), amount: +r.amount || 0 };
      });
      dupCount = {}; rows.forEach(function (r) { dupCount[r.invoice] = (dupCount[r.invoice] || 0) + 1; });

      var g = +summary.gross_revenue || 0, n = +summary.invoice_count || 0;
      stat('s-gross', rwf(g) + '<span class="rate" title="Invoices">' + nf.format(n) + ' inv.</span>');
      stat('s-hc', rwf(summary.hc_revenue) + '<span class="rate">' + nf.format(+summary.hc_percentage || 0) + '%</span>');
      stat('s-ire', rwf(summary.irembo_revenue) + '<span class="rate">' + nf.format(+summary.irembo_percentage || 0) + '%</span>');
      stat('s-avg', n ? rwf(g / n) : '–');
      $('printSum').innerHTML = '<span>Invoices: <b>' + nf.format(n) + '</b></span><span>Gross: <b>' + nf2.format(g) + '</b></span><span>HC ' + esc(summary.hc_percentage) + '%: <b>' + nf2.format(+summary.hc_revenue || 0) + '</b></span><span>Irembo ' + esc(summary.irembo_percentage) + '%: <b>' + nf2.format(+summary.irembo_revenue || 0) + '</b></span>';

      var dups = Object.keys(dupCount).filter(function (k) { return dupCount[k] > 1; });
      if (dups.length) setAlert('<b>' + dups.length + ' Irembo invoice number' + (dups.length > 1 ? 's appear' : ' appears') + ' on more than one receipt.</b> They are marked in the list — check they are not the same payment counted twice.', 'warn');
      pager.reset(); renderTable(); renderSide();
    }).catch(function (e) {
      if (my !== seq) return;
      rows = []; summary = null;
      ['s-gross', 's-hc', 's-ire', 's-avg'].forEach(function (k) { stat(k, '–'); });
      $('invBody').innerHTML = '<tr><td colspan="6"><div class="state error">' + ic('alert') + '<span>Could not load Irembo invoices. ' + esc(e.message) + '</span><button class="btn small" type="button" id="retry">' + ic('refresh') + ' Retry</button></div></td></tr>';
      $('retry').addEventListener('click', load);
      $('glance').innerHTML = '<div class="state">–</div>';
      setAlert('<b>Report not loaded.</b> ' + esc(e.message) + ' Figures shown as – are unknown, not zero.');
    });
  }

  function hl(text, q) {
    var t = esc(text); if (!q) return t;
    var i = text.toLowerCase().indexOf(q.toLowerCase()); if (i < 0) return t;
    return esc(text.slice(0, i)) + '<mark>' + esc(text.slice(i, i + q.length)) + '</mark>' + esc(text.slice(i + q.length));
  }

  function renderTable() {
    var q = $('find').value.trim(), ql = q.toLowerCase(), body = $('invBody');
    if (!rows.length) {
      body.innerHTML = '<tr><td colspan="6"><div class="state">' + ic('inbox') + 'No Irembo invoices in this period</div></td></tr>';
      $('invFoot').innerHTML = ''; $('rowsMeta').textContent = ''; pager.slice(0); return;
    }
    var list = rows.filter(function (r) { return !q || (r.invoice + ' ' + r.receipt + ' ' + r.client).toLowerCase().indexOf(ql) > -1; });
    if (sortKey) list.sort(function (a, b) {
      var x = a[sortKey], y = b[sortKey];
      if (sortKey === 'date') { x = a.date + a.time; y = b.date + b.time; }
      if (sortKey === 'receipt' || sortKey === 'client') { x = +x || x; y = +y || y; }
      return (x < y ? -1 : x > y ? 1 : 0) * sortDir;
    });
    var multiDay = $('p1').value !== $('p2').value;
    $('dateHead').textContent = multiDay || !rows[0].time ? 'Date' : 'Time';
    viewList = list;
    var pg = pager.slice(list.length);
    body.innerHTML = list.length ? list.slice(pg.from, pg.to).map(function (r, k) {
      var dup = dupCount[r.invoice] > 1;
      return '<tr class="row-open' + (dup ? ' dup' : '') + (r.receipt === openReceipt ? ' current' : '') + '" tabindex="0" data-receipt="' + esc(r.receipt) + '" title="Open invoice"><td class="idx">' + (pg.offset + k + 1) + '</td>' +
        '<td class="nowrap">' + (multiDay ? dmy(r.date) : '') + (r.time ? '<span class="tm">' + esc(r.time) + '</span>' : (multiDay ? '' : dmy(r.date))) + '</td>' +
        '<td class="mono inv">' + hl(r.invoice, q) + '<button class="copy no-print" type="button" data-copy="' + esc(r.invoice) + '" title="Copy invoice number" aria-label="Copy invoice number">' + ic('clipboard') + '</button>' +
          (dup ? '<span class="dup-chip" title="This invoice number is on ' + dupCount[r.invoice] + ' receipts">×' + dupCount[r.invoice] + '</span>' : '') + '</td>' +
        '<td class="mono">' + hl(r.receipt, q) + '</td>' +
        '<td>' + hl(r.client, q) + '</td>' +
        '<td class="num amt">' + nf2.format(r.amount) + '</td></tr>';
    }).join('') : '<tr><td colspan="6"><div class="state">' + ic('search') + 'Nothing matches “' + esc(q) + '”</div></td></tr>';

    var shown = list.reduce(function (s, r) { return s + r.amount; }, 0);
    $('invFoot').innerHTML = '<tr><td></td><td colspan="4">' + (q ? 'Matching “' + esc(q) + '” (' + list.length + ')' : 'TOTAL · ' + nf.format(rows.length) + ' invoices') + '</td><td class="num">' + nf2.format(q ? shown : (+summary.gross_revenue || 0)) + '</td></tr>';
    $('rowsMeta').textContent = rows.length + ' invoices';
    $('note').textContent = q || sortKey ? 'Printing always gives the full list, newest first.' : '';
    document.querySelectorAll('#invTable thead th[data-sort]').forEach(function (th) {
      th.classList.toggle('sorted', th.dataset.sort === sortKey);
      th.querySelector('.ar').textContent = th.dataset.sort === sortKey ? (sortDir > 0 ? '↑' : '↓') : '↕';
    });
  }

  function renderSide() {
    var el = $('glance');
    if (!rows.length) { el.innerHTML = '<div class="state">' + ic('inbox') + 'No invoices</div>'; return; }
    var big = rows.reduce(function (m, r) { return r.amount > m.amount ? r : m; }, rows[0]);
    var patients = {}; rows.forEach(function (r) { patients[r.client] = 1; });
    var n = days($('p1').value, $('p2').value), g = +summary.gross_revenue || 0;
    var h = '<div class="kv"><span>Largest invoice</span><span>' + nf2.format(big.amount) + '</span></div>' +
            '<div class="kv"><span>…number</span><span class="mono">' + esc(big.invoice) + '</span></div>' +
            '<div class="kv"><span>Patients</span><span>' + nf.format(Object.keys(patients).length) + '</span></div>';
    if (n > 1) h += '<div class="kv"><span>Invoices per day</span><span>' + nf.format(Math.round(10 * rows.length / n) / 10) + '</span></div><div class="kv"><span>Gross per day</span><span>' + money(g / n) + '</span></div>';
    el.innerHTML = h;

    // By day (only for multi-day periods)
    if (n > 1) {
      var by = {}; rows.forEach(function (r) { by[r.date] = (by[r.date] || 0) + r.amount; });
      var keys = Object.keys(by).sort().reverse(), max = Math.max.apply(null, keys.map(function (k) { return by[k]; })) || 1;
      $('byDay').innerHTML = keys.slice(0, 31).map(function (k) {
        var d = parse(k);
        return '<div class="day-row"><span class="d">' + ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'][d.getDay()] + ' ' + d.getDate() + ' ' + MON[d.getMonth()] + '</span><span class="t"><i style="width:' + (100 * by[k] / max) + '%"></i></span><span class="n">' + money(by[k]) + '</span></div>';
      }).join('') + (keys.length > 31 ? '<div class="note">Latest 31 days shown</div>' : '');
      $('byDayBox').hidden = !keys.length;
    }
  }

  /* sort: third click returns to the report's order (newest first) */
  document.querySelectorAll('#invTable thead th[data-sort]').forEach(function (th) {
    th.addEventListener('click', function () {
      var k = th.dataset.sort, asc = k === 'invoice';
      if (sortKey !== k) { sortKey = k; sortDir = asc ? 1 : -1; }
      else if (sortDir === (asc ? 1 : -1)) sortDir = -sortDir;
      else sortKey = null;
      pager.reset(); renderTable();
    });
  });
  $('find').addEventListener('input', function () { pager.reset(); renderTable(); });

  // Copy invoice number (delegated; works on re-rendered rows)
  $('invBody').addEventListener('click', function (e) {
    var b = e.target.closest('.copy');
    if (!b) { var tr = e.target.closest('tr[data-receipt]'); if (tr) openInvoice(tr.dataset.receipt, tr); return; }
    var txt = b.dataset.copy, done = function () { b.innerHTML = ic('check'); setTimeout(function () { b.innerHTML = ic('clipboard'); }, 1200); };
    if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(txt).then(done, function () {});
    else { var t = document.createElement('textarea'); t.value = txt; document.body.appendChild(t); t.select(); try { document.execCommand('copy'); done(); } catch (x) {} t.remove(); }
  });

  $('invBody').addEventListener('keydown', function (e) {
    if ((e.key === 'Enter' || e.key === ' ') && e.target.matches('tr[data-receipt]')) { e.preventDefault(); openInvoice(e.target.dataset.receipt, e.target); }
  });

  /* ---------- invoice modal ----------
     Lines come from the existing read endpoint the Invoice finder uses
     (invoice_finder_api.php?action=find&receipt=). Cached per receipt. */
  var FINDER = '../app/api/cashier/analysis/invoice_finder_api.php';
  var modal = $('invModal'), cache = {}, lastFocus = null, mseq = 0;

  function byReceipt(id) { return rows.filter(function (r) { return r.receipt === id; })[0]; }

  function openInvoice(receipt, fromEl) {
    var r = byReceipt(receipt); if (!r) return;
    if (!modal.classList.contains('open')) { lastFocus = fromEl || document.activeElement; }
    openReceipt = receipt;
    document.querySelectorAll('#invBody tr.current').forEach(function (t) { t.classList.remove('current'); });
    var cur = document.querySelector('#invBody tr[data-receipt="' + CSS.escape(receipt) + '"]'); if (cur) cur.classList.add('current');

    var hp = +summary.hc_percentage || 0, ip = +summary.irembo_percentage || 0;
    $('imTitle').innerHTML = '<span class="mono">' + esc(r.invoice) + '</span> <button class="copy" type="button" data-copy="' + esc(r.invoice) + '" title="Copy invoice number" aria-label="Copy invoice number">' + ic('clipboard') + '</button>';
    $('imSub').textContent = 'Receipt ' + r.receipt + ' · ' + dmy(r.date) + (r.time ? ' ' + r.time : '');
    var others = rows.filter(function (x) { return x.invoice === r.invoice && x.receipt !== r.receipt; });

    var head = '<div class="inv-amt"><span class="big">' + nf2.format(r.amount) + '<small>RWF</small></span>' +
      '<span class="inv-split"><span class="hc" title="Health centre share">HC ' + nf.format(hp) + '% · ' + nf2.format(r.amount * hp / 100) + '</span>' +
      '<span class="ir" title="Irembo commission">Irembo ' + nf.format(ip) + '% · ' + nf2.format(r.amount * ip / 100) + '</span></span></div>' +
      '<div class="inv-grid"><div><div class="k">Patient</div><div class="v" id="imName">…</div></div><div><div class="k">Patient ID</div><div class="v">' + esc(r.client) + '</div></div></div>';
    var dupNote = others.length ? '<div class="inv-note warn">' + ic('alert') + '<span>This invoice number is also on receipt' + (others.length > 1 ? 's ' : ' ') +
      others.map(function (o) { return '<button type="button" data-goto="' + esc(o.receipt) + '">' + esc(o.receipt) + '</button>'; }).join(', ') + '. Check it is not the same payment counted twice.</span></div>' : '';
    $('imBody').innerHTML = head + '<div class="inv-sec">Receipt lines</div><div id="imLines"><div class="skel"></div><div class="skel"></div></div>' + dupNote;

    // position among the rows currently listed (search + sort respected)
    var idx = viewList.indexOf(r);
    $('imPos').textContent = idx > -1 ? (idx + 1) + ' of ' + viewList.length : '';
    $('imPrev').disabled = idx <= 0; $('imNext').disabled = idx < 0 || idx >= viewList.length - 1;

    showModal();
    loadLines(r);
  }

  function loadLines(r) {
    var my = ++mseq, el = function () { return $('imLines'); };
    var got = cache[r.receipt] ? Promise.resolve(cache[r.receipt]) :
      fetch(FINDER + '?action=find&receipt=' + encodeURIComponent(r.receipt), { credentials: 'same-origin' })
        .then(function (x) { return x.text(); })
        .then(function (t) { var j; try { j = JSON.parse(t); } catch (e) { throw new Error('Unexpected response from the server'); } if (!j || j.error || !j.items) throw new Error((j && j.error) || 'Receipt not found'); cache[r.receipt] = j; return j; });
    got.then(function (j) {
      if (my !== mseq) return;
      var h = j.header || {}, lines = (j.items.rows || []).filter(function (l) { return l.desc; });
      $('imName').textContent = h.beneficiary || '—';
      $('imReceipt').dataset.name = h.beneficiary || '';
      if (!lines.length) { el().innerHTML = '<div class="state">' + ic('inbox') + 'No lines on this receipt</div>'; return; }
      var tot = lines.reduce(function (s, l) { return s + (+l.qty || 0) * (+l.unit || 0); }, 0);
      el().innerHTML = '<div class="inv-lines-wrap"><table class="inv-lines"><thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Unit</th><th class="num">Total</th></tr></thead><tbody>' +
        lines.map(function (l) { return '<tr><td>' + esc(l.desc) + '</td><td class="num">' + nf.format(+l.qty || 0) + '</td><td class="num">' + nf2.format(+l.unit || 0) + '</td><td class="num">' + nf2.format((+l.qty || 0) * (+l.unit || 0)) + '</td></tr>'; }).join('') +
        '</tbody><tfoot><tr><td colspan="3">Receipt lines total</td><td class="num">' + nf2.format(tot) + '</td></tr></tfoot></table></div>';
      var diff = Math.round((tot - r.amount) * 100) / 100;
      if (Math.abs(diff) >= 1) el().insertAdjacentHTML('beforeend', '<div class="inv-note">' + ic('info') + '<span>Lines total is <b>' + nf2.format(Math.abs(diff)) + '</b> ' + (diff > 0 ? 'more' : 'less') + ' than the Irembo amount. The Irembo amount counts only what the patient pays (insured items and cancelled lines are left out, MUSA ambulance is charged at 10%); the lines above show every named item on the receipt, and items with no name in the tariff are not listed.</span></div>');
    }).catch(function (e) {
      if (my !== mseq) return;
      $('imName').textContent = '–';
      el().innerHTML = '<div class="state error">' + ic('alert') + '<span>Could not load the receipt lines. ' + esc(e.message) + '</span></div>';
    });
  }

  /* The page sits in an iframe that grows to its content, so a fixed overlay
     would centre on the whole (tall) frame. Pin it to the part of the frame
     that is visible in the Cashier window instead. */
  function placeOverlay() {
    var fe = null; try { fe = window.frameElement; } catch (e) {}
    if (!fe) { modal.style.top = ''; modal.style.height = ''; modal.style.bottom = ''; return; }
    var r = fe.getBoundingClientRect(), vh = window.parent.innerHeight;
    var top = Math.max(0, -r.top), h = Math.min(r.bottom, vh) - Math.max(r.top, 0);
    modal.style.top = top + 'px'; modal.style.height = Math.max(200, h) + 'px'; modal.style.bottom = 'auto';
  }
  function onParentScroll() { if (modal.classList.contains('open')) placeOverlay(); }
  try { window.parent.addEventListener('scroll', onParentScroll, { passive: true }); window.parent.addEventListener('resize', onParentScroll); } catch (e) {}

  function showModal() {
    placeOverlay();
    if (!modal.classList.contains('open')) {
      modal.classList.add('open'); modal.setAttribute('aria-hidden', 'false'); document.body.classList.add('modal-open');
      Icons.hydrate(modal);
      setTimeout(function () { modal.querySelector('.close-btn').focus(); }, 30);
    }
  }
  function closeModal() {
    if (!modal.classList.contains('open')) return;
    modal.classList.remove('open'); modal.setAttribute('aria-hidden', 'true'); document.body.classList.remove('modal-open');
    openReceipt = null; mseq++;
    document.querySelectorAll('#invBody tr.current').forEach(function (t) { t.classList.remove('current'); });
    if (lastFocus && document.contains(lastFocus)) lastFocus.focus();
  }
  function step(d) {
    var i = viewList.indexOf(byReceipt(openReceipt)), n = viewList[i + d]; if (!n) return;
    var st = pager.state();                       // keep the table on the page that holds the invoice
    if (st.size) { var want = Math.floor((i + d) / st.size) + 1; if (want !== st.page) { pager.go(want); renderTable(); } }
    openInvoice(n.receipt);
  }

  modal.addEventListener('click', function (e) {
    if (e.target === modal || e.target.closest('[data-close]')) return closeModal();
    var g = e.target.closest('[data-goto]'); if (g) return openInvoice(g.dataset.goto);
    var c = e.target.closest('.copy');
    if (c) { var txt = c.dataset.copy, done = function () { c.innerHTML = ic('check'); setTimeout(function () { c.innerHTML = ic('clipboard'); }, 1200); };
      if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(txt).then(done, function () {});
      else { var t = document.createElement('textarea'); t.value = txt; document.body.appendChild(t); t.select(); try { document.execCommand('copy'); done(); } catch (x) {} t.remove(); } }
  });
  $('imPrev').addEventListener('click', function () { step(-1); });
  $('imNext').addEventListener('click', function () { step(1); });
  $('imReceipt').addEventListener('click', function () {
    var r = byReceipt(openReceipt); if (!r) return;
    window.open('receipt_copy.php?receipt=' + encodeURIComponent(r.receipt) + '&client_id=' + encodeURIComponent(r.client) + '&cname=' + encodeURIComponent(this.dataset.name || ''), 'receiptPrint', 'width=800,height=700,scrollbars=yes');
  });
  document.addEventListener('keydown', function (e) {
    if (!modal.classList.contains('open')) return;
    if (e.key === 'Escape') { e.preventDefault(); closeModal(); }
    else if (e.key === 'ArrowLeft' && !$('imPrev').disabled) step(-1);
    else if (e.key === 'ArrowRight' && !$('imNext').disabled) step(1);
    else if (e.key === 'Tab') {   // keep focus inside the dialog
      var f = Array.prototype.filter.call(modal.querySelectorAll('button, [href], [tabindex]:not([tabindex="-1"])'), function (x) { return !x.disabled && x.offsetParent; });
      if (!f.length) return; var a = f[0], z = f[f.length - 1];
      if (e.shiftKey && document.activeElement === a) { e.preventDefault(); z.focus(); } else if (!e.shiftKey && document.activeElement === z) { e.preventDefault(); a.focus(); }
    }
  });

  $('printBtn').addEventListener('click', function () { window.print(); });
  var saved = null;
  window.addEventListener('beforeprint', function () {
    var n = new Date(); $('printStamp').textContent = 'Printed ' + dmy(iso(n)) + ' ' + pad(n.getHours()) + ':' + pad(n.getMinutes());
    saved = { q: $('find').value, k: sortKey, d: sortDir }; $('find').value = ''; sortKey = null; pager.all(true); renderTable();
  });
  window.addEventListener('afterprint', function () { if (!saved) return; $('find').value = saved.q; sortKey = saved.k; sortDir = saved.d; saved = null; pager.all(false); renderTable(); });

  $('csvBtn').addEventListener('click', function () {
    if (!rows.length) return;
    var q = function (s) { s = String(s); return /[",\n;]/.test(s) ? '"' + s.replace(/"/g, '""') + '"' : s; };
    var lines = [['Date', 'Time', 'Irembo invoice', 'Receipt', 'Patient ID', 'Amount (RWF)']].concat(rows.map(function (r) { return [r.date, r.time, r.invoice, r.receipt, r.client, r.amount]; }));
    lines.push(['', '', '', '', 'TOTAL', +summary.gross_revenue || 0]);
    var blob = new Blob(['﻿' + lines.map(function (l) { return l.map(q).join(','); }).join('\r\n')], { type: 'text/csv;charset=utf-8' });
    var a = document.createElement('a'); a.href = URL.createObjectURL(blob);
    a.download = 'irembo-invoices_' + $('p1').value + '_' + $('p2').value + '.csv';
    document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
  });

  /* ---------- start: today, like before ---------- */
  var r = presetRange('today'); $('p1').value = r[0]; $('p2').value = r[1];
  markPreset(); load();
})();
</script>
</body>
</html>
