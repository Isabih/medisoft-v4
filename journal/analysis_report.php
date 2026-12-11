<?php
/* =============================================================================
   journal/analysis_report.php — Cashier analysis: not-paid items of a day
   -----------------------------------------------------------------------------
   Same API and figures as before:
     ../app/api/cashier/analysis/analysis_report_api.php?d=YYYY-MM-DD
   CLEAR still posts {code, date, loss=1} to ../details.php in a new tab, and is
   offered to accountant / titulaire / admin only (the old page never started
   the session, so the button never appeared for anyone).
   No jQuery / Bootstrap / CDN. Previous version: analysis_report.php.2026-09-26.bak
   ============================================================================= */
session_start();

if (empty($_SESSION['valid_user'])) {
    header("Location: ../login.php");
    exit;
}
$post = strtolower(trim((string)($_SESSION['post'] ?? '')));
require_once __DIR__ . '/../config/user_privileges.php';
$canClear = ms_can('cashier_clear_loss');   // 9 Dec 2026: privilege "Clear a loss" (role default: admin, accountant, titulaire, as before)
$v = '20260926a';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Analysis · Medisoft</title>
<link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon">
<link rel="stylesheet" href="../assets/ui/css/variables.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/base.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/components.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/reports.css?v=<?= $v ?>">
<style>
  .strip .st.loss .val { color: var(--danger); }
  .strip .st.cov .val { color: var(--success); }
  .status-tabs { display: flex; gap: 4px; flex-wrap: wrap; }
  .status-tab { padding: 4px 9px; border-radius: var(--r-pill); font-size: 11.5px; color: var(--muted); cursor: pointer; border: 1px solid transparent; display: inline-flex; gap: 6px; align-items: center; }
  .status-tab:hover { background: var(--gray-bg); }
  .status-tab.active { background: var(--primary-light); color: var(--primary-dark); font-weight: 600; }
  .status-tab .pill-count { background: var(--gray-bg); padding: 0 6px; border-radius: 8px; font-size: 10.5px; font-weight: 600; }
  .status-tab.active .pill-count { background: var(--primary); color: #fff; }
  table.inc td .sub { display: block; font-size: 11px; color: var(--muted); }
  /* 28 Nov 2026: unpaid debt of the patient, on one line (same message as the billing page) */
  .debt-line { display: inline-flex; align-items: center; gap: 5px; margin-top: 4px; padding: 3px 9px; border-left: 4px solid var(--danger, #dc2626);
    border-radius: 5px; background: var(--danger-bg, #fde8e8); color: var(--danger, #dc2626); font-size: 13px; white-space: nowrap; }
  .debt-line .sep { opacity: .6; }
  .debt-sum { display: flex; align-items: center; gap: 8px; margin: 0 0 10px; padding: 9px 12px; border-left: 5px solid var(--danger, #dc2626);
    border-radius: 6px; background: var(--danger-bg, #fde8e8); color: var(--danger, #dc2626); font-size: 14px; }
  .debt-sum a { color: inherit; font-weight: 600; text-decoration: underline; }
  table.inc td.items { max-width: 380px; min-width: 220px; }
  .it-list { font-size: 11.5px; color: var(--muted); line-height: 1.4; }
  .it-more { border: 0; background: none; color: var(--primary); font-size: 11px; padding: 0; cursor: pointer; }
  .covered { display: inline-flex; align-items: center; gap: 5px; font-size: 11.5px; color: var(--success); background: var(--success-bg); border-radius: var(--r-pill); padding: 2px 8px; }
  .covered .h-icon { width: 12px; height: 12px; }
  table.inc td.due { font-weight: 700; color: var(--danger); }
  table.inc td.due.zero { color: var(--muted); font-weight: 500; }
  .badge.ins { background: var(--gray-bg); color: var(--text); }
  .badge.musa { background: var(--success-bg); color: var(--success); }
  .badge.rssb { background: var(--info-bg); color: var(--info); }
  .badge.prive { background: var(--purple-bg); color: var(--purple); }
  .who { font-size: 11.5px; }
  .who span { display: block; }
  .clear-form { display: inline; }
  .noclear { font-size: 11px; color: var(--muted); }
  .print-title { display: none; }
  @media print {
    @page { size: A4 landscape; margin: 10mm; }
    .print-title { display: flex; justify-content: space-between; border-bottom: 2px solid #000; padding-bottom: 6px; margin-bottom: 10px; }
    .print-title h1 { font-size: 15px; }
    .print-title .meta { font-size: 10px; text-align: right; }
    .strip { display: flex !important; border: 1px solid #555; }
    .strip .val { color: #000 !important; }
    table.inc td.act, table.inc th.act, .it-more, .status-tabs { display: none !important; }
    .it-rest[hidden] { display: inline !important; }
    table.inc td.due { color: #000; }
    .badge, .covered { border: 1px solid #555; background: none !important; color: #000 !important; padding: 0 4px; }
  }
</style>
</head>
<body>

<div class="standalone-only"><h1>Cashier analysis</h1></div>
<div class="print-title"><div><h1>NOT PAID ITEMS OF <span id="printDate"></span></h1></div><div class="meta"><div id="printStamp"></div><div id="printFilter"></div></div></div>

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
<div id="debtSum" class="debt-sum" hidden></div>

<div class="strip">
  <div class="st loss" id="s-loss" title="Sum of what patients still have to pay (TM + items not covered by insurance)"><div class="lbl">Manquant (loss)</div><div class="val">–</div></div>
  <div class="st" id="s-owing" title="Patients with an amount still to pay"><div class="lbl">Patients owing</div><div class="val">–</div></div>
  <div class="st cov" id="s-cov" title="Patients whose items are all covered by insurance"><div class="lbl">Fully covered</div><div class="val">–</div></div>
  <div class="st" id="s-users" title="Staff who recorded the unpaid items"><div class="lbl">Users involved</div><div class="val">–</div></div>
</div>

<section class="box">
  <div class="box-head">
    <h3>Not paid items</h3><span class="sub" id="meta"></span>
    <div class="tools no-print">
      <div class="status-tabs" id="tabs">
        <div class="status-tab active" data-f="all">All <span class="pill-count" data-n="all">0</span></div>
        <div class="status-tab" data-f="owing">Owing <span class="pill-count" data-n="owing">0</span></div>
        <div class="status-tab" data-f="covered">Covered <span class="pill-count" data-n="covered">0</span></div>
      </div>
      <label class="find"><span class="h-icon" data-icon="search"></span><input id="find" type="search" placeholder="Patient, code, user…" aria-label="Find patient"></label>
      <button class="btn small" id="csvBtn" title="Download as CSV (Excel)"><span class="h-icon" data-icon="download"></span> CSV</button>
      <button class="btn small" id="printBtn"><span class="h-icon" data-icon="print"></span> Print</button>
    </div>
  </div>
  <div class="tbl-wrap">
    <table class="inc" id="tbl">
      <thead><tr>
        <th class="nosort">#</th>
        <th data-sort="name">Patient <span class="ar">↕</span></th>
        <th class="nosort">Insurance</th>
        <th class="nosort">Items not paid</th>
        <th class="nosort">User</th>
        <th class="num" data-sort="due">To be paid (RWF) <span class="ar">↕</span></th>
        <th class="act nosort"></th>
      </tr></thead>
      <tbody id="body"></tbody>
      <tfoot id="foot"></tfoot>
    </table>
  </div>
  <div class="no-print" id="pager"></div>
  <?php if (!$canClear): ?><div class="note no-print">Clearing a loss is done by the accountant, the titulaire or an administrator.</div><?php endif; ?>
</section>

<script src="../assets/ui/js/icons.js?v=<?= $v ?>"></script>
<script src="../assets/ui/js/pager.js?v=<?= $v ?>"></script>
<script>
(function () {
  'use strict';
  var API = '../app/api/cashier/analysis/analysis_report_api.php';
  var CAN_CLEAR = <?= $canClear ? 'true' : 'false' ?>;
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
    var t = setTimeout(function () { if (ctl) ctl.abort(); }, 60000);
    return fetch(API + q, { credentials: 'same-origin', signal: ctl ? ctl.signal : undefined })
      .then(function (r) { clearTimeout(t); return r.text().then(function (txt) { var j; try { j = JSON.parse(txt); } catch (e) { throw new Error(r.ok ? 'Unexpected response from the server' : 'Server error ' + r.status); } return j; }); },
            function (e) { clearTimeout(t); throw e.name === 'AbortError' ? new Error('The server took too long to answer') : e; });
  }
  function stat(id, v, state) { var c = $(id); c.classList.toggle('is-loading', state === 'loading'); c.querySelector('.val').innerHTML = v; }
  function setAlert(html) { $('alerts').innerHTML = html ? '<div class="alert-box danger">' + ic('alert') + '<div>' + html + '</div></div>' : ''; }

  /* ---------- day ---------- */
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

  /* ---------- data ---------- */
  var rows = [], filter = 'all', sortKey = null, sortDir = 1, seq = 0;
  var pager = Pager.create($('pager'), { sizes: [15, 25, 50, 100, 0], size: 15, storeKey: 'analysis.rows', onChange: render, scrollTo: '.tbl-wrap' });

  // Server lines look like "-Paracetamol(2x100)=200 (USER NAME)"; messages like "All items are covered by insurance (USER)".
  function parseLines(p) {
    var items = [], users = {}, msg = null;
    (p.items || []).forEach(function (line) {
      line = String(line || '');
      var m = /\s*\(([^()]*)\)\s*$/.exec(line), user = m ? m[1].trim() : '';
      if (user) users[user] = 1;
      var text = (m ? line.slice(0, m.index) : line).replace(/^-\s*/, '').trim();
      if (/covered by insurance|category 1|no extra payment/i.test(text)) { msg = text; return; }
      if (text) items.push(text);
    });
    if (p.message && !msg) msg = String(p.message);
    return { items: items, users: Object.keys(users), msg: msg };
  }

  function load() {
    var my = ++seq; setAlert('');
    ['s-loss', 's-owing', 's-cov', 's-users'].forEach(function (k) { stat(k, '…', 'loading'); });
    $('body').innerHTML = '<tr><td colspan="7"><div class="skel"></div><div class="skel"></div><div class="skel"></div></td></tr>';
    $('foot').innerHTML = ''; $('meta').textContent = ''; $('debtSum').hidden = true;
    getJSON({ d: date }).then(function (res) {
      if (my !== seq) return;
      if (!res || !res.ok || !res.data) throw new Error((res && res.message) || 'Report unavailable');
      rows = (res.data.patients || []).map(function (p) {
        var x = parseLines(p), due = +p.total_to_pay || 0;
        return { client: String(p.patient_id || ''), name: String(p.beneficiary || ''), insurance: String(p.insurance || ''), cat: p.categorie, date: String(p.date || date), due: due, items: x.items, users: x.users, msg: x.msg, owing: due > 0,
                 debt: +p.debt || 0, debts: Array.isArray(p.debts) ? p.debts : [] };
      });
      var withDebt = rows.filter(function (r) { return r.debt > 0; });
      var debtTotal = withDebt.reduce(function (s, r) { return s + r.debt; }, 0);
      $('debtSum').hidden = !withDebt.length;
      $('debtSum').innerHTML = withDebt.length ? '&#9888; <b>' + withDebt.length + (withDebt.length > 1 ? ' patients' : ' patient') + ' in this list ' + (withDebt.length > 1 ? 'have' : 'has') + ' a debt not paid: ' + money(debtTotal) + ' Frw</b> <span class="sep">&middot;</span> <a href="debts.php" target="_blank" rel="noopener">Open the Debts list</a>' : '';
      var loss = rows.reduce(function (s, r) { return s + (r.owing ? r.due : 0); }, 0);
      var owing = rows.filter(function (r) { return r.owing; }).length, covered = rows.length - owing;
      var users = {}; rows.forEach(function (r) { r.users.forEach(function (u) { users[u] = (users[u] || 0) + (r.owing ? r.due : 0); }); });
      var uk = Object.keys(users);
      stat('s-loss', rwf(loss)); stat('s-owing', nf.format(owing) + '<small>of ' + rows.length + '</small>'); stat('s-cov', nf.format(covered));
      stat('s-users', nf.format(uk.length) + '<small>staff</small>');
      $('s-users').title = uk.length ? uk.map(function (u) { return u + ': ' + money(users[u]) + ' RWF'; }).join('\n') : 'Staff who recorded the unpaid items';
      var cnt = { all: rows.length, owing: owing, covered: covered };
      document.querySelectorAll('#tabs [data-n]').forEach(function (el) { el.textContent = cnt[el.dataset.n]; });
      $('meta').textContent = rows.length ? rows.length + ' patient' + (rows.length === 1 ? '' : 's') + ' with unpaid orders' : 'nothing unpaid';
      pager.reset(); render();
    }).catch(function (e) {
      if (my !== seq) return;
      rows = [];
      ['s-loss', 's-owing', 's-cov', 's-users'].forEach(function (k) { stat(k, '–'); });
      $('body').innerHTML = '<tr><td colspan="7"><div class="state error">' + ic('alert') + '<span>Could not load the analysis. ' + esc(e.message) + '</span><button class="btn small" type="button" id="retry">' + ic('refresh') + ' Retry</button></div></td></tr>';
      $('retry').addEventListener('click', load);
      setAlert('<b>Analysis not loaded.</b> ' + esc(e.message) + ' Figures shown as – are unknown, not zero.');
    });
  }

  function insBadge(s) {
    var k = s.toLowerCase(), cls = k.indexOf('musa') > -1 ? 'musa' : k.indexOf('rssb') > -1 ? 'rssb' : k.indexOf('priv') > -1 ? 'prive' : 'ins';
    return s ? '<span class="badge ' + cls + '">' + esc(s) + '</span>' : '<span class="muted">—</span>';
  }
  function hl(text, q) {
    var t = esc(text); if (!q) return t;
    var i = text.toLowerCase().indexOf(q); if (i < 0) return t;
    return esc(text.slice(0, i)) + '<mark>' + esc(text.slice(i, i + q.length)) + '</mark>' + esc(text.slice(i + q.length));
  }
  /* one line: total still owed, then each debt with its date */
  function debtLine(r) {
    if (!(r.debt > 0)) return '';
    return '<span class="debt-line" title="' + esc(r.debts.map(function (d) { return human(d.date) + ': total ' + money(d.total) + ', paid ' + money(d.paid) + ', remaining ' + money(d.reste) + ' Frw'; }).join('\n')) + '">&#9888; <b>Debt not paid: ' + money(r.debt) + ' Frw</b>' +
      r.debts.map(function (d) { return '<span class="sep">&middot;</span>' + esc(human(d.date)) + ': <b>' + money(d.reste) + '</b> due'; }).join('') + '</span>';
  }
  function render() {
    var q = $('find').value.trim().toLowerCase(), body = $('body');
    if (!rows.length) { body.innerHTML = '<tr><td colspan="7"><div class="state">' + ic('check') + 'Nothing unpaid on ' + esc(human(date)) + '</div></td></tr>'; $('foot').innerHTML = ''; pager.slice(0); return; }
    var list = rows.filter(function (r) {
      if (filter === 'owing' && !r.owing) return false; if (filter === 'covered' && r.owing) return false;
      return !q || (r.name + ' ' + r.client + ' ' + r.users.join(' ')).toLowerCase().indexOf(q) > -1;
    });
    if (sortKey) list.sort(function (a, b) { var x = a[sortKey], y = b[sortKey]; return (x < y ? -1 : x > y ? 1 : 0) * sortDir; });
    var pg = pager.slice(list.length);
    body.innerHTML = list.length ? list.slice(pg.from, pg.to).map(function (r, k) {
      var it = r.msg && !r.items.length ? '<span class="covered">' + ic('check') + esc(r.msg) + '</span>'
        : '<div class="it-list">' + r.items.slice(0, 2).map(esc).join('<br>') + (r.items.length > 2 ? '<span class="it-rest" hidden><br>' + r.items.slice(2).map(esc).join('<br>') + '</span>' : '') + '</div>' +
          (r.items.length > 2 ? '<button class="it-more" type="button" data-more="' + (r.items.length - 2) + '">+ ' + (r.items.length - 2) + ' more</button>' : '');
      return '<tr><td class="idx">' + (pg.offset + k + 1) + '</td>' +
        '<td>' + hl(r.name || '—', q) + '<span class="sub">Code ' + hl(r.client, q) + '</span>' + debtLine(r) + '</td>' +
        '<td>' + insBadge(r.insurance) + (r.cat ? '<span class="sub">cat. ' + esc(r.cat) + '</span>' : '') + '</td>' +
        '<td class="items">' + it + '</td>' +
        '<td class="who">' + (r.users.length ? r.users.map(function (u) { return '<span>' + hl(u, q) + '</span>'; }).join('') : '<span class="muted">—</span>') + '</td>' +
        '<td class="num due' + (r.owing ? '' : ' zero') + '">' + money(r.due) + '</td>' +
        '<td class="act no-print">' + (CAN_CLEAR && r.owing ? '<form class="clear-form" action="../details.php" method="post" target="_blank"><input type="hidden" name="code" value="' + esc(r.client) + '"><input type="hidden" name="date" value="' + esc(r.date) + '"><input type="hidden" name="loss" value="1"><button class="btn small" type="submit" title="Open the patient file to clear this loss">' + ic('external') + ' Clear</button></form>' : '') + '</td></tr>';
    }).join('') : '<tr><td colspan="7"><div class="state">' + ic('search') + 'Nothing matches</div></td></tr>';
    var sum = list.reduce(function (s, r) { return s + (r.owing ? r.due : 0); }, 0);
    $('foot').innerHTML = '<tr><td></td><td colspan="4">' + (q || filter !== 'all' ? 'Shown (' + list.length + ')' : 'MANQUANT (LOSS) · ' + rows.length + ' patients') + '</td><td class="num">' + money(sum) + '</td><td></td></tr>';
    $('printFilter').textContent = (filter === 'all' ? 'All patients' : filter === 'owing' ? 'Patients owing' : 'Fully covered') + (q ? ' · matching “' + q + '”' : '');
    document.querySelectorAll('#tbl thead th[data-sort]').forEach(function (th) { th.classList.toggle('sorted', th.dataset.sort === sortKey); th.querySelector('.ar').textContent = th.dataset.sort === sortKey ? (sortDir > 0 ? '↑' : '↓') : '↕'; });
  }
  $('body').addEventListener('click', function (e) {
    var m = e.target.closest('[data-more]'); if (!m) return;
    var rest = m.previousElementSibling.querySelector('.it-rest'); rest.hidden = !rest.hidden; m.textContent = rest.hidden ? '+ ' + m.dataset.more + ' more' : 'Show less';
  });
  $('tabs').addEventListener('click', function (e) { var t = e.target.closest('.status-tab'); if (!t) return; filter = t.dataset.f; document.querySelectorAll('#tabs .status-tab').forEach(function (x) { x.classList.toggle('active', x === t); }); pager.reset(); render(); });
  $('find').addEventListener('input', function () { pager.reset(); render(); });
  document.querySelectorAll('#tbl thead th[data-sort]').forEach(function (th) {
    th.addEventListener('click', function () {
      var k = th.dataset.sort, asc = k === 'name';
      if (sortKey !== k) { sortKey = k; sortDir = asc ? 1 : -1; } else if (sortDir === (asc ? 1 : -1)) sortDir = -sortDir; else sortKey = null;
      pager.reset(); render();
    });
  });

  $('csvBtn').addEventListener('click', function () {
    if (!rows.length) return;
    var q = function (s) { s = String(s); return /[",\n;]/.test(s) ? '"' + s.replace(/"/g, '""') + '"' : s; };
    var lines = [['Code', 'Patient', 'Insurance', 'Category', 'Items not paid', 'User', 'To be paid (RWF)']]
      .concat(rows.map(function (r) { return [r.client, r.name, r.insurance, r.cat || '', r.items.length ? r.items.join(' | ') : (r.msg || ''), r.users.join(' | '), r.due]; }));
    lines.push([], ['MANQUANT (LOSS)', '', '', '', '', '', rows.reduce(function (s, r) { return s + (r.owing ? r.due : 0); }, 0)]);
    var blob = new Blob(['﻿' + lines.map(function (l) { return l.map(q).join(','); }).join('\r\n')], { type: 'text/csv;charset=utf-8' });
    var a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'not-paid-items_' + date + '.csv';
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
