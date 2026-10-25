<?php
/* =============================================================================
   journal/paid_item_report.php — Paid items / Income details (Medisoft UI template)
   -----------------------------------------------------------------------------
   Same API and same figures as before:
     ../app/api/cashier/analysis/paid_item_report_api.php   (report + ?action=periods)
   Printout keeps the official layout: Republic of Rwanda header, district,
   health centre, INCOME DETAILS, period, table, three signatures.
   No jQuery / Bootstrap / CDN. Previous version: paid_item_report.php.2026-09-26.bak
   (journal/js/manage_cashier_reports.js is left in place — other pages use it.)
   ============================================================================= */
session_start();

if (!isset($_SESSION['valid_user'])) {
    header("Location: ../login.php");
    exit;
}
$v = '20260926b';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Paid Items · Medisoft</title>
<link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon">
<link rel="stylesheet" href="../assets/ui/css/variables.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/base.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/components.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/reports.css?v=<?= $v ?>">
<style>
  @media print {
    @page { size: A4 portrait; margin: 12mm; }
    table.inc tr.debt td.name { color: #000; }
  }
</style>
</head>
<body>

<div class="standalone-only"><h1>Paid items</h1></div>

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
  <div class="st primary" id="s-caisse" title="Sum of the paid items below"><div class="lbl">Total en caisse</div><div class="val">–</div></div>
  <div class="st debt" id="s-debt" title="Balance left on debts recorded in the period"><div class="lbl">Total debt</div><div class="val">–</div></div>
  <div class="st" id="s-global" title="Total en caisse + Total debt"><div class="lbl">Global total</div><div class="val">–</div></div>
  <div class="st" id="s-items"><div class="lbl">Items paid</div><div class="val">–</div></div>
</div>

<div class="row2">
  <!-- ===== Income details (the official report) ===== -->
  <section class="box" id="printArea">
    <div class="official">
      <img src="../img/header.jpg" alt="">
      <h6>REPUBLIC OF RWANDA</h6>
      <h6>MINISTRY OF HEALTH</h6>
      <h6 id="printDistrict"></h6>
      <h6 id="printHc"></h6>
      <h5>INCOME DETAILS</h5>
      <h6 id="printRange"></h6>
    </div>

    <div class="box-head">
      <h3>Income details</h3><span class="sub" id="rowsMeta"></span>
      <div class="tools no-print">
        <label class="find"><span class="h-icon" data-icon="search"></span><input id="find" type="search" placeholder="Find item…" aria-label="Find item"></label>
        <button class="btn small" id="csvBtn" title="Download as CSV (Excel)"><span class="h-icon" data-icon="download"></span> CSV</button>
        <button class="btn small btn-primary" id="printBtn" title="Print the official Income Details"><span class="h-icon" data-icon="print"></span> Print</button>
      </div>
    </div>

    <div class="tbl-wrap">
      <table class="inc" id="incTable">
        <thead><tr>
          <th class="nosort">#</th>
          <th data-sort="name">Item <span class="ar">↕</span></th>
          <th class="num" data-sort="qty">Qty <span class="ar">↕</span></th>
          <th class="num" data-sort="total">Total (RWF) <span class="ar">↕</span></th>
          <th class="num no-print nosort">Share</th>
        </tr></thead>
        <tbody id="incBody"></tbody>
        <tfoot id="incFoot"></tfoot>
      </table>
    </div>
    <div class="note no-print" id="note"></div>

    <div class="signatures">
      <div>Cashier<span>______________________</span></div>
      <div>Accountant<span>______________________</span></div>
      <div>Director<span>______________________</span></div>
    </div>
  </section>

  <!-- ===== Side ===== -->
  <aside class="side">
    <div class="box">
      <div class="box-head"><h3>At a glance</h3></div>
      <div class="box-body" id="glance"><div class="skel"></div><div class="skel"></div></div>
    </div>
    <div class="box">
      <div class="box-head"><h3>Monthly data collection</h3></div>
      <form class="box-body" action="../new-cashier.php" method="POST" target="_blank" id="monthForm">
        <label class="field-lbl" for="periodSelect">Month</label>
        <select name="period" id="periodSelect" class="sel" required><option value="">Loading months…</option></select>
        <button type="submit" class="btn small block mt-2" id="monthBtn" disabled><span class="h-icon" data-icon="external"></span> Open data collection tool</button>
      </form>
    </div>
  </aside>
</div>

<script src="../assets/ui/js/icons.js?v=<?= $v ?>"></script>
<script>
(function () {
  'use strict';
  var API = '../app/api/cashier/analysis/paid_item_report_api.php';
  var $ = function (id) { return document.getElementById(id); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var ic = function (n) { return Icons.svg(n); };
  if (window.self !== window.top) document.body.classList.add('framed');

  /* ---------- formatting & dates ---------- */
  var nf = new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 });
  function money(v) { return nf.format(Math.round((+v || 0) * 100) / 100); }
  function pct(a, b) { return b > 0 ? Math.round(1000 * a / b) / 10 : 0; }
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function iso(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }   // local, never toISOString()
  function parse(s) { var p = s.split('-'); return new Date(+p[0], +p[1] - 1, +p[2]); }
  function addDays(d, n) { var x = new Date(d); x.setDate(x.getDate() + n); return x; }
  function days(a, b) { return Math.round((parse(b) - parse(a)) / 864e5) + 1; }
  var MON = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  var MONL = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
  function dmy(s) { var d = parse(s); return pad(d.getDate()) + '/' + pad(d.getMonth() + 1) + '/' + d.getFullYear(); }
  function human(s) { var d = parse(s); return d.getDate() + ' ' + MON[d.getMonth()] + ' ' + d.getFullYear(); }
  var rwf = function (v) { return money(v) + '<small>RWF</small>'; };

  /* ---------- fetch ---------- */
  function getJSON(p) {
    var q = '?' + Object.keys(p).map(function (k) { return k + '=' + encodeURIComponent(p[k]); }).join('&');
    var ctl = 'AbortController' in window ? new AbortController() : null;
    var t = setTimeout(function () { if (ctl) ctl.abort(); }, 30000);
    return fetch(API + q, { credentials: 'same-origin', signal: ctl ? ctl.signal : undefined })
      .then(function (r) { clearTimeout(t); if (!r.ok) throw new Error('Server error ' + r.status); return r.text(); })
      .then(function (txt) { try { return JSON.parse(txt); } catch (e) { throw new Error('Unexpected response from the server'); } },
            function (e) { clearTimeout(t); throw e.name === 'AbortError' ? new Error('The server took too long to answer') : e; });
  }

  function stat(id, v, state) { var c = $(id); c.classList.toggle('is-loading', state === 'loading'); c.querySelector('.val').innerHTML = v; }
  function setAlert(html) { $('alerts').innerHTML = html ? '<div class="alert-box danger">' + ic('alert') + '<div>' + html + '</div></div>' : ''; }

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
    var n = days(p1, p2);
    $('rangeLabel').innerHTML = p1 === p2 ? '<b>' + human(p1) + '</b>' : '<b>' + human(p1) + ' – ' + human(p2) + '</b> · ' + n + ' days';
    $('printRange').textContent = 'From ' + dmy(p1) + ' To ' + dmy(p2);
  }
  function setRange(a, b) { if (a > b) { var x = a; a = b; b = x; } $('p1').value = a; $('p2').value = b; markPreset(); load(); }
  document.querySelectorAll('#presets .seg-tab').forEach(function (el) {
    var go = function () { var r = presetRange(el.dataset.preset); setRange(r[0], r[1]); };
    el.addEventListener('click', go);
    el.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(); } });
  });
  ['p1', 'p2'].forEach(function (id) { $(id).addEventListener('change', function () { if ($('p1').value && $('p2').value) setRange($('p1').value, $('p2').value); }); });
  $('refreshBtn').addEventListener('click', load);

  /* ---------- report ---------- */
  var seq = 0, rows = [], total = 0, sortKey = null, sortDir = 1;

  function load() {
    var my = ++seq;
    setAlert('');
    ['s-caisse', 's-debt', 's-global', 's-items'].forEach(function (k) { stat(k, '…', 'loading'); });
    $('incBody').innerHTML = '<tr><td colspan="5"><div class="skel"></div><div class="skel"></div><div class="skel"></div></td></tr>';
    $('incFoot').innerHTML = ''; $('rowsMeta').textContent = ''; $('note').textContent = '';
    $('glance').innerHTML = '<div class="skel"></div><div class="skel"></div>';

    getJSON({ p1: $('p1').value, p2: $('p2').value }).then(function (res) {
      if (my !== seq) return;
      if (!res || !res.ok || !res.data) throw new Error((res && res.message) || 'Report unavailable');
      var d = res.data;
      total = +d.musa_total || 0;
      var debt = +d.total_debt || 0;
      rows = (d.rows || []).map(function (r, i) {
        var name = String(r.item_name || r.item || 'Unnamed');
        return { i: i, name: name, qty: +r.quantity || 0, total: +r.total || 0, debt: /^Remboursement - Dette$/i.test(name) };
      });
      var kinds = {}; rows.forEach(function (r) { kinds[r.name] = 1; });

      stat('s-caisse', rwf(total));
      stat('s-debt', rwf(debt));
      stat('s-global', rwf(total + debt));
      stat('s-items', nf.format(+d.total_items || 0) + '<span class="rate" title="Different items">' + Object.keys(kinds).length + ' kinds</span>');

      if (d.address) {
        $('printDistrict').textContent = d.address.district ? d.address.district + ' DISTRICT' : '';
        $('printHc').textContent = d.address.hc ? d.address.hc + ' HC' : '';
      }
      renderTable(); renderGlance(debt);
    }).catch(function (e) {
      if (my !== seq) return;
      rows = []; total = 0;
      ['s-caisse', 's-debt', 's-global', 's-items'].forEach(function (k) { stat(k, '–'); });
      $('incBody').innerHTML = '<tr><td colspan="5"><div class="state error">' + ic('alert') + '<span>Could not load the report. ' + esc(e.message) + '</span><button class="btn small" type="button" id="retry">' + ic('refresh') + ' Retry</button></div></td></tr>';
      $('retry').addEventListener('click', load);
      $('glance').innerHTML = '<div class="state">–</div>';
      setAlert('<b>Report not loaded.</b> ' + esc(e.message) + ' Figures shown as – are unknown, not zero. Do not print.');
    });
  }

  function highlight(text, q) {
    var t = esc(text); if (!q) return t;
    var i = text.toLowerCase().indexOf(q.toLowerCase()); if (i < 0) return t;
    return esc(text.slice(0, i)) + '<mark>' + esc(text.slice(i, i + q.length)) + '</mark>' + esc(text.slice(i + q.length));
  }

  function renderTable() {
    var q = $('find').value.trim(), body = $('incBody');
    if (!rows.length) {
      body.innerHTML = '<tr><td colspan="5"><div class="state">' + ic('inbox') + 'No paid items in this period</div></td></tr>';
      $('incFoot').innerHTML = ''; $('rowsMeta').textContent = ''; return;
    }
    var list = rows.filter(function (r) { return !q || r.name.toLowerCase().indexOf(q.toLowerCase()) > -1; });
    if (sortKey) list.sort(function (a, b) { var x = a[sortKey], y = b[sortKey]; return (x < y ? -1 : x > y ? 1 : 0) * sortDir; });
    var max = Math.max.apply(null, rows.map(function (r) { return r.total; })) || 1;
    body.innerHTML = list.length ? list.map(function (r, k) {
      return '<tr' + (r.debt ? ' class="debt"' : '') + '><td class="idx">' + (k + 1) + '</td><td class="name">' + highlight(r.name, q) + '</td><td class="num">' + nf.format(r.qty) + '</td><td class="num amt">' + money(r.total) + '</td>' +
        '<td class="num no-print"><span class="share"><i style="width:' + (100 * r.total / max) + '%"></i></span>' + pct(r.total, total) + '%</td></tr>';
    }).join('') : '<tr><td colspan="5"><div class="state">' + ic('search') + 'No item matches “' + esc(q) + '”</div></td></tr>';

    var shown = list.reduce(function (s, r) { return s + r.total; }, 0), shownQty = list.reduce(function (s, r) { return s + r.qty; }, 0);
    $('incFoot').innerHTML = q
      ? '<tr><td></td><td>Matching “' + esc(q) + '” (' + list.length + ')</td><td class="num">' + nf.format(shownQty) + '</td><td class="num">' + money(shown) + '</td><td class="num no-print">' + pct(shown, total) + '%</td></tr>'
      : '<tr><td></td><td>TOTAL EN CAISSE</td><td class="num">' + nf.format(shownQty) + '</td><td class="num">' + money(total) + '</td><td class="num no-print">100%</td></tr>';
    $('rowsMeta').textContent = rows.length + ' lines';
    $('note').textContent = q || sortKey ? 'Printing always gives the full list in the report order.' : '';
    document.querySelectorAll('#incTable thead th[data-sort]').forEach(function (th) {
      th.classList.toggle('sorted', th.dataset.sort === sortKey);
      th.querySelector('.ar').textContent = th.dataset.sort === sortKey ? (sortDir > 0 ? '↑' : '↓') : '↕';
    });
  }

  function renderGlance(debt) {
    var el = $('glance');
    if (!rows.length) { el.innerHTML = '<div class="state">' + ic('inbox') + 'Nothing paid</div>'; return; }
    var items = rows.filter(function (r) { return !r.debt; }).slice().sort(function (a, b) { return b.total - a.total; });
    var repaid = rows.filter(function (r) { return r.debt; }), repaidSum = repaid.reduce(function (s, r) { return s + r.total; }, 0);
    var n = days($('p1').value, $('p2').value);
    var h = '';
    if (items[0]) h += '<div class="kv"><span>Largest item</span><span title="' + esc(items[0].name) + '">' + esc(items[0].name.length > 18 ? items[0].name.slice(0, 17) + '…' : items[0].name) + '</span></div>';
    if (items[0]) h += '<div class="kv"><span>…its share</span><span>' + pct(items[0].total, total) + '%</span></div>';
    h += '<div class="kv"><span>Debts repaid</span><span>' + (repaid.length ? money(repaidSum) + ' (' + repaid.length + ')' : '0') + '</span></div>';
    h += '<div class="kv"><span>Debt vs collections</span><span>' + pct(debt, total) + '%</span></div>';
    if (n > 1) h += '<div class="kv"><span>Average per day</span><span>' + money(total / n) + '</span></div>';
    el.innerHTML = h;
  }

  /* sort: click a header; third click returns to the report's own order */
  document.querySelectorAll('#incTable thead th[data-sort]').forEach(function (th) {
    th.addEventListener('click', function () {
      var k = th.dataset.sort;
      if (sortKey !== k) { sortKey = k; sortDir = k === 'name' ? 1 : -1; }
      else if ((k === 'name' && sortDir === 1) || (k !== 'name' && sortDir === -1)) sortDir = -sortDir;
      else { sortKey = null; }
      renderTable();
    });
  });
  $('find').addEventListener('input', renderTable);

  $('printBtn').addEventListener('click', function () { window.print(); });
  // The official printout is always the full list in the report's own order,
  // whichever Print button is used (this one or the Cashier page's).
  var saved = null;
  window.addEventListener('beforeprint', function () { saved = { q: $('find').value, k: sortKey, d: sortDir }; $('find').value = ''; sortKey = null; renderTable(); });
  window.addEventListener('afterprint', function () { if (!saved) return; $('find').value = saved.q; sortKey = saved.k; sortDir = saved.d; saved = null; renderTable(); });

  $('csvBtn').addEventListener('click', function () {
    if (!rows.length) return;
    var q = function (s) { s = String(s); return /[",\n;]/.test(s) ? '"' + s.replace(/"/g, '""') + '"' : s; };
    var lines = [['#', 'Item', 'Qty', 'Total (RWF)']].concat(rows.map(function (r, i) { return [i + 1, r.name, r.qty, Math.round(r.total * 100) / 100]; }));
    lines.push(['', 'TOTAL EN CAISSE', rows.reduce(function (s, r) { return s + r.qty; }, 0), Math.round(total * 100) / 100]);
    var blob = new Blob(['﻿' + lines.map(function (l) { return l.map(q).join(','); }).join('\r\n')], { type: 'text/csv;charset=utf-8' });
    var a = document.createElement('a'); a.href = URL.createObjectURL(blob);
    a.download = 'paid-items_' + $('p1').value + '_' + $('p2').value + '.csv';
    document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
  });

  /* ---------- months for the data collection tool ---------- */
  function loadPeriods() {
    getJSON({ action: 'periods' }).then(function (res) {
      if (!res || !res.ok) throw new Error();
      var sel = $('periodSelect'), cur = iso(new Date()).slice(0, 7);
      sel.innerHTML = '<option value="">Select a month</option>' + (res.data || []).map(function (p) {
        var m = /^(\d{4})-(\d{2})$/.exec(p); var label = m ? MONL[+m[2] - 1] + ' ' + m[1] : p;
        return '<option value="' + esc(p) + '"' + (p === cur ? ' selected' : '') + '>' + esc(label) + '</option>';
      }).join('');
      $('monthBtn').disabled = !sel.value;
    }).catch(function () { $('periodSelect').innerHTML = '<option value="">Could not load months</option>'; });
  }
  $('periodSelect').addEventListener('change', function () { $('monthBtn').disabled = !this.value; });

  /* ---------- start: today, like before ---------- */
  var r = presetRange('today'); $('p1').value = r[0]; $('p2').value = r[1];
  markPreset(); load(); loadPeriods();
})();
</script>
</body>
</html>
