<?php
/* =============================================================================
   journal/debts.php — Patients with debts (Medisoft UI template)
   -----------------------------------------------------------------------------
   Same API and the same server actions as before:
     ../app/api/cashier/analysis/debts_api.php?action=list   all debts with reste > 0
     ../app/api/cashier/analysis/debts_api.php?action=pay    POST json
       {dette_id, client_id, receipt_id, cname, reste, paid, pay}
   No jQuery / Bootstrap / CDN / alert boxes. Previous version: debts.php.2026-09-26.bak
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
<title>Debts · Medisoft</title>
<link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon">
<link rel="stylesheet" href="../assets/ui/css/variables.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/base.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/components.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/forms.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/modals.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/reports.css?v=<?= $v ?>">
<style>
  .strip .st.owed .val { color: var(--danger); }
  .strip .st.late .val { color: var(--warning); }
  .strip .st.paid .val { color: var(--success); }
  .status-tabs { display: flex; gap: 4px; flex-wrap: wrap; }
  .status-tab { padding: 4px 9px; border-radius: var(--r-pill); font-size: 11.5px; color: var(--muted); cursor: pointer; border: 1px solid transparent; display: inline-flex; gap: 6px; align-items: center; }
  .status-tab:hover { background: var(--gray-bg); }
  .status-tab.active { background: var(--primary-light); color: var(--primary-dark); font-weight: 600; }
  .status-tab .pill-count { background: var(--gray-bg); padding: 0 6px; border-radius: 8px; font-size: 10.5px; font-weight: 600; }
  .status-tab.active .pill-count { background: var(--primary); color: #fff; }
  .status-tab.late.active { background: var(--warning-bg); color: var(--warning); }
  .status-tab.late.active .pill-count { background: var(--warning); color: #fff; }
  table.inc td .sub { display: block; font-size: 11px; color: var(--muted); }
  table.inc td.debt { color: var(--danger); font-weight: 700; }
  table.inc td.pay .btn { white-space: nowrap; }
  .due { white-space: nowrap; }
  .due .badge { margin-top: 2px; display: inline-flex; }
  .badge.late { background: var(--danger-bg); color: var(--danger); }
  .badge.soon { background: var(--warning-bg); color: var(--warning); }
  .badge.ok { background: var(--gray-bg); color: var(--muted); }
  .bar-mini { height: 4px; background: var(--gray-bg); border-radius: 2px; overflow: hidden; margin-top: 4px; width: 90px; }
  .bar-mini i { display: block; height: 100%; background: var(--success); }
  .print-title { display: none; }

  /* ---- Pay modal ---- */
  #payModal .modal { max-width: 460px; }
  .pay-head { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 14px; font-size: 12px; margin-bottom: 12px; }
  .pay-head .k { font-size: 10.5px; color: var(--muted); text-transform: uppercase; letter-spacing: .4px; font-weight: 600; }
  .pay-head .v { font-weight: 600; margin-top: 1px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .pay-head .v.debt { color: var(--danger); font-size: 16px; }
  .field label { font-size: 11px; font-weight: 600; color: var(--muted); display: block; margin-bottom: 3px; }
  .field input { width: 100%; border: 1px solid var(--border); border-radius: var(--r-sm); padding: 8px 10px; font-size: 16px; font-weight: 600; background: var(--surface); font-variant-numeric: tabular-nums; }
  .field input:focus { outline: none; border-color: var(--primary); box-shadow: var(--focus-ring); }
  .field input.invalid { border-color: var(--danger); }
  .field .error { color: var(--danger); font-size: 11px; margin-top: 3px; }
  .quick { display: flex; gap: 6px; margin-top: 6px; flex-wrap: wrap; }
  .quick button { border: 1px solid var(--border); background: var(--surface); border-radius: var(--r-pill); padding: 2px 9px; font-size: 11px; cursor: pointer; }
  .quick button:hover { border-color: var(--primary); color: var(--primary); }
  .after { display: flex; justify-content: space-between; align-items: baseline; padding: 8px 10px; border-radius: var(--r-md); background: var(--danger-bg); color: var(--danger); font-weight: 700; margin-top: 10px; }
  .after.zero { background: var(--success-bg); color: var(--success); }
  .after small { font-weight: 500; font-size: 11px; }
  .btn.loading { position: relative; color: transparent !important; pointer-events: none; }

  @media print {
    @page { size: A4 landscape; margin: 10mm; }
    .print-title { display: flex; justify-content: space-between; border-bottom: 2px solid #000; padding-bottom: 6px; margin-bottom: 10px; }
    .print-title h1 { font-size: 15px; }
    .print-title .meta { font-size: 10px; text-align: right; }
    .strip { display: flex !important; border: 1px solid #555; }
    .strip .val { color: #000 !important; }
    table.inc td.pay, table.inc th.pay, .bar-mini, .status-tabs { display: none !important; }
    table.inc td.debt { color: #000; }
    .badge { border: 1px solid #555; background: none !important; color: #000 !important; padding: 0 4px; }
  }
</style>
</head>
<body>

<div class="standalone-only"><h1>Patients with debts</h1></div>
<div class="print-title"><div><h1>PATIENTS WITH DEBTS</h1></div><div class="meta"><div id="printStamp"></div><div id="printFilter"></div></div></div>
<div id="alerts"></div>

<div class="strip">
  <div class="st owed" id="s-owed" title="Sum of all remaining balances"><div class="lbl">Outstanding</div><div class="val">–</div></div>
  <div class="st" id="s-count"><div class="lbl">Debts · patients</div><div class="val">–</div></div>
  <div class="st late" id="s-late" title="Promised payment date has passed"><div class="lbl">Overdue</div><div class="val">–</div></div>
  <div class="st paid" id="s-paid" title="Already repaid on these debts"><div class="lbl">Repaid so far</div><div class="val">–</div></div>
</div>

<section class="box">
  <div class="box-head">
    <h3>Debts</h3><span class="sub" id="meta"></span>
    <div class="tools no-print">
      <div class="status-tabs" id="tabs">
        <div class="status-tab active" data-f="all">All <span class="pill-count" data-n="all">0</span></div>
        <div class="status-tab late" data-f="late">Overdue <span class="pill-count" data-n="late">0</span></div>
        <div class="status-tab" data-f="soon">Due in 7 days <span class="pill-count" data-n="soon">0</span></div>
        <div class="status-tab" data-f="ok">Not yet due <span class="pill-count" data-n="ok">0</span></div>
      </div>
      <label class="find"><span class="h-icon" data-icon="search"></span><input id="find" type="search" placeholder="Name, code, phone, NID, receipt…" aria-label="Find debtor"></label>
      <button class="btn small" id="csvBtn" title="Download as CSV (Excel)"><span class="h-icon" data-icon="download"></span> CSV</button>
      <button class="btn small" id="printBtn"><span class="h-icon" data-icon="print"></span> Print</button>
    </div>
  </div>
  <div class="tbl-wrap">
    <table class="inc" id="tbl">
      <thead><tr>
        <th class="nosort">#</th>
        <th data-sort="name">Patient <span class="ar">↕</span></th>
        <th class="nosort">Contact</th>
        <th class="nosort">Address</th>
        <th data-sort="date">Debt date <span class="ar">↕</span></th>
        <th class="num" data-sort="total">Total <span class="ar">↕</span></th>
        <th class="num" data-sort="paid">Paid <span class="ar">↕</span></th>
        <th class="num" data-sort="reste">Debt (RWF) <span class="ar">↕</span></th>
        <th data-sort="pdate">Promised <span class="ar">↕</span></th>
        <th class="pay nosort"></th>
      </tr></thead>
      <tbody id="body"></tbody>
      <tfoot id="foot"></tfoot>
    </table>
  </div>
  <div class="no-print" id="pager"></div>
</section>

<!-- ===== Pay modal ===== -->
<div class="modal-overlay" id="payModal" role="dialog" aria-modal="true" aria-labelledby="payTitle" aria-hidden="true">
  <div class="modal">
    <div class="modal-header plain">
      <div class="ava-lg" style="background:var(--success-bg);color:var(--success);width:40px;height:40px"><span class="h-icon" data-icon="check" style="width:20px;height:20px"></span></div>
      <div class="hd-body"><h2 id="payTitle" style="font-size:15px">Record a repayment</h2><div class="pat-sub" id="paySub"></div></div>
      <button class="close-btn" type="button" data-close aria-label="Close"><span class="h-icon" data-icon="close"></span></button>
    </div>
    <form id="payForm" novalidate>
      <div class="modal-body"><div class="modal-content" style="padding:14px 18px">
        <div class="pay-head">
          <div><div class="k">Remaining debt</div><div class="v debt" id="pmReste"></div></div>
          <div><div class="k">Already paid</div><div class="v" id="pmPaid"></div></div>
          <div><div class="k">Receipt</div><div class="v" id="pmReceipt"></div></div>
          <div><div class="k">Promised date</div><div class="v" id="pmPdate"></div></div>
        </div>
        <div class="field">
          <label for="payAmt">Amount received now (RWF) <span class="req">*</span></label>
          <input id="payAmt" type="number" min="1" step="1" inputmode="decimal" required>
          <div class="error" id="payErr"></div>
          <div class="quick" id="quick"></div>
        </div>
        <div class="after" id="after"><span>Debt after this payment</span><span><span id="afterAmt">–</span> <small>RWF</small></span></div>
      </div></div>
      <div class="modal-footer">
        <button class="btn small" type="button" data-close>Cancel</button>
        <button class="btn small btn-success" type="submit" id="paySave"><span class="h-icon" data-icon="save"></span> Record payment</button>
      </div>
    </form>
  </div>
</div>

<script src="../assets/ui/js/icons.js?v=<?= $v ?>"></script>
<script src="../assets/ui/js/pager.js?v=<?= $v ?>"></script>
<script src="../assets/ui/js/rui.js?v=<?= $v ?>"></script>
<script>
(function () {
  'use strict';
  var API = '../app/api/cashier/analysis/debts_api.php';
  var $ = function (id) { return document.getElementById(id); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var ic = function (n) { return Icons.svg(n); };
  var toast = RUI.toast;
  if (window.self !== window.top) document.body.classList.add('framed');

  var nf = new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 });
  function money(v) { return nf.format(Math.round((+v || 0) * 100) / 100); }
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function iso(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
  function parse(s) { var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(s || '')); return m ? new Date(+m[1], +m[2] - 1, +m[3]) : null; }
  var MON = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  function human(s) { var d = parse(s); return d ? d.getDate() + ' ' + MON[d.getMonth()] + ' ' + d.getFullYear() : '—'; }
  function today() { var t = new Date(); t.setHours(0, 0, 0, 0); return t; }
  function daysFromToday(s) { var d = parse(s); return d ? Math.round((d - today()) / 864e5) : null; }
  var rwf = function (v) { return money(v) + '<small>RWF</small>'; };

  function request(params, body) {
    var q = '?' + Object.keys(params).map(function (k) { return k + '=' + encodeURIComponent(params[k]); }).join('&');
    var ctl = 'AbortController' in window ? new AbortController() : null;
    var t = setTimeout(function () { if (ctl) ctl.abort(); }, 30000);
    var init = { credentials: 'same-origin', signal: ctl ? ctl.signal : undefined };
    if (body) { init.method = 'POST'; init.headers = { 'Content-Type': 'application/json' }; init.body = JSON.stringify(body); }
    return fetch(API + q, init)
      .then(function (r) { clearTimeout(t); return r.text().then(function (txt) { var j; try { j = JSON.parse(txt); } catch (e) { throw new Error(r.ok ? 'Unexpected response from the server' : 'Server error ' + r.status); } return j; }); },
            function (e) { clearTimeout(t); throw e.name === 'AbortError' ? new Error('The server took too long to answer') : e; });
  }
  function stat(id, v, state) { var c = $(id); c.classList.toggle('is-loading', state === 'loading'); c.querySelector('.val').innerHTML = v; }
  function setAlert(html) { $('alerts').innerHTML = html ? '<div class="alert-box danger">' + ic('alert') + '<div>' + html + '</div></div>' : ''; }
  function busy(btn, on) { btn.classList.toggle('loading', on); btn.disabled = on; }

  /* ---------- data ---------- */
  var rows = [], filter = 'all', sortKey = null, sortDir = 1, seq = 0;
  var pager = Pager.create($('pager'), { sizes: [15, 25, 50, 100, 0], size: 15, storeKey: 'debts.rows', onChange: render, scrollTo: '.tbl-wrap' });

  function load() {
    var my = ++seq; setAlert('');
    ['s-owed', 's-count', 's-late', 's-paid'].forEach(function (k) { stat(k, '…', 'loading'); });
    $('body').innerHTML = '<tr><td colspan="10"><div class="skel"></div><div class="skel"></div><div class="skel"></div></td></tr>';
    $('foot').innerHTML = ''; $('meta').textContent = '';
    request({ action: 'list' }).then(function (res) {
      if (my !== seq) return;
      if (!res || !res.success || !Array.isArray(res.data)) throw new Error((res && res.message) || 'Unexpected response');
      rows = res.data.map(function (r) {
        var days = daysFromToday(r.pdate);
        return { id: String(r.dette_id || ''), receipt: String(r.receipt_id || ''), client: String(r.client_id || ''), name: String(r.beneficiary || ''), nid: String(r.nid || ''), tel: String(r.tel || ''),
                 address: [r.district, r.sector, r.cell, r.village].map(function (x) { return String(x || '').trim(); }).filter(Boolean), total: +r.total || 0, paid: +r.paid || 0, reste: +r.reste || 0,
                 pdate: String(r.pdate || ''), date: String(r.date || ''), days: days, state: days == null ? 'ok' : days < 0 ? 'late' : days <= 7 ? 'soon' : 'ok' };
      });
      var owed = rows.reduce(function (s, r) { return s + r.reste; }, 0), paid = rows.reduce(function (s, r) { return s + r.paid; }, 0);
      var late = rows.filter(function (r) { return r.state === 'late'; }), lateSum = late.reduce(function (s, r) { return s + r.reste; }, 0);
      var patients = {}; rows.forEach(function (r) { patients[r.client] = 1; });
      stat('s-owed', rwf(owed)); stat('s-count', nf.format(rows.length) + '<small>· ' + nf.format(Object.keys(patients).length) + ' patients</small>');
      stat('s-late', rwf(lateSum) + '<span class="rate">' + late.length + '</span>'); stat('s-paid', rwf(paid) + (owed + paid ? '<span class="rate">' + Math.round(100 * paid / (owed + paid)) + '%</span>' : ''));
      var cnt = { all: rows.length, late: late.length, soon: 0, ok: 0 }; rows.forEach(function (r) { if (r.state !== 'late') cnt[r.state]++; });
      document.querySelectorAll('#tabs [data-n]').forEach(function (el) { el.textContent = cnt[el.dataset.n]; });
      $('meta').textContent = rows.length ? rows.length + ' open debt' + (rows.length === 1 ? '' : 's') : 'no open debts';
      pager.reset(); render();
    }).catch(function (e) {
      if (my !== seq) return;
      rows = [];
      ['s-owed', 's-count', 's-late', 's-paid'].forEach(function (k) { stat(k, '–'); });
      $('body').innerHTML = '<tr><td colspan="10"><div class="state error">' + ic('alert') + '<span>Could not load the debts. ' + esc(e.message) + '</span><button class="btn small" type="button" id="retry">' + ic('refresh') + ' Retry</button></div></td></tr>';
      $('retry').addEventListener('click', load);
      setAlert('<b>Debts not loaded.</b> ' + esc(e.message) + ' Figures shown as – are unknown, not zero.');
    });
  }

  function dueCell(r) {
    if (!r.pdate || r.days == null) return '<span class="muted">—</span>';
    var b = r.state === 'late' ? '<span class="badge late">' + (r.days === -1 ? '1 day late' : (-r.days) + ' days late') + '</span>'
          : r.state === 'soon' ? '<span class="badge soon">' + (r.days === 0 ? 'today' : r.days === 1 ? 'tomorrow' : 'in ' + r.days + ' days') + '</span>'
          : '<span class="badge ok">in ' + r.days + ' days</span>';
    return '<div class="due">' + human(r.pdate) + '<br>' + b + '</div>';
  }
  function hl(text, q) {
    var t = esc(text); if (!q) return t;
    var i = text.toLowerCase().indexOf(q); if (i < 0) return t;
    return esc(text.slice(0, i)) + '<mark>' + esc(text.slice(i, i + q.length)) + '</mark>' + esc(text.slice(i + q.length));
  }
  function render() {
    var q = $('find').value.trim().toLowerCase(), body = $('body');
    if (!rows.length) { body.innerHTML = '<tr><td colspan="10"><div class="state">' + ic('check') + 'No open debts</div></td></tr>'; $('foot').innerHTML = ''; pager.slice(0); return; }
    var list = rows.filter(function (r) {
      if (filter !== 'all' && r.state !== filter) return false;
      return !q || (r.name + ' ' + r.client + ' ' + r.tel + ' ' + r.nid + ' ' + r.receipt).toLowerCase().indexOf(q) > -1;
    });
    if (sortKey) list.sort(function (a, b) { var x = a[sortKey], y = b[sortKey]; return (x < y ? -1 : x > y ? 1 : 0) * sortDir; });
    var pg = pager.slice(list.length);
    body.innerHTML = list.length ? list.slice(pg.from, pg.to).map(function (r, k) {
      var pct = r.total > 0 ? Math.min(100, 100 * r.paid / r.total) : 0;
      return '<tr data-id="' + esc(r.id) + '"><td class="idx">' + (pg.offset + k + 1) + '</td>' +
        '<td>' + hl(r.name || '—', q) + '<span class="sub">Code ' + hl(r.client, q) + '</span></td>' +
        '<td>' + (r.tel ? hl(r.tel, q) : '<span class="muted">no phone</span>') + '<span class="sub">' + (r.nid ? 'NID ' + hl(r.nid, q) : '<span class="text-warning">no NID</span>') + '</span></td>' +
        '<td class="small">' + (r.address.length ? esc(r.address.join(' · ')) : '<span class="muted">—</span>') + '</td>' +
        '<td class="nowrap">' + human(r.date) + '<span class="sub">Receipt ' + hl(r.receipt, q) + '</span></td>' +
        '<td class="num">' + money(r.total) + '</td>' +
        '<td class="num">' + money(r.paid) + '<div class="bar-mini" title="' + Math.round(pct) + '% repaid"><i style="width:' + pct + '%"></i></div></td>' +
        '<td class="num debt">' + money(r.reste) + '</td>' +
        '<td>' + dueCell(r) + '</td>' +
        '<td class="pay no-print"><button class="btn small btn-success" type="button" data-pay="' + esc(r.id) + '">' + ic('check') + ' Pay</button></td></tr>';
    }).join('') : '<tr><td colspan="10"><div class="state">' + ic('search') + 'Nothing matches</div></td></tr>';
    var owed = list.reduce(function (s, r) { return s + r.reste; }, 0), tot = list.reduce(function (s, r) { return s + r.total; }, 0), pd = list.reduce(function (s, r) { return s + r.paid; }, 0);
    $('foot').innerHTML = '<tr><td></td><td colspan="4">' + (q || filter !== 'all' ? 'Shown (' + list.length + ')' : 'All open debts (' + rows.length + ')') + '</td><td class="num">' + money(tot) + '</td><td class="num">' + money(pd) + '</td><td class="num">' + money(owed) + '</td><td colspan="2"></td></tr>';
    $('printFilter').textContent = (filter === 'all' ? 'All open debts' : { late: 'Overdue', soon: 'Due within 7 days', ok: 'Not yet due' }[filter]) + (q ? ' · matching “' + q + '”' : '');
    document.querySelectorAll('#tbl thead th[data-sort]').forEach(function (th) { th.classList.toggle('sorted', th.dataset.sort === sortKey); th.querySelector('.ar').textContent = th.dataset.sort === sortKey ? (sortDir > 0 ? '↑' : '↓') : '↕'; });
  }
  $('tabs').addEventListener('click', function (e) { var t = e.target.closest('.status-tab'); if (!t) return; filter = t.dataset.f; document.querySelectorAll('#tabs .status-tab').forEach(function (x) { x.classList.toggle('active', x === t); }); pager.reset(); render(); });
  $('find').addEventListener('input', function () { pager.reset(); render(); });
  document.querySelectorAll('#tbl thead th[data-sort]').forEach(function (th) {
    th.addEventListener('click', function () {
      var k = th.dataset.sort, asc = k === 'name' || k === 'pdate';
      if (sortKey !== k) { sortKey = k; sortDir = asc ? 1 : -1; } else if (sortDir === (asc ? 1 : -1)) sortDir = -sortDir; else sortKey = null;
      pager.reset(); render();
    });
  });

  /* ---------- pay ---------- */
  var cur = null;
  $('body').addEventListener('click', function (e) {
    var b = e.target.closest('[data-pay]'); if (!b) return;
    cur = rows.filter(function (r) { return r.id === b.dataset.pay; })[0]; if (!cur) return;
    $('paySub').textContent = (cur.name || 'Patient ' + cur.client) + ' · code ' + cur.client + (cur.tel ? ' · ' + cur.tel : '');
    $('pmReste').textContent = money(cur.reste) + ' RWF'; $('pmPaid').textContent = money(cur.paid) + ' of ' + money(cur.total);
    $('pmReceipt').textContent = '#' + cur.receipt + ' · ' + human(cur.date); $('pmPdate').textContent = human(cur.pdate) + (cur.state === 'late' ? ' (late)' : '');
    var amt = $('payAmt'); amt.value = ''; amt.max = String(cur.reste); clearErr();
    var steps = [cur.reste].concat([cur.reste / 2, 1000, 2000, 5000].filter(function (x) { return x > 0 && x < cur.reste; }).map(function (x) { return Math.round(x); }));
    $('quick').innerHTML = steps.filter(function (x, i, a) { return a.indexOf(x) === i; }).map(function (x, i) { return '<button type="button" data-q="' + x + '">' + (i === 0 ? 'Pay all · ' : '') + money(x) + '</button>'; }).join('');
    updateAfter();
    RUI.modal.open($('payModal'), { focus: '#payAmt' });
  });
  function clearErr() { $('payAmt').classList.remove('invalid'); $('payErr').textContent = ''; }
  function updateAfter() {
    var v = $('payAmt').value === '' ? null : +$('payAmt').value, box = $('after');
    var left = v == null ? null : Math.round((cur.reste - v) * 100) / 100;
    $('afterAmt').textContent = left == null ? '–' : money(Math.max(0, left));
    box.classList.toggle('zero', left != null && left <= 0);
    box.firstElementChild.textContent = left != null && left <= 0 ? 'Debt fully repaid' : 'Debt after this payment';
  }
  $('payAmt').addEventListener('input', function () { clearErr(); updateAfter(); });
  $('quick').addEventListener('click', function (e) { var b = e.target.closest('[data-q]'); if (b) { $('payAmt').value = b.dataset.q; clearErr(); updateAfter(); $('payAmt').focus(); } });
  $('payForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var v = $('payAmt').value === '' ? NaN : +$('payAmt').value;
    if (isNaN(v) || v <= 0) { $('payAmt').classList.add('invalid'); $('payErr').textContent = 'Enter the amount received.'; return; }
    if (v > cur.reste + 0.005) { $('payAmt').classList.add('invalid'); $('payErr').textContent = 'More than the remaining debt (' + money(cur.reste) + ').'; return; }
    var save = $('paySave'); busy(save, true);
    request({ action: 'pay' }, { dette_id: +cur.id, client_id: +cur.client, receipt_id: +cur.receipt, cname: cur.name, reste: cur.reste, paid: cur.paid, pay: v }).then(function (res) {
      busy(save, false);
      if (!res || !res.success) throw new Error((res && res.message) || 'The server did not confirm the payment');
      RUI.modal.close($('payModal'));
      var left = Math.round((cur.reste - v) * 100) / 100;
      toast('Payment recorded', money(v) + ' RWF from ' + (cur.name || 'patient ' + cur.client) + (left > 0 ? ' · ' + money(left) + ' RWF still owed' : ' · debt cleared'), { type: 'success' });
      load();
    }).catch(function (e) { busy(save, false); toast('Payment not saved', e.message, { type: 'danger' }); });
  });

  /* ---------- export / print ---------- */
  $('csvBtn').addEventListener('click', function () {
    if (!rows.length) return;
    var q = function (s) { s = String(s); return /[",\n;]/.test(s) ? '"' + s.replace(/"/g, '""') + '"' : s; };
    var lines = [['Code', 'Patient', 'NID', 'Telephone', 'District', 'Sector', 'Cell', 'Village', 'Receipt', 'Debt date', 'Total', 'Paid', 'Debt (RWF)', 'Promised date', 'Status']]
      .concat(rows.map(function (r) { return [r.client, r.name, r.nid, r.tel].concat(r.address.concat(['', '', '', '']).slice(0, 4)).concat([r.receipt, r.date, r.total, r.paid, r.reste, r.pdate, r.state === 'late' ? 'overdue' : r.state === 'soon' ? 'due soon' : 'not due']); }));
    var blob = new Blob(['﻿' + lines.map(function (l) { return l.map(q).join(','); }).join('\r\n')], { type: 'text/csv;charset=utf-8' });
    var a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'debts_' + iso(new Date()) + '.csv';
    document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
  });
  $('printBtn').addEventListener('click', function () { window.print(); });
  window.addEventListener('beforeprint', function () { var n = new Date(); $('printStamp').textContent = 'Printed ' + human(iso(n)) + ' ' + pad(n.getHours()) + ':' + pad(n.getMinutes()); pager.all(true); render(); });
  window.addEventListener('afterprint', function () { pager.all(false); render(); });

  load();
})();
</script>
</body>
</html>
