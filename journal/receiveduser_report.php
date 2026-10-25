<?php
/* =============================================================================
   journal/receiveduser_report.php — Patients received per user, with the cash
   -----------------------------------------------------------------------------
   Same API as before: ../app/api/cashier/analysis/receiveduser_report_api.php
     ?mode=users                 users who have handled receipts
     ?user_id=N[&date=YYYY-MM-DD] patients received by that user (date optional)
   No Bootstrap / CDN. Previous version: receiveduser_report.php.2026-09-26.bak
   ============================================================================= */
session_start();

if (empty($_SESSION['valid_user'])) {
    header("Location: ../login.php");
    exit;
}
$v = '20260927a';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Received Clients · Medisoft</title>
<link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon">
<link rel="stylesheet" href="../assets/ui/css/variables.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/base.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/components.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/reports.css?v=<?= $v ?>">
<style>
  .period-bar .sel { border: 1px solid var(--border); border-radius: var(--r-sm); padding: 4px 8px; font-size: 12px; background: var(--surface); min-width: 220px; max-width: 320px; }
  .period-bar .sel:focus { outline: none; border-color: var(--primary); box-shadow: var(--focus-ring); }
  .period-bar .dates.off { opacity: .45; }
  .strip .st.amt .val { color: var(--primary); }
  table.inc td .sub { display: block; font-size: 11px; color: var(--muted); }
  .badge.svc { background: var(--info-bg); color: var(--info); }
  .badge.svc.unk { background: var(--gray-bg); color: var(--muted); }
  .svc-list { display: flex; gap: 6px; flex-wrap: wrap; font-size: 11px; color: var(--muted); }
  .svc-list span b { color: var(--text); }
  .print-title { display: none; }
  .empty-pick { padding: 40px 12px; }
  @media print {
    @page { size: A4 portrait; margin: 10mm; }
    .print-title { display: flex; justify-content: space-between; border-bottom: 2px solid #000; padding-bottom: 6px; margin-bottom: 10px; }
    .print-title h1 { font-size: 15px; }
    .print-title .meta { font-size: 10px; text-align: right; }
    .strip { display: flex !important; border: 1px solid #555; }
    .strip .val { color: #000 !important; }
    .badge { border: 1px solid #555; background: none !important; color: #000 !important; padding: 0 4px; }
  }
</style>
</head>
<body>

<div class="standalone-only"><h1>Received clients</h1></div>
<div class="print-title"><div><h1>PATIENTS RECEIVED BY <span id="printUser"></span></h1></div><div class="meta"><div id="printDate"></div><div id="printStamp"></div></div></div>

<div class="period-bar" role="group" aria-label="User and day">
  <label class="sr-only" for="user">User</label>
  <select id="user" class="sel"><option value="">Loading users…</option></select>
  <div class="seg-tabs" id="dayPresets">
    <div class="seg-tab active" data-preset="today" tabindex="0">Today</div>
    <div class="seg-tab" data-preset="yesterday" tabindex="0">Yesterday</div>
    <div class="seg-tab" data-preset="all" tabindex="0">All dates</div>
  </div>
  <div class="dates"><label class="sr-only" for="day">Date</label><input type="date" id="day"></div>
  <span class="cmp" id="dayLabel"></span>
  <button class="btn small ml-auto standalone-only" id="refreshBtn"><span class="h-icon" data-icon="refresh"></span> Refresh</button>
</div>

<div id="alerts"></div>

<div class="strip">
  <div class="st" id="s-pat" title="Distinct patients handled by this user"><div class="lbl">Patients received</div><div class="val">–</div></div>
  <div class="st amt" id="s-amt" title="Cash paid by those patients (items not covered by insurance)"><div class="lbl">Caisse</div><div class="val">–</div></div>
  <div class="st" id="s-avg" title="Caisse ÷ patients"><div class="lbl">Average per patient</div><div class="val">–</div></div>
  <div class="st" id="s-svc"><div class="lbl">Services</div><div class="val">–</div></div>
</div>

<section class="box">
  <div class="box-head">
    <h3>Patients received</h3><span class="sub" id="meta"></span>
    <div class="tools no-print">
      <label class="find"><span class="h-icon" data-icon="search"></span><input id="find" type="search" placeholder="Name, ID, service…" aria-label="Find patient"></label>
      <button class="btn small" id="csvBtn" title="Download as CSV (Excel)"><span class="h-icon" data-icon="download"></span> CSV</button>
      <button class="btn small" id="printBtn"><span class="h-icon" data-icon="print"></span> Print</button>
    </div>
  </div>
  <div class="tbl-wrap">
    <table class="inc" id="tbl">
      <thead><tr>
        <th class="nosort">#</th>
        <th data-sort="name">Patient <span class="ar">↕</span></th>
        <th class="num" data-sort="age">Age <span class="ar">↕</span></th>
        <th data-sort="service">Service <span class="ar">↕</span></th>
        <th data-sort="date">Date <span class="ar">↕</span></th>
        <th class="num" data-sort="amount">Amount paid (RWF) <span class="ar">↕</span></th>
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
  var API = '../app/api/cashier/analysis/receiveduser_report_api.php';
  var $ = function (id) { return document.getElementById(id); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var ic = function (n) { return Icons.svg(n); };
  if (window.self !== window.top) document.body.classList.add('framed');
  var NS = 'live:' + 'received:'; // live Medisoft namespace (page is always served by Medisoft PHP)

  var nf = new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 });
  function money(v) { return nf.format(Math.round((+v || 0) * 100) / 100); }
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function iso(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
  function parse(s) { var p = String(s).slice(0, 10).split('-'); return new Date(+p[0], +p[1] - 1, +p[2]); }
  var MON = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  var WD = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
  function human(s) { if (!s) return ''; var d = parse(s); return d.getDate() + ' ' + MON[d.getMonth()] + ' ' + d.getFullYear(); }
  function today() { var t = new Date(); t.setHours(0, 0, 0, 0); return t; }
  var rwf = function (v) { return money(v) + '<small>RWF</small>'; };

  function getJSON(p, ms) {
    var q = '?' + Object.keys(p).map(function (k) { return k + '=' + encodeURIComponent(p[k]); }).join('&');
    var ctl = 'AbortController' in window ? new AbortController() : null;
    var t = setTimeout(function () { if (ctl) ctl.abort(); }, ms || 45000);
    return fetch(API + q, { credentials: 'same-origin', signal: ctl ? ctl.signal : undefined })
      .then(function (r) { clearTimeout(t); return r.text().then(function (txt) { var j; try { j = JSON.parse(txt); } catch (e) { throw new Error(r.ok ? 'Unexpected response from the server' : 'Server error ' + r.status); } return j; }); },
            function (e) { clearTimeout(t); throw e.name === 'AbortError' ? new Error('The server took too long to answer') : e; });
  }
  function stat(id, v, state) { var c = $(id); c.classList.toggle('is-loading', state === 'loading'); c.querySelector('.val').innerHTML = v; }
  function setAlert(html) { $('alerts').innerHTML = html ? '<div class="alert-box danger">' + ic('alert') + '<div>' + html + '</div></div>' : ''; }

  /* ---------- user + day ---------- */
  var state = { user: '', userName: '', date: iso(today()), all: false };
  try { state.user = localStorage.getItem(NS + 'user') || ''; } catch (e) {}
  function markDay() {
    var t = iso(today()), y = new Date(today()); y.setDate(y.getDate() - 1); y = iso(y);
    document.querySelectorAll('#dayPresets .seg-tab').forEach(function (el) {
      var k = el.dataset.preset; el.classList.toggle('active', state.all ? k === 'all' : (k === 'today' && state.date === t) || (k === 'yesterday' && state.date === y));
    });
    $('day').value = state.date; $('day').closest('.dates').classList.toggle('off', state.all);
    var d = parse(state.date); $('dayLabel').innerHTML = state.all ? '<b>All dates</b> · whole history, can take a minute' : '<b>' + WD[d.getDay()] + ' ' + human(state.date) + '</b>';
    $('printDate').textContent = state.all ? 'All dates' : 'Date: ' + human(state.date);
  }
  document.querySelectorAll('#dayPresets .seg-tab').forEach(function (el) {
    var go = function () { var k = el.dataset.preset; state.all = k === 'all'; if (!state.all) { var d = today(); if (k === 'yesterday') d.setDate(d.getDate() - 1); state.date = iso(d); } markDay(); load(); };
    el.addEventListener('click', go); el.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(); } });
  });
  $('day').addEventListener('change', function () { if (this.value) { state.date = this.value; state.all = false; markDay(); load(); } });
  $('user').addEventListener('change', function () { state.user = this.value; state.userName = this.options[this.selectedIndex].text; try { localStorage.setItem(NS + 'user', state.user); } catch (e) {} load(); });
  $('refreshBtn').addEventListener('click', load);

  function loadUsers() {
    getJSON({ mode: 'users' }).then(function (res) {
      if (!res || !res.ok) throw new Error((res && res.message) || 'Unavailable');
      var users = (res.data && res.data.users) || [], sel = $('user');
      sel.innerHTML = '<option value="">Choose a user…</option>' + users.map(function (u) { return '<option value="' + esc(u.id) + '">' + esc(u.fullname) + '</option>'; }).join('');
      if (state.user && users.some(function (u) { return String(u.id) === String(state.user); })) { sel.value = state.user; state.userName = sel.options[sel.selectedIndex].text; load(); }
      else { state.user = ''; render(); }
    }).catch(function (e) { $('user').innerHTML = '<option value="">Could not load users</option>'; setAlert('<b>Users not loaded.</b> ' + esc(e.message)); });
  }

  /* ---------- data ---------- */
  var rows = [], sortKey = null, sortDir = 1, seq = 0;
  var pager = Pager.create($('pager'), { sizes: [15, 25, 50, 100, 0], size: 15, storeKey: 'received.rows', onChange: render, scrollTo: '.tbl-wrap' });

  function load() {
    if (!state.user) { rows = []; render(); return; }
    var my = ++seq; setAlert('');
    ['s-pat', 's-amt', 's-avg', 's-svc'].forEach(function (k) { stat(k, '…', 'loading'); });
    $('body').innerHTML = '<tr><td colspan="6"><div class="skel"></div><div class="skel"></div><div class="skel"></div></td></tr>';
    $('foot').innerHTML = ''; $('meta').textContent = '';
    var p = { user_id: state.user }; if (!state.all) p.date = state.date;
    getJSON(p, state.all ? 180000 : 45000).then(function (res) {   // a user's whole history can take a minute or more
      if (my !== seq) return;
      if (!res || !res.ok || !res.data || !res.data.clients) throw new Error((res && res.message) || 'Report unavailable');
      rows = (res.data.clients.rows || []).map(function (r) {
        var age = r.age == null || r.age === '' ? null : +r.age;
        return { client: String(r.client_id || ''), name: String(r.names || ''), age: age != null && age >= 0 && age < 130 ? age : null, service: String(r.service || 'Unknown'), date: String(r.date || ''), amount: +r.amount_paid || 0 };
      });
      var sum = rows.reduce(function (s, r) { return s + r.amount; }, 0), svc = {};
      rows.forEach(function (r) { svc[r.service] = (svc[r.service] || 0) + 1; });
      var sk = Object.keys(svc).sort(function (a, b) { return svc[b] - svc[a]; });
      stat('s-pat', nf.format(rows.length)); stat('s-amt', rwf(sum)); stat('s-avg', rows.length ? rwf(sum / rows.length) : '–');
      stat('s-svc', nf.format(sk.length) + (sk.length ? '<small>' + esc(sk.slice(0, 2).map(function (s) { return s + ' ' + svc[s]; }).join(' · ')) + (sk.length > 2 ? ' …' : '') + '</small>' : ''));
      $('s-svc').title = sk.map(function (s) { return s + ': ' + svc[s]; }).join('\n');
      $('meta').textContent = rows.length ? rows.length + ' patient' + (rows.length === 1 ? '' : 's') + ' · ' + state.userName : 'none for ' + state.userName;
      pager.reset(); render();
    }).catch(function (e) {
      if (my !== seq) return;
      rows = [];
      ['s-pat', 's-amt', 's-avg', 's-svc'].forEach(function (k) { stat(k, '–'); });
      $('body').innerHTML = '<tr><td colspan="6"><div class="state error">' + ic('alert') + '<span>Could not load the report. ' + esc(e.message) + '</span><button class="btn small" type="button" id="retry">' + ic('refresh') + ' Retry</button></div></td></tr>';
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
    if (!state.user) { body.innerHTML = '<tr><td colspan="6"><div class="state empty-pick" style="flex-direction:column">' + ic('user') + '<div>Choose a user above to see the patients they received</div></div></td></tr>'; $('foot').innerHTML = ''; ['s-pat', 's-amt', 's-avg', 's-svc'].forEach(function (k) { stat(k, '–'); }); pager.slice(0); return; }
    if (!rows.length) { body.innerHTML = '<tr><td colspan="6"><div class="state">' + ic('inbox') + 'No patients received by ' + esc(state.userName) + (state.all ? '' : ' on ' + esc(human(state.date))) + '</div></td></tr>'; $('foot').innerHTML = ''; pager.slice(0); return; }
    var list = rows.filter(function (r) { return !q || (r.name + ' ' + r.client + ' ' + r.service).toLowerCase().indexOf(q) > -1; });
    if (sortKey) list.sort(function (a, b) { var x = a[sortKey], y = b[sortKey]; if (x == null) return 1; if (y == null) return -1; return (x < y ? -1 : x > y ? 1 : 0) * sortDir; });
    var pg = pager.slice(list.length);
    body.innerHTML = list.length ? list.slice(pg.from, pg.to).map(function (r, k) {
      return '<tr><td class="idx">' + (pg.offset + k + 1) + '</td><td>' + hl(r.name || '—', q) + '<span class="sub">ID ' + hl(r.client, q) + '</span></td>' +
        '<td class="num">' + (r.age == null ? '<span class="muted">—</span>' : r.age) + '</td>' +
        '<td><span class="badge svc' + (/^unknown$/i.test(r.service) ? ' unk' : '') + '">' + hl(r.service, q) + '</span></td>' +
        '<td class="nowrap">' + esc(human(r.date)) + '</td><td class="num amt">' + money(r.amount) + '</td></tr>';
    }).join('') : '<tr><td colspan="6"><div class="state">' + ic('search') + 'Nothing matches</div></td></tr>';
    var sum = list.reduce(function (s, r) { return s + r.amount; }, 0);
    $('foot').innerHTML = '<tr><td></td><td colspan="4">' + (q ? 'Matching (' + list.length + ')' : 'TOTAL · ' + rows.length + ' patients') + '</td><td class="num">' + money(sum) + '</td></tr>';
    $('printUser').textContent = (state.userName || '').toUpperCase();
    document.querySelectorAll('#tbl thead th[data-sort]').forEach(function (th) { th.classList.toggle('sorted', th.dataset.sort === sortKey); th.querySelector('.ar').textContent = th.dataset.sort === sortKey ? (sortDir > 0 ? '↑' : '↓') : '↕'; });
  }
  $('find').addEventListener('input', function () { pager.reset(); render(); });
  document.querySelectorAll('#tbl thead th[data-sort]').forEach(function (th) {
    th.addEventListener('click', function () {
      var k = th.dataset.sort, asc = k === 'name' || k === 'service';
      if (sortKey !== k) { sortKey = k; sortDir = asc ? 1 : -1; } else if (sortDir === (asc ? 1 : -1)) sortDir = -sortDir; else sortKey = null;
      pager.reset(); render();
    });
  });
  $('csvBtn').addEventListener('click', function () {
    if (!rows.length) return;
    var q = function (s) { s = String(s); return /[",\n;]/.test(s) ? '"' + s.replace(/"/g, '""') + '"' : s; };
    var lines = [['User', 'Patient ID', 'Patient', 'Age', 'Service', 'Date', 'Amount paid (RWF)']]
      .concat(rows.map(function (r) { return [state.userName, r.client, r.name, r.age == null ? '' : r.age, r.service, r.date, r.amount]; }));
    lines.push(['', '', '', '', '', 'TOTAL', rows.reduce(function (s, r) { return s + r.amount; }, 0)]);
    var blob = new Blob(['﻿' + lines.map(function (l) { return l.map(q).join(','); }).join('\r\n')], { type: 'text/csv;charset=utf-8' });
    var a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'received_' + state.userName.replace(/\W+/g, '-') + '_' + (state.all ? 'all' : state.date) + '.csv';
    document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
  });
  $('printBtn').addEventListener('click', function () { window.print(); });
  window.addEventListener('beforeprint', function () { var n = new Date(); $('printStamp').textContent = 'Printed ' + human(iso(n)) + ' ' + pad(n.getHours()) + ':' + pad(n.getMinutes()); pager.all(true); render(); });
  window.addEventListener('afterprint', function () { pager.all(false); render(); });

  markDay(); render(); loadUsers();
})();
</script>
</body>
</html>
