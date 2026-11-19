<?php
/* =============================================================================
   journal/deleted_report.php — Deleted items / cancelled receipts of a day
   -----------------------------------------------------------------------------
   Same API as before: ../app/api/cashier/analysis/deleted_report_api.php?action=list&p1=
   Totals shown on the page are summed from the rows returned, so they always
   match the list (the API's own total counts cancelled receipts only).
   No Bootstrap / CDN / popup print. Previous version: deleted_report.php.2026-09-26.bak
   ============================================================================= */
session_start();

if (empty($_SESSION['valid_user'])) {
    header("Location: ../login.php");
    exit;
}
$v = '20260926a';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Deleted Items · Medisoft</title>
<link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon">
<link rel="stylesheet" href="../assets/ui/css/variables.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/base.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/components.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/reports.css?v=<?= $v ?>">
<style>
  .strip .st.canc .val { color: var(--danger); }
  .strip .st.pre .val { color: var(--warning); }
  .status-tabs { display: flex; gap: 4px; flex-wrap: wrap; }
  .status-tab { padding: 4px 9px; border-radius: var(--r-pill); font-size: 11.5px; color: var(--muted); cursor: pointer; border: 1px solid transparent; display: inline-flex; gap: 6px; align-items: center; }
  .status-tab:hover { background: var(--gray-bg); }
  .status-tab.active { background: var(--primary-light); color: var(--primary-dark); font-weight: 600; }
  .status-tab .pill-count { background: var(--gray-bg); padding: 0 6px; border-radius: 8px; font-size: 10.5px; font-weight: 600; }
  .status-tab.active .pill-count { background: var(--primary); color: #fff; }
  table.inc td .sub { display: block; font-size: 11px; color: var(--muted); }
  .badge.canc { background: var(--danger-bg); color: var(--danger); }
  .badge.pre { background: var(--warning-bg); color: var(--warning); }
  .badge.type { background: var(--gray-bg); color: var(--text); text-transform: lowercase; }
  td.reason { max-width: 260px; font-size: 11.5px; color: var(--muted); }
  td.reason .txt { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
  td.reason .txt.open { display: block; }
  td.reason button { border: 0; background: none; color: var(--primary); font-size: 11px; padding: 0; cursor: pointer; }
  .print-title { display: none; }
  @media print {
    @page { size: A4 landscape; margin: 10mm; }
    .print-title { display: flex; justify-content: space-between; border-bottom: 2px solid #000; padding-bottom: 6px; margin-bottom: 10px; }
    .print-title h1 { font-size: 15px; }
    .print-title .meta { font-size: 10px; text-align: right; }
    .strip { display: flex !important; border: 1px solid #555; }
    .strip .val { color: #000 !important; }
    .status-tabs, td.reason button { display: none !important; }
    td.reason .txt { display: block; }
    .badge { border: 1px solid #555; background: none !important; color: #000 !important; padding: 0 4px; }
  }
</style>
</head>
<body>

<div class="standalone-only"><h1>Deleted items</h1></div>
<div class="print-title"><div><h1>DELETED ITEMS AND CANCELLED RECEIPTS · <span id="printDate"></span></h1></div><div class="meta"><div id="printStamp"></div><div id="printFilter"></div></div></div>

<div class="period-bar" role="group" aria-label="Day">
  <div class="seg-tabs" id="dayPresets">
    <div class="seg-tab active" data-preset="today" tabindex="0">Today</div>
    <div class="seg-tab" data-preset="yesterday" tabindex="0">Yesterday</div>
  </div>
  <div class="dates"><label class="sr-only" for="day">Date</label><input type="date" id="day"></div>
  <span class="cmp" id="dayLabel"></span>
  <button class="btn small ml-auto standalone-only" id="refreshBtn"><span class="h-icon" data-icon="refresh"></span> Refresh</button>
</div>

<div id="alerts"></div>

<div class="strip">
  <div class="st" id="s-rows"><div class="lbl">Lines</div><div class="val">–</div></div>
  <div class="st canc" id="s-canc" title="Receipts cancelled by the cashier, with a reason"><div class="lbl">Cancelled receipts</div><div class="val">–</div></div>
  <div class="st pre" id="s-pre" title="Items removed before a receipt was printed"><div class="lbl">Deleted before receipt</div><div class="val">–</div></div>
  <div class="st" id="s-due" title="TM + items not covered by insurance, on the lines listed"><div class="lbl">Amount to be paid</div><div class="val">–</div></div>
</div>

<section class="box">
  <div class="box-head">
    <h3>Deleted items</h3><span class="sub" id="meta"></span>
    <div class="tools no-print">
      <div class="status-tabs" id="tabs">
        <div class="status-tab active" data-f="all">All <span class="pill-count" data-n="all">0</span></div>
        <div class="status-tab" data-f="canc">Cancelled receipt <span class="pill-count" data-n="canc">0</span></div>
        <div class="status-tab" data-f="pre">Deleted before receipt <span class="pill-count" data-n="pre">0</span></div>
      </div>
      <label class="find"><span class="h-icon" data-icon="search"></span><input id="find" type="search" placeholder="Patient, code, item, user, reason…" aria-label="Find"></label>
      <button class="btn small" id="csvBtn" title="Download as CSV (Excel)"><span class="h-icon" data-icon="download"></span> CSV</button>
      <button class="btn small" id="printBtn"><span class="h-icon" data-icon="print"></span> Print</button>
    </div>
  </div>
  <div class="tbl-wrap">
    <table class="inc" id="tbl">
      <thead><tr>
        <th class="nosort">#</th>
        <th data-sort="time">Time <span class="ar">↕</span></th>
        <th data-sort="name">Patient <span class="ar">↕</span></th>
        <th class="nosort">Item</th>
        <th class="num" data-sort="total">Total <span class="ar">↕</span></th>
        <th class="num" data-sort="due">To pay <span class="ar">↕</span></th>
        <th class="nosort">Status</th>
        <th class="nosort">Reason</th>
        <th data-sort="user">User <span class="ar">↕</span></th>
      </tr></thead>
      <tbody id="body"></tbody>
      <tfoot id="foot"></tfoot>
    </table>
  </div>
  <div class="no-print" id="pager"></div>
</section>

<script src="../assets/ui/js/icons.js?v=<?= $v ?>"></script>
<script src="../assets/ui/js/pager.js?v=<?= $v ?>"></script>
<script>
(function () {
  'use strict';
  var API = '../app/api/cashier/analysis/deleted_report_api.php';
  var $ = function (id) { return document.getElementById(id); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var ic = function (n) { return Icons.svg(n); };
  if (window.self !== window.top) document.body.classList.add('framed');

  var nf = new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 });
  function money(v) { return nf.format(Math.round((+v || 0) * 100) / 100); }
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function iso(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
  function parse(s) { var p = String(s).slice(0, 10).split('-'); return new Date(+p[0], +p[1] - 1, +p[2]); }
  var MON = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  var WD = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
  function human(s) { var d = parse(s); return d.getDate() + ' ' + MON[d.getMonth()] + ' ' + d.getFullYear(); }
  function today() { var t = new Date(); t.setHours(0, 0, 0, 0); return t; }
  var rwf = function (v) { return money(v) + '<small>RWF</small>'; };

  function getJSON(p) {
    var q = '?' + Object.keys(p).map(function (k) { return k + '=' + encodeURIComponent(p[k]); }).join('&');
    var ctl = 'AbortController' in window ? new AbortController() : null;
    var t = setTimeout(function () { if (ctl) ctl.abort(); }, 30000);
    return fetch(API + q, { credentials: 'same-origin', signal: ctl ? ctl.signal : undefined })
      .then(function (r) { clearTimeout(t); return r.text().then(function (txt) { var j; try { j = JSON.parse(txt); } catch (e) { throw new Error(r.ok ? 'Unexpected response from the server' : 'Server error ' + r.status); } return j; }); },
            function (e) { clearTimeout(t); throw e.name === 'AbortError' ? new Error('The server took too long to answer') : e; });
  }
  function stat(id, v, state) { var c = $(id); c.classList.toggle('is-loading', state === 'loading'); c.querySelector('.val').innerHTML = v; }
  function setAlert(html) { $('alerts').innerHTML = html ? '<div class="alert-box danger">' + ic('alert') + '<div>' + html + '</div></div>' : ''; }

  var date = iso(today());
  function markDay() {
    var t = iso(today()), y = new Date(today()); y.setDate(y.getDate() - 1); y = iso(y);
    document.querySelectorAll('#dayPresets .seg-tab').forEach(function (el) { el.classList.toggle('active', (el.dataset.preset === 'today' && date === t) || (el.dataset.preset === 'yesterday' && date === y)); });
    $('day').value = date; var d = parse(date);
    $('dayLabel').innerHTML = '<b>' + WD[d.getDay()] + ' ' + human(date) + '</b>'; $('printDate').textContent = human(date).toUpperCase();
  }
  function setDay(d) { date = d; markDay(); load(); }
  document.querySelectorAll('#dayPresets .seg-tab').forEach(function (el) {
    var go = function () { var d = today(); if (el.dataset.preset === 'yesterday') d.setDate(d.getDate() - 1); setDay(iso(d)); };
    el.addEventListener('click', go); el.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(); } });
  });
  $('day').addEventListener('change', function () { if (this.value) setDay(this.value); });
  $('refreshBtn').addEventListener('click', load);

  var rows = [], filter = 'all', sortKey = null, sortDir = 1, seq = 0;
  var pager = Pager.create($('pager'), { sizes: [15, 25, 50, 100, 0], size: 15, storeKey: 'deleted.rows', onChange: render, scrollTo: '.tbl-wrap' });

  function load() {
    var my = ++seq; setAlert('');
    ['s-rows', 's-canc', 's-pre', 's-due'].forEach(function (k) { stat(k, '…', 'loading'); });
    $('body').innerHTML = '<tr><td colspan="9"><div class="skel"></div><div class="skel"></div><div class="skel"></div></td></tr>';
    $('foot').innerHTML = ''; $('meta').textContent = '';
    getJSON({ action: 'list', p1: date }).then(function (res) {
      if (my !== seq) return;
      if (!res || !res.ok || !res.data) throw new Error((res && (res.error || res.message)) || 'Report unavailable');
      rows = (res.data.rows || []).map(function (r) {
        var st = String(r.status || ''), canc = /cancel/i.test(st), ad = String(r.action_date || '');
        return { code: String(r.code || ''), name: String(r.beneficiary || ''), insurance: String(r.insurance || ''), item: String(r.item_name || ''), type: String(r.type || ''),
                 total: +r.row_total || 0, due: +r.total_to_be_paid || 0, kind: canc ? 'canc' : 'pre', status: st, reason: String(r.reason || ''), user: String(r.user || ''),
                 time: ad.length > 10 ? ad.slice(11, 16) : '', date: ad.slice(0, 10) };
      });
      var canc = rows.filter(function (r) { return r.kind === 'canc'; }).length, due = rows.reduce(function (s, r) { return s + r.due; }, 0);
      stat('s-rows', nf.format(rows.length)); stat('s-canc', nf.format(canc)); stat('s-pre', nf.format(rows.length - canc)); stat('s-due', rwf(due));
      var cnt = { all: rows.length, canc: canc, pre: rows.length - canc };
      document.querySelectorAll('#tabs [data-n]').forEach(function (el) { el.textContent = cnt[el.dataset.n]; });
      $('meta').textContent = rows.length ? rows.length + ' line' + (rows.length === 1 ? '' : 's') : 'nothing deleted';
      pager.reset(); render();
    }).catch(function (e) {
      if (my !== seq) return;
      rows = [];
      ['s-rows', 's-canc', 's-pre', 's-due'].forEach(function (k) { stat(k, '–'); });
      $('body').innerHTML = '<tr><td colspan="9"><div class="state error">' + ic('alert') + '<span>Could not load the report. ' + esc(e.message) + '</span><button class="btn small" type="button" id="retry">' + ic('refresh') + ' Retry</button></div></td></tr>';
      $('retry').addEventListener('click', load);
      setAlert('<b>Report not loaded.</b> ' + esc(e.message) + ' Figures shown as – are unknown, not zero.');
    });
  }
  function hl(text, q) {
    var t = esc(text); if (!q) return t;
    var i = text.toLowerCase().indexOf(q); if (i < 0) return t;
    return esc(text.slice(0, i)) + '<mark>' + esc(text.slice(i, i + q.length)) + '</mark>' + esc(text.slice(i + q.length));
  }
  function render() {
    var q = $('find').value.trim().toLowerCase(), body = $('body');
    if (!rows.length) { body.innerHTML = '<tr><td colspan="9"><div class="state">' + ic('check') + 'Nothing deleted or cancelled on ' + esc(human(date)) + '</div></td></tr>'; $('foot').innerHTML = ''; pager.slice(0); return; }
    var list = rows.filter(function (r) {
      if (filter !== 'all' && r.kind !== filter) return false;
      return !q || (r.name + ' ' + r.code + ' ' + r.item + ' ' + r.user + ' ' + r.reason).toLowerCase().indexOf(q) > -1;
    });
    if (sortKey) list.sort(function (a, b) { var x = a[sortKey], y = b[sortKey]; return (x < y ? -1 : x > y ? 1 : 0) * sortDir; });
    var pg = pager.slice(list.length);
    body.innerHTML = list.length ? list.slice(pg.from, pg.to).map(function (r, k) {
      return '<tr><td class="idx">' + (pg.offset + k + 1) + '</td><td class="nowrap">' + (r.time || '—') + (r.date && r.date !== date ? '<span class="sub">' + esc(r.date) + '</span>' : '') + '</td>' +
        '<td>' + hl(r.name || '—', q) + '<span class="sub">Code ' + hl(r.code, q) + (r.insurance ? ' · ' + esc(r.insurance) : '') + '</span></td>' +
        '<td>' + hl(r.item || '—', q) + (r.type ? '<span class="sub"><span class="badge type">' + esc(r.type) + '</span></span>' : '') + '</td>' +
        '<td class="num">' + money(r.total) + '</td><td class="num amt">' + money(r.due) + '</td>' +
        '<td><span class="badge ' + r.kind + '">' + esc(r.kind === 'canc' ? 'Cancelled receipt' : 'Deleted before receipt') + '</span></td>' +
        '<td class="reason">' + (r.reason ? '<div class="txt">' + hl(r.reason, q) + '</div>' + (r.reason.length > 90 ? '<button type="button" data-more>more</button>' : '') : '<span class="muted">—</span>') + '</td>' +
        '<td class="small">' + hl(r.user || '—', q) + '</td></tr>';
    }).join('') : '<tr><td colspan="9"><div class="state">' + ic('search') + 'Nothing matches</div></td></tr>';
    var tot = list.reduce(function (s, r) { return s + r.total; }, 0), due = list.reduce(function (s, r) { return s + r.due; }, 0);
    $('foot').innerHTML = '<tr><td></td><td colspan="3">' + (q || filter !== 'all' ? 'Shown (' + list.length + ')' : 'TOTAL TO BE PAID · ' + rows.length + ' lines') + '</td><td class="num">' + money(tot) + '</td><td class="num">' + money(due) + '</td><td colspan="3"></td></tr>';
    $('printFilter').textContent = (filter === 'all' ? 'All' : filter === 'canc' ? 'Cancelled receipts' : 'Deleted before receipt') + (q ? ' · matching “' + q + '”' : '');
    document.querySelectorAll('#tbl thead th[data-sort]').forEach(function (th) { th.classList.toggle('sorted', th.dataset.sort === sortKey); th.querySelector('.ar').textContent = th.dataset.sort === sortKey ? (sortDir > 0 ? '↑' : '↓') : '↕'; });
  }
  $('body').addEventListener('click', function (e) { var m = e.target.closest('[data-more]'); if (!m) return; var t = m.previousElementSibling; t.classList.toggle('open'); m.textContent = t.classList.contains('open') ? 'less' : 'more'; });
  $('tabs').addEventListener('click', function (e) { var t = e.target.closest('.status-tab'); if (!t) return; filter = t.dataset.f; document.querySelectorAll('#tabs .status-tab').forEach(function (x) { x.classList.toggle('active', x === t); }); pager.reset(); render(); });
  $('find').addEventListener('input', function () { pager.reset(); render(); });
  document.querySelectorAll('#tbl thead th[data-sort]').forEach(function (th) {
    th.addEventListener('click', function () {
      var k = th.dataset.sort, asc = k === 'name' || k === 'user' || k === 'time';
      if (sortKey !== k) { sortKey = k; sortDir = asc ? 1 : -1; } else if (sortDir === (asc ? 1 : -1)) sortDir = -sortDir; else sortKey = null;
      pager.reset(); render();
    });
  });
  $('csvBtn').addEventListener('click', function () {
    if (!rows.length) return;
    var q = function (s) { s = String(s); return /[",\n;]/.test(s) ? '"' + s.replace(/"/g, '""') + '"' : s; };
    var lines = [['Date', 'Time', 'Code', 'Patient', 'Insurance', 'Item', 'Type', 'Total', 'To pay', 'Status', 'Reason', 'User']]
      .concat(rows.map(function (r) { return [r.date, r.time, r.code, r.name, r.insurance, r.item, r.type, r.total, r.due, r.status, r.reason, r.user]; }));
    var blob = new Blob(['﻿' + lines.map(function (l) { return l.map(q).join(','); }).join('\r\n')], { type: 'text/csv;charset=utf-8' });
    var a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'deleted-items_' + date + '.csv';
    document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
  });
  $('printBtn').addEventListener('click', function () { window.print(); });
  window.addEventListener('beforeprint', function () { var n = new Date(); $('printStamp').textContent = 'Printed ' + human(iso(n)) + ' ' + pad(n.getHours()) + ':' + pad(n.getMinutes()); pager.all(true); render(); });
  window.addEventListener('afterprint', function () { pager.all(false); render(); });

  markDay(); load();
})();
</script>
</body>
</html>
