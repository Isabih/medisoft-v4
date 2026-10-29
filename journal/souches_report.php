<?php
/* =============================================================================
   journal/souches_report.php — Souches: relevé de caisse + copies des factures
   -----------------------------------------------------------------------------
   Same two APIs and the same figures as before:
     ../app/api/cashier/analysis/souchelereve_report_api.php?p1=   relevé (rows + totals)
     ../app/api/cashier/analysis/souchefacture_report_api.php?p1=  receipt copies
   Both official printouts keep their layout (RoR / MoH header, district, HC,
   title with date, three signatures on the relevé).
   No Bootstrap / CDN / popup windows. Previous version: souches_report.php.2026-09-26.bak
   ============================================================================= */
session_start();

if (empty($_SESSION['valid_user'])) {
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
<title>Souches · Medisoft</title>
<link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon">
<link rel="stylesheet" href="../assets/ui/css/variables.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/base.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/components.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/reports.css?v=<?= $v ?>">
<style>
  .period-bar .seg-tabs.views .seg-tab { font-weight: 600; }
  .period-bar .dates input[type=date] { font-size: 12px; }
  .strip .st.caisse .val { color: var(--primary); }
  .strip .st.debt .val { color: var(--danger); }
  .strip .st.paid .val { color: var(--success); }
  .view { display: none; } .view.active { display: block; }

  /* ---- Relevé table ---- */
  table.inc td.items { max-width: 340px; min-width: 200px; }
  .it-list { font-size: 11.5px; color: var(--muted); line-height: 1.4; }
  .it-more { border: 0; background: none; color: var(--primary); font-size: 11px; padding: 0; cursor: pointer; }
  .badge.cash { background: var(--info-bg); color: var(--info); }
  .badge.irembo { background: var(--success-bg); color: var(--success); }
  .badge.dette { background: var(--warning-bg); color: var(--warning); }
  .badge.remb { background: var(--purple-bg); color: var(--purple); }
  td .inv { display: block; font-family: var(--mono); font-size: 10.5px; color: var(--muted); margin-top: 2px; }
  .pm-tabs { margin-left: 0; }
  .status-tabs { display: flex; gap: 4px; flex-wrap: wrap; }
  .status-tab { padding: 4px 9px; border-radius: var(--r-pill); font-size: 11.5px; color: var(--muted); cursor: pointer; border: 1px solid transparent; display: inline-flex; gap: 6px; align-items: center; }
  .status-tab:hover { background: var(--gray-bg); }
  .status-tab.active { background: var(--primary-light); color: var(--primary-dark); border-color: var(--primary-light); font-weight: 600; }
  .status-tab .pill-count { background: var(--gray-bg); padding: 0 6px; border-radius: 8px; font-size: 10.5px; font-weight: 600; }
  .status-tab.active .pill-count { background: var(--primary); color: #fff; }
  .totals-box { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 0; border-top: 1px solid var(--border); }
  .totals-box div { padding: 8px 12px; border-left: 1px solid var(--border); }
  .totals-box div:first-child { border-left: 0; }
  .totals-box .k { font-size: 10.5px; color: var(--muted); text-transform: uppercase; letter-spacing: .4px; font-weight: 600; }
  .totals-box .v { font-weight: 700; font-variant-numeric: tabular-nums; margin-top: 2px; }
  .totals-box .caisse .v { color: var(--primary); }

  /* ---- Receipt copies ---- */
  .copies { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 10px; padding: 12px; }
  .stub { border: 1px dashed var(--border); border-radius: var(--r-md); padding: 10px 12px; font-family: var(--mono); font-size: 11.5px; text-align: center; line-height: 1.4; background: var(--surface); break-inside: avoid; position: relative; }
  .stub .copy-tag { font-style: italic; letter-spacing: 2px; color: var(--muted); }
  .stub hr { border: 0; border-top: 1px dashed var(--border); margin: 5px 0; }
  .stub .lines { text-align: left; padding-left: 4px; }
  .stub .tot { font-weight: 700; }
  .stub .act { position: absolute; top: 6px; right: 6px; }
  .stub .act .icon-btn { width: 24px; height: 24px; }
  .stub .act .icon-btn .h-icon { width: 12px; height: 12px; }
  .stub.match { border-color: var(--primary); box-shadow: 0 0 0 2px var(--primary-light); }
  .copies-tools { display: flex; align-items: center; gap: 8px; padding: 8px 12px; border-bottom: 1px solid var(--border); font-size: 12px; color: var(--muted); flex-wrap: wrap; }
  .copies-tools .find { margin-left: auto; }

  /* ---- Print ---- */
  .official-rel, .signatures-fr { display: none; }
  @media print {
    @page { size: A4 portrait; margin: 10mm; }
    .view { display: none !important; } .view.active { display: block !important; }
    .box { border: 0; }
    .official-rel { display: block; text-align: center; margin-bottom: 8px; font-size: 11px; }
    .official-rel img { max-height: 70px; margin: 0 auto 4px; }
    .official-rel b { display: block; }
    .official-rel h1 { font-size: 14px; margin-top: 8px; }
    .totals-box { border: 1px solid #555; margin-top: 8px; }
    .totals-box div { border-left: 1px solid #555; }
    .totals-box .caisse .v { color: #000; }
    .signatures-fr { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; text-align: center; margin-top: 36px; font-size: 10.5px; }
    .signatures-fr span { display: block; margin-top: 22px; letter-spacing: 1px; }
    .badge { border: 1px solid #555; background: none !important; color: #000 !important; padding: 0 4px; }
    .it-more, .stub .act, .copies-tools, .pm-tabs, .status-tabs, .pagination { display: none !important; }
    .it-rest[hidden] { display: inline !important; }
    .copies { grid-template-columns: repeat(3, 1fr); gap: 6mm; padding: 0; }
    .stub { border: 1px dashed #777; box-shadow: none; font-size: 10.5px; }
    .stub hr { border-top-color: #777; }
    #viewCopies .official-rel { display: none; }
  }
</style>
</head>
<body>

<div class="standalone-only"><h1>Souches</h1></div>

<!-- ===== Date + view ===== -->
<div class="period-bar" role="group" aria-label="Day and view">
  <div class="seg-tabs views" id="views">
    <div class="seg-tab active" data-view="releve" tabindex="0">Relevé de caisse</div>
    <div class="seg-tab" data-view="copies" tabindex="0">Copies des factures</div>
  </div>
  <div class="seg-tabs" id="dayPresets">
    <div class="seg-tab active" data-preset="today" tabindex="0">Today</div>
    <div class="seg-tab" data-preset="yesterday" tabindex="0">Yesterday</div>
  </div>
  <div class="dates"><label class="sr-only" for="day">Date</label><input type="date" id="day"></div>
  <span class="cmp" id="dayLabel"></span>
  <button class="btn small ml-auto" id="printBtn"><span class="h-icon" data-icon="print"></span> <span id="printLbl">Print relevé</span></button>
</div>

<div id="alerts"></div>

<!-- ===== Relevé ===== -->
<section class="view active" id="viewReleve">
  <div class="strip">
    <div class="st" id="s-fact" title="Receipts paid in full on the day (cash + Irembo)"><div class="lbl">Factures payées</div><div class="val">–</div></div>
    <div class="st paid" id="s-paid" title="Debt repayments received on the day"><div class="lbl">Dettes payées</div><div class="val">–</div></div>
    <div class="st debt" id="s-reste" title="New debt balances left on the day"><div class="lbl">Dettes restantes</div><div class="val">–</div></div>
    <div class="st caisse" id="s-caisse" title="Factures payées + dettes payées"><div class="lbl">Total en caisse</div><div class="val">–</div></div>
    <div class="st" id="s-gen" title="Total en caisse + dettes restantes"><div class="lbl">Total général</div><div class="val">–</div></div>
  </div>

  <section class="box">
    <div class="official-rel">
      <b>REPUBLIC OF RWANDA</b><img src="../img/header.JPG" alt=""><b>MINISTRY OF HEALTH</b><b id="prDistrict"></b><b id="prHc"></b>
      <h1>RELEVE DE CAISSE DU <span id="prDate"></span></h1>
    </div>
    <div class="box-head">
      <h3>Relevé de caisse</h3><span class="sub" id="relMeta"></span>
      <div class="tools no-print">
        <div class="status-tabs pm-tabs" id="pmTabs">
          <div class="status-tab active" data-pm="all">All <span class="pill-count" data-n="all">0</span></div>
          <div class="status-tab" data-pm="CASH">Cash <span class="pill-count" data-n="CASH">0</span></div>
          <div class="status-tab" data-pm="IREMBO">Irembo <span class="pill-count" data-n="IREMBO">0</span></div>
          <div class="status-tab" data-pm="DETTE">Debts <span class="pill-count" data-n="DETTE">0</span></div>
        </div>
        <label class="find"><span class="h-icon" data-icon="search"></span><input id="find" type="search" placeholder="Patient, receipt, receptionist…" aria-label="Find in relevé"></label>
        <button class="btn small" id="csvBtn" title="Download as CSV (Excel)"><span class="h-icon" data-icon="download"></span> CSV</button>
      </div>
    </div>
    <div class="tbl-wrap">
      <table class="inc" id="relTable">
        <thead><tr><th class="nosort">#</th><th class="nosort">Patient</th><th class="nosort">Receipt</th><th class="nosort">Insurance</th><th class="nosort">Items</th><th class="num nosort">Total (RWF)</th><th class="nosort">Payment</th><th class="nosort">Receptionist</th></tr></thead>
        <tbody id="relBody"></tbody>
        <tfoot id="relFoot"></tfoot>
      </table>
    </div>
    <div class="no-print" id="relPager"></div>
    <div class="totals-box" id="totalsBox"></div>
    <div class="signatures-fr">
      <div>Nom, Prénom et Signature du Caissier<span>............................................</span></div>
      <div>Nom, Prénom et Signature du Comptable<span>............................................</span></div>
      <div>Nom, Prénom et Signature du Titulaire<span>............................................</span></div>
    </div>
  </section>
</section>

<!-- ===== Copies des factures ===== -->
<section class="view" id="viewCopies">
  <section class="box">
    <div class="box-head"><h3>Copies des factures</h3><span class="sub" id="copMeta"></span></div>
    <div class="copies-tools no-print">
      <span id="copHint">Each stub is a copy of the receipt as printed at the till.</span>
      <label class="find"><span class="h-icon" data-icon="search"></span><input id="copFind" type="search" placeholder="Receipt or patient ID…" aria-label="Find a receipt copy"></label>
    </div>
    <div class="copies" id="copies"></div>
  </section>
</section>

<script src="../assets/ui/js/icons.js?v=<?= $v ?>"></script>
<script src="../assets/ui/js/pager.js?v=<?= $v ?>"></script>
<script>
(function () {
  'use strict';
  var API = '../app/api/cashier/analysis/';
  var URLS = { releve: API + 'souchelereve_report_api.php', copies: API + 'souchefacture_report_api.php' };
  var $ = function (id) { return document.getElementById(id); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var ic = function (n) { return Icons.svg(n); };
  if (window.self !== window.top) document.body.classList.add('framed');

  var nf = new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 });
  var nf2 = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  function money(v) { return nf.format(Math.round((+v || 0) * 100) / 100); }
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function iso(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
  function parse(s) { var p = String(s).slice(0, 10).split('-'); return new Date(+p[0], +p[1] - 1, +p[2]); }
  var MON = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  var WD = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
  function human(s) { var d = parse(s); return d.getDate() + ' ' + MON[d.getMonth()] + ' ' + d.getFullYear(); }
  function dmy(s) { var d = parse(s); return pad(d.getDate()) + '/' + pad(d.getMonth() + 1) + '/' + d.getFullYear(); }
  function today() { var t = new Date(); t.setHours(0, 0, 0, 0); return t; }
  var rwf = function (v) { return money(v) + '<small>RWF</small>'; };

  function getJSON(url, p) {
    var q = '?' + Object.keys(p).map(function (k) { return k + '=' + encodeURIComponent(p[k]); }).join('&');
    var ctl = 'AbortController' in window ? new AbortController() : null;
    var t = setTimeout(function () { if (ctl) ctl.abort(); }, 45000);
    return fetch(url + q, { credentials: 'same-origin', signal: ctl ? ctl.signal : undefined })
      .then(function (r) { clearTimeout(t); return r.text().then(function (txt) { var j; try { j = JSON.parse(txt); } catch (e) { throw new Error(r.ok ? 'Unexpected response from the server' : 'Server error ' + r.status); } return j; }); },
            function (e) { clearTimeout(t); throw e.name === 'AbortError' ? new Error('The server took too long to answer') : e; });
  }
  function stat(id, v, state) { var c = $(id); c.classList.toggle('is-loading', state === 'loading'); c.querySelector('.val').innerHTML = v; }
  function setAlert(html) { $('alerts').innerHTML = html ? '<div class="alert-box danger">' + ic('alert') + '<div>' + html + '</div></div>' : ''; }

  /* ---------- day + view ---------- */
  var state = { date: iso(today()), view: 'releve' };
  function markDay() {
    var t = iso(today()), y = new Date(today()); y.setDate(y.getDate() - 1); y = iso(y);
    document.querySelectorAll('#dayPresets .seg-tab').forEach(function (el) { el.classList.toggle('active', (el.dataset.preset === 'today' && state.date === t) || (el.dataset.preset === 'yesterday' && state.date === y)); });
    $('day').value = state.date;
    var d = parse(state.date); $('dayLabel').innerHTML = '<b>' + WD[d.getDay()] + ' ' + human(state.date) + '</b>';
    $('prDate').textContent = dmy(state.date);
  }
  function setDay(d) { state.date = d; markDay(); loaded = {}; loadView(); }
  function setView(v) {
    state.view = v;
    document.querySelectorAll('#views .seg-tab').forEach(function (el) { el.classList.toggle('active', el.dataset.view === v); });
    $('viewReleve').classList.toggle('active', v === 'releve'); $('viewCopies').classList.toggle('active', v === 'copies');
    $('printLbl').textContent = v === 'releve' ? 'Print relevé' : 'Print copies';
    try { history.replaceState(null, '', '#' + v); } catch (e) {}
    loadView();
  }
  document.querySelectorAll('#views .seg-tab').forEach(function (el) {
    var go = function () { setView(el.dataset.view); };
    el.addEventListener('click', go); el.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(); } });
  });
  document.querySelectorAll('#dayPresets .seg-tab').forEach(function (el) {
    var go = function () { var d = today(); if (el.dataset.preset === 'yesterday') d.setDate(d.getDate() - 1); setDay(iso(d)); };
    el.addEventListener('click', go); el.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(); } });
  });
  $('day').addEventListener('change', function () { if (this.value) setDay(this.value); });
  var loaded = {};
  function loadView() { if (state.view === 'releve') { if (!loaded.releve) loadReleve(); } else if (!loaded.copies) loadCopies(); }

  /* =====================================================================
     Relevé de caisse
     ===================================================================== */
  var rows = [], totals = null, pm = 'all', rseq = 0;
  var pager = Pager.create($('relPager'), { sizes: [15, 25, 50, 100, 0], size: 25, storeKey: 'souches.rows', onChange: renderReleve, scrollTo: '#viewReleve .tbl-wrap' });

  function loadReleve() {
    var my = ++rseq; setAlert('');
    ['s-fact', 's-paid', 's-reste', 's-caisse', 's-gen'].forEach(function (k) { stat(k, '…', 'loading'); });
    $('relBody').innerHTML = '<tr><td colspan="8"><div class="skel"></div><div class="skel"></div><div class="skel"></div></td></tr>';
    $('relFoot').innerHTML = ''; $('relMeta').textContent = ''; $('totalsBox').innerHTML = '';
    getJSON(URLS.releve, { p1: state.date }).then(function (res) {
      if (my !== rseq) return;
      if (!res || !res.ok || !res.data) throw new Error((res && res.message) || 'Relevé unavailable');
      var d = res.data; totals = d.totals || {};
      rows = (d.rows || []).map(function (r) {
        var kind = r.is_remboursement ? 'REMB' : (+r.paid === 0 && +r.reste > 0) ? 'DETTE' : (String(r.payment_method || 'CASH').toUpperCase() === 'IREMBO' ? 'IREMBO' : 'CASH');
        return { no: +r.no || 0, client: String(r.client_id || ''), name: String(r.client_name || ''), receipt: String(r.receipt_id || ''), insurance: String(r.insurance || ''),
                 items: (r.items || []).map(function (i) { return String(i.text || i.label || '').replace(/^-(?=TM)/, ''); }).filter(Boolean), total: +r.total || 0, kind: kind, invoice: String(r.irembo_invoice || ''),
                 receptionist: String(r.receptionist || ''), paid: +r.paid || 0, reste: +r.reste || 0 };
      });
      if (d.address) { $('prDistrict').textContent = d.address.district ? String(d.address.district).trim().toUpperCase() + ' DISTRICT' : ''; $('prHc').textContent = String(d.address.hc || '').trim().toUpperCase(); }
      loaded.releve = true;
      stat('s-fact', rwf(totals.gtot)); stat('s-paid', rwf(totals.total_paid)); stat('s-reste', rwf(totals.total_reste));
      stat('s-caisse', rwf(totals.total_en_caisse)); stat('s-gen', rwf(totals.total_general));
      $('totalsBox').innerHTML = [['Total factures payées', totals.gtot], ['Total dettes payées', totals.total_paid], ['Total dettes restantes', totals.total_reste], ['Total en caisse', totals.total_en_caisse, 'caisse'], ['Total général', totals.total_general]]
        .map(function (t) { return '<div class="' + (t[2] || '') + '"><div class="k">' + t[0] + '</div><div class="v">' + money(t[1]) + ' RWF</div></div>'; }).join('');
      var cnt = { all: rows.length, CASH: 0, IREMBO: 0, DETTE: 0 };
      rows.forEach(function (r) { if (r.kind === 'DETTE' || r.kind === 'REMB') cnt.DETTE++; else cnt[r.kind]++; });
      document.querySelectorAll('#pmTabs [data-n]').forEach(function (el) { el.textContent = cnt[el.dataset.n]; });
      $('relMeta').textContent = rows.length + ' receipt' + (rows.length === 1 ? '' : 's');
      pager.reset(); renderReleve();
    }).catch(function (e) {
      if (my !== rseq) return;
      rows = []; totals = null;
      ['s-fact', 's-paid', 's-reste', 's-caisse', 's-gen'].forEach(function (k) { stat(k, '–'); });
      $('relBody').innerHTML = '<tr><td colspan="8"><div class="state error">' + ic('alert') + '<span>Could not load the relevé. ' + esc(e.message) + '</span><button class="btn small" type="button" id="relRetry">' + ic('refresh') + ' Retry</button></div></td></tr>';
      $('relRetry').addEventListener('click', loadReleve);
      setAlert('<b>Relevé not loaded.</b> ' + esc(e.message) + ' Figures shown as – are unknown, not zero. Do not print.');
    });
  }
  function badge(r) {
    if (r.kind === 'IREMBO') return '<span class="badge irembo">IREMBO</span>' + (r.invoice ? '<span class="inv">' + esc(r.invoice) + '</span>' : '');
    if (r.kind === 'DETTE') return '<span class="badge dette">DETTE</span><span class="inv">reste ' + money(r.reste) + '</span>';
    if (r.kind === 'REMB') return '<span class="badge remb">REMBOURSEMENT</span><span class="inv">paid ' + money(r.paid) + '</span>';
    return '<span class="badge cash">CASH</span>';
  }
  function renderReleve() {
    var q = $('find').value.trim().toLowerCase(), body = $('relBody');
    if (!rows.length) { body.innerHTML = '<tr><td colspan="8"><div class="state">' + ic('inbox') + 'No receipts on ' + esc(human(state.date)) + '</div></td></tr>'; $('relFoot').innerHTML = ''; pager.slice(0); return; }
    var list = rows.filter(function (r) {
      if (pm === 'DETTE' ? !(r.kind === 'DETTE' || r.kind === 'REMB') : (pm !== 'all' && r.kind !== pm)) return false;
      return !q || (r.name + ' ' + r.client + ' ' + r.receipt + ' ' + r.receptionist + ' ' + r.invoice).toLowerCase().indexOf(q) > -1;
    });
    var pg = pager.slice(list.length);
    body.innerHTML = list.length ? list.slice(pg.from, pg.to).map(function (r) {
      return '<tr><td class="idx">' + r.no + '</td><td><div>' + esc(r.name || '—') + '</div><div class="muted small">ID ' + esc(r.client) + '</div></td><td class="mono">' + esc(r.receipt) + '</td><td>' + (r.insurance ? esc(r.insurance) : '<span class="muted">—</span>') + '</td>' +
        '<td class="items"><div class="it-list">' + r.items.slice(0, 2).map(esc).join('<br>') + (r.items.length > 2 ? '<span class="it-rest" hidden><br>' + r.items.slice(2).map(esc).join('<br>') + '</span>' : '') + '</div>' +
          (r.items.length > 2 ? '<button class="it-more" type="button" data-more="' + (r.items.length - 2) + '">+ ' + (r.items.length - 2) + ' more</button>' : '') + '</td>' +
        '<td class="num amt">' + money(r.total) + '</td><td>' + badge(r) + '</td><td class="small">' + esc(r.receptionist) + '</td></tr>';
    }).join('') : '<tr><td colspan="8"><div class="state">' + ic('search') + 'Nothing matches</div></td></tr>';
    var sum = list.reduce(function (s, r) { return s + r.total; }, 0);
    $('relFoot').innerHTML = '<tr><td></td><td colspan="4">' + (q || pm !== 'all' ? 'Shown (' + list.length + ')' : 'All receipts (' + rows.length + ')') + '</td><td class="num">' + money(sum) + '</td><td colspan="2"></td></tr>';
  }
  $('relBody').addEventListener('click', function (e) {
    var m = e.target.closest('[data-more]'); if (!m) return;
    var rest = m.previousElementSibling.querySelector('.it-rest'); rest.hidden = !rest.hidden; m.textContent = rest.hidden ? '+ ' + m.dataset.more + ' more' : 'Show less';
  });
  $('pmTabs').addEventListener('click', function (e) { var t = e.target.closest('.status-tab'); if (!t) return; pm = t.dataset.pm; document.querySelectorAll('#pmTabs .status-tab').forEach(function (x) { x.classList.toggle('active', x === t); }); pager.reset(); renderReleve(); });
  $('find').addEventListener('input', function () { pager.reset(); renderReleve(); });
  $('csvBtn').addEventListener('click', function () {
    if (!rows.length) return;
    var q = function (s) { s = String(s); return /[",\n;]/.test(s) ? '"' + s.replace(/"/g, '""') + '"' : s; };
    var lines = [['#', 'Patient ID', 'Patient', 'Receipt', 'Insurance', 'Items', 'Total (RWF)', 'Payment', 'Irembo invoice', 'Receptionist']]
      .concat(rows.map(function (r) { return [r.no, r.client, r.name, r.receipt, r.insurance, r.items.join(' | '), r.total, r.kind, r.invoice, r.receptionist]; }));
    lines.push([], ['Total factures payées', totals.gtot], ['Total dettes payées', totals.total_paid], ['Total dettes restantes', totals.total_reste], ['Total en caisse', totals.total_en_caisse], ['Total général', totals.total_general]);
    var blob = new Blob(['﻿' + lines.map(function (l) { return l.map(q).join(','); }).join('\r\n')], { type: 'text/csv;charset=utf-8' });
    var a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'releve-de-caisse_' + state.date + '.csv';
    document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
  });

  /* =====================================================================
     Copies des factures
     ===================================================================== */
  var copies = [], cseq = 0, addr = {};
  function loadCopies() {
    var my = ++cseq;
    $('copies').innerHTML = '<div class="skel"></div><div class="skel"></div>'; $('copMeta').textContent = '';
    getJSON(URLS.copies, { p1: state.date }).then(function (res) {
      if (my !== cseq) return;
      var none = res && !res.ok && /no receipts/i.test(res.message || '');
      if (!none && (!res || !res.ok || !res.data)) throw new Error((res && res.message) || 'Copies unavailable');
      addr = (res.data && res.data.address) || addr;
      var seen = {};
      copies = none ? [] : (res.data.receipts || []).filter(function (r) {   // one stub per receipt, whatever the server sends
        var k = String(r.receipt_id || ''); if (seen[k]) return false; seen[k] = 1; return true;
      }).map(function (r) {
        return { receipt: String(r.receipt_id || ''), client: String(r.client_id || ''), date: String(r.date || ''), by: String(r.by || ''), total: +r.grand_total || 0, lines: (r.lines || []).map(function (l) { return String(l.text || ''); }).filter(Boolean) };
      });
      loaded.copies = true;
      $('copMeta').textContent = copies.length ? copies.length + ' receipt' + (copies.length === 1 ? '' : 's') + ' · ' + money(copies.reduce(function (s, r) { return s + r.total; }, 0)) + ' RWF' : 'none';
      renderCopies();
    }).catch(function (e) {
      if (my !== cseq) return;
      copies = [];
      $('copies').innerHTML = '<div class="state error" style="grid-column:1/-1">' + ic('alert') + '<span>Could not load the copies. ' + esc(e.message) + '</span><button class="btn small" type="button" id="copRetry">' + ic('refresh') + ' Retry</button></div>';
      $('copRetry').addEventListener('click', loadCopies);
    });
  }
  function renderCopies() {
    var q = $('copFind').value.trim().toLowerCase(), el = $('copies');
    if (!copies.length) { el.innerHTML = '<div class="state" style="grid-column:1/-1">' + ic('inbox') + 'No receipts on ' + esc(human(state.date)) + '</div>'; return; }
    var dist = String(addr.district || '').trim().toUpperCase(), hc = String(addr.hc || '').trim().toUpperCase().replace(/\s+HC$/, '');
    el.innerHTML = copies.map(function (r) {
      var hit = q && (r.receipt + ' ' + r.client).toLowerCase().indexOf(q) > -1;
      return '<div class="stub' + (hit ? ' match' : '') + '" data-receipt="' + esc(r.receipt) + '">' +
        '<span class="act no-print"><a class="icon-btn" href="receipt_copy.php?receipt=' + encodeURIComponent(r.receipt) + '&client_id=' + encodeURIComponent(r.client) + '" target="receiptPrint" title="Print this receipt alone">' + ic('print') + '</a></span>' +
        '<div class="copy-tag">*****COPY*****</div><br>REPUBLIC OF RWANDA<br>MINISTRY OF HEALTH<br>' + esc(dist) + ' DISTRICT<br>' + esc(hc) + ' HC<hr>' +
        'RECEIPT #: <b>' + esc(r.receipt) + '</b><hr>CLIENT (#' + esc(r.client) + ')<hr>' +
        '<div class="lines">' + (r.lines.length ? r.lines.map(esc).join('<br>') : '<span class="muted">no items</span>') + '</div><br>' +
        '<div class="tot">TOTAL: ' + money(r.total) + ' FRW</div><hr>Date: ' + esc(r.date) + '<hr>By: ' + esc(r.by || '—') + '</div>';
    }).join('');
    if (q) { var first = el.querySelector('.stub.match'); if (first) first.scrollIntoView({ block: 'center', behavior: 'smooth' }); }
  }
  $('copFind').addEventListener('input', renderCopies);

  /* ---------- print ---------- */
  $('printBtn').addEventListener('click', function () { window.print(); });
  window.addEventListener('beforeprint', function () { if (state.view === 'releve') { pager.all(true); renderReleve(); } });
  window.addEventListener('afterprint', function () { if (state.view === 'releve') { pager.all(false); renderReleve(); } });

  /* ---------- start ---------- */
  markDay();
  setView(location.hash === '#copies' ? 'copies' : 'releve');
})();
</script>
</body>
</html>
