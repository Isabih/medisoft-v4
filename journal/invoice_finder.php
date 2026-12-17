<?php
/* =============================================================================
   journal/invoice_finder.php — Invoice finder (Medisoft UI template)
   -----------------------------------------------------------------------------
   Same API and the same server actions as before:
     ../app/api/cashier/analysis/invoice_finder_api.php
       ?action=list&date=&page=       receipts printed on a day (50 per page)
       ?action=find&receipt=          one receipt: header + lines
       ?action=getClientInfo&client_id=
       ?action=registerDebt  (POST form)   ?action=cancel  (POST json)
   Printing a receipt copy still opens receipt_copy.php.
   No jQuery / Bootstrap / CDN. Previous version: invoice_finder.php.2026-09-26.bak
   ============================================================================= */
session_start();

if (empty($_SESSION['valid_user'])) {
    header("Location: ../login.php");
    exit;
}
/* 15 Dec 2026: Register debt, Irembo invoice and Cancel receipt - accountant, titulaire, data manager (post "manager")
   and admin only. The API checks the same list (app/api/cashier/analysis/invoice_finder_api.php). */
$ifCanEdit = in_array(strtolower(trim((string) ($_SESSION['post'] ?? ''))), ['accountant', 'titulaire', 'manager', 'admin'], true);
$v = '20260926b';   // 15 Dec 2026: Irembo invoice button added (no asset change)
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Invoice Finder · Medisoft</title>
<link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon">
<link rel="stylesheet" href="../assets/ui/css/variables.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/base.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/components.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/forms.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/modals.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/reports.css?v=<?= $v ?>">
<style>
  .row2 { grid-template-columns: minmax(0, 1fr) minmax(0, 1.4fr); }
  @media (max-width: 1100px) { .row2 { grid-template-columns: 1fr; } }

  /* ---- Find box ---- */
  .findbar { display: flex; gap: 6px; padding: 10px 12px; border-bottom: 1px solid var(--border); }
  .findbar .find { flex: 1; }
  .findbar .find input { width: 100%; font-size: 13px; }
  .recent { display: flex; gap: 6px; flex-wrap: wrap; padding: 8px 12px 0; font-size: 11px; color: var(--muted); align-items: center; }
  .recent button { border: 1px solid var(--border); background: var(--surface); border-radius: var(--r-pill); padding: 1px 8px; font-size: 11px; font-family: var(--mono); color: var(--text); cursor: pointer; }
  .recent button:hover { border-color: var(--primary); color: var(--primary); }

  /* ---- Receipt card ---- */
  .rc-head { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 14px; padding: 10px 12px; border-bottom: 1px solid var(--border); background: var(--surface-alt); }
  .rc-head .k { font-size: 10.5px; color: var(--muted); text-transform: uppercase; letter-spacing: .4px; font-weight: 600; }
  .rc-head .v { font-weight: 600; font-size: 13px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .rc-head .v.big { font-size: 16px; color: var(--primary); }
  .rc-total { display: flex; justify-content: space-between; align-items: baseline; padding: 8px 12px; border-top: 1px solid var(--border); background: var(--primary-light); font-weight: 700; color: var(--primary-dark); }
  .rc-total .amt { font-size: 16px; font-variant-numeric: tabular-nums; }
  .rc-actions { display: flex; gap: 6px; flex-wrap: wrap; padding: 10px 12px; border-top: 1px solid var(--border); }
  .rc-actions .spacer { flex: 1; }
  .rc-empty { padding: 34px 12px; }
  .rc-empty .h-icon { width: 26px; height: 26px; }
  .rc-empty p { font-size: 12px; color: var(--muted); max-width: 300px; margin: 6px auto 0; }
  .lines-note { font-size: 11px; color: var(--muted); padding: 6px 12px 0; }

  /* ---- Receipts list ---- */
  .day-tools { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; padding: 8px 12px; border-bottom: 1px solid var(--border); }
  .day-tools input[type=date] { border: 1px solid var(--border); border-radius: var(--r-sm); padding: 4px 6px; font-size: 12px; background: var(--surface); }
  .day-tools .seg-tabs { margin: 0; padding: 3px; }
  .day-tools .seg-tab { padding: 4px 10px; font-size: 12px; }
  .day-tools .find { margin-left: auto; }
  table.inc td.items { max-width: 320px; min-width: 200px; }
  table.inc td .small { white-space: nowrap; }
  .it-list { font-size: 11.5px; color: var(--muted); line-height: 1.4; }
  .it-more { border: 0; background: none; color: var(--primary); font-size: 11px; padding: 0; cursor: pointer; }
  table.inc tbody tr.row-open { cursor: pointer; }
  table.inc tbody tr.row-open:focus-visible { outline: 2px solid var(--primary); outline-offset: -2px; }
  table.inc tbody tr.current { background: var(--primary-light); }
  .badge.ins { background: var(--gray-bg); color: var(--text); }
  .badge.musa { background: var(--success-bg); color: var(--success); }
  .badge.rssb { background: var(--info-bg); color: var(--info); }
  .badge.prive { background: var(--purple-bg); color: var(--purple); }

  /* ---- Debt / cancel modals ---- */
  #debtModal .modal { max-width: 560px; }
  #cancelModal .modal { max-width: 460px; }
  /* 15 Dec 2026: Irembo invoice number of the receipt */
  #iremboModal .modal { max-width: 440px; }
  #iremboModal .field input#iremboNo { font-family: var(--mono); font-size: 15px; letter-spacing: 1px; }
  .rc-head .v.ire { font-family: var(--mono); }
  .rc-head .v.ire.none { font-family: inherit; color: var(--muted); font-weight: 500; font-style: italic; }
  .ire-hint { font-size: 11px; color: var(--muted); margin-top: 4px; }
  /* 15 Dec 2026: coloured receipt actions - Print blue, Debt amber, Irembo green (Cancel stays red) */
  .rc-actions #btnPrint, .rc-actions #btnDebt, .rc-actions #btnIrembo { font-weight: 600; border-width: 1px; border-style: solid; }
  .rc-actions #btnPrint  { background: #E8F1FD; color: #1D5FC4; border-color: #B9D3F6; }
  .rc-actions #btnPrint:hover  { background: #2C7BE5; color: #fff; border-color: #2C7BE5; }
  .rc-actions #btnDebt   { background: #FFF4E0; color: #B26A00; border-color: #F5D49A; }
  .rc-actions #btnDebt:hover   { background: #F59E0B; color: #fff; border-color: #F59E0B; }
  .rc-actions #btnIrembo { background: #E6F6EE; color: #13804A; border-color: #A9DEC2; }
  .rc-actions #btnIrembo:hover { background: #16A34A; color: #fff; border-color: #16A34A; }
  .rc-actions #btnPrint .h-icon, .rc-actions #btnDebt .h-icon, .rc-actions #btnIrembo .h-icon { color: inherit; }
  .rc-actions button:disabled { opacity: .55; cursor: not-allowed; }
  .rc-actions .rc-locked { font-size: 11px; color: var(--muted); font-style: italic; align-self: center; }
  .rc-actions button:disabled:hover { filter: none; }
  .form-grid.cols-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 10px 14px; }
  .form-grid .span-2 { grid-column: span 2; }
  .field label { font-size: 11px; font-weight: 600; color: var(--muted); display: block; margin-bottom: 3px; }
  .field input, .field textarea { width: 100%; border: 1px solid var(--border); border-radius: var(--r-sm); padding: 6px 8px; font-size: 12.5px; background: var(--surface); }
  .field input[readonly] { background: var(--surface-alt); color: var(--muted); }
  .field input:focus, .field textarea:focus { outline: none; border-color: var(--primary); box-shadow: var(--focus-ring); }
  .field .error { color: var(--danger); font-size: 11px; margin-top: 3px; min-height: 0; }
  .field input.invalid { border-color: var(--danger); }
  .field input.invalid ~ .error, .field textarea.invalid ~ .error { display: block; }   /* 15 Dec 2026: forms.css shows .error only for .field.is-invalid - this page marks the input */
  .reste { display: flex; justify-content: space-between; align-items: baseline; padding: 8px 10px; border-radius: var(--r-md); background: var(--danger-bg); color: var(--danger); font-weight: 700; margin-top: 4px; }
  .reste.zero { background: var(--success-bg); color: var(--success); }
  .reste small { font-weight: 500; font-size: 11px; }
  .c-ico .h-icon { width: 20px; height: 20px; }
  .modal.confirm .modal-content > div:last-child { flex: 1; min-width: 0; }
  .modal.confirm h2 { font-size: 15px; margin-bottom: 4px; }
  .modal.confirm p { font-size: 12px; color: var(--muted); margin-bottom: 8px; }
  .btn.loading { position: relative; color: transparent !important; pointer-events: none; }
  @media (max-width: 520px) { .form-grid.cols-2 { grid-template-columns: 1fr; } .form-grid .span-2 { grid-column: auto; } .rc-head { grid-template-columns: 1fr; } }
</style>
</head>
<body>

<div class="standalone-only"><h1>Invoice finder</h1></div>
<div id="alerts"></div>

<div class="row2">
  <!-- ===== Find one receipt ===== -->
  <section class="box" id="findBox">
    <div class="box-head"><h3>Find a receipt</h3><span class="sub">by receipt number</span></div>
    <form class="findbar" id="findForm">
      <label class="find"><span class="h-icon" data-icon="search"></span><input id="receiptNo" type="text" inputmode="numeric" pattern="[0-9]*" placeholder="Receipt number, e.g. 8999" aria-label="Receipt number" autocomplete="off"></label>
      <button class="btn btn-primary small" type="submit"><span class="h-icon" data-icon="search"></span> Find</button>
    </form>
    <div class="recent" id="recent" hidden></div>
    <div id="receiptCard">
      <div class="state rc-empty" style="flex-direction:column"><span class="h-icon" data-icon="file"></span><div>Type a receipt number, or click a receipt in the list</div><p><?= $ifCanEdit ? 'You can then print a copy, register a debt, set the Irembo invoice, or cancel the receipt.' : 'You can then print a copy.' ?></p></div>
    </div>
  </section>

  <!-- ===== Receipts printed on a day ===== -->
  <section class="box">
    <div class="box-head"><h3>Receipts printed</h3><span class="sub" id="dayMeta"></span></div>
    <div class="day-tools">
      <div class="seg-tabs" id="dayPresets">
        <div class="seg-tab active" data-preset="today" tabindex="0">Today</div>
        <div class="seg-tab" data-preset="yesterday" tabindex="0">Yesterday</div>
      </div>
      <label class="sr-only" for="day">Date</label><input type="date" id="day">
      <label class="find"><span class="h-icon" data-icon="search"></span><input id="filter" type="search" placeholder="Filter this page…" aria-label="Filter receipts on this page"></label>
    </div>
    <div class="tbl-wrap">
      <table class="inc" id="dayTable">
        <thead><tr><th class="nosort">#</th><th class="nosort">Receipt</th><th class="nosort">Patient</th><th class="nosort">Insurance</th><th class="nosort">Items</th><th class="num nosort">Total (RWF)</th><th class="nosort">Cashier</th></tr></thead>
        <tbody id="dayBody"></tbody>
        <tfoot id="dayFoot"></tfoot>
      </table>
    </div>
    <div id="dayPager"></div>
  </section>
</div>

<!-- ===== Register debt ===== -->
<div class="modal-overlay" id="debtModal" role="dialog" aria-modal="true" aria-labelledby="debtTitle" aria-hidden="true">
  <div class="modal">
    <div class="modal-header plain">
      <div class="ava-lg" style="background:var(--warning-bg);color:var(--warning);width:40px;height:40px"><span class="h-icon" data-icon="alert" style="width:20px;height:20px"></span></div>
      <div class="hd-body"><h2 id="debtTitle" style="font-size:15px">Register a debt</h2><div class="pat-sub" id="debtSub"></div></div>
      <button class="close-btn" type="button" data-close aria-label="Close"><span class="h-icon" data-icon="close"></span></button>
    </div>
    <form id="debtForm" novalidate>
      <div class="modal-body"><div class="modal-content" style="padding:14px 18px">
        <input type="hidden" name="receipt"><input type="hidden" name="client_id">
        <div class="form-grid cols-2">
          <div class="field"><label>National ID</label><input name="nid" readonly></div>
          <div class="field"><label>Telephone</label><input name="tel" readonly></div>
          <div class="field"><label>District</label><input name="district" readonly></div>
          <div class="field"><label>Sector</label><input name="sec" readonly></div>
          <div class="field"><label>Cell</label><input name="cell" readonly></div>
          <div class="field"><label>Village</label><input name="village" readonly></div>
          <div class="field"><label>Total to pay (RWF)</label><input name="amount" readonly></div>
          <div class="field"><label>Amount available now (RWF) <span class="req">*</span></label><input name="dispo" type="number" min="0" step="0.01" required inputmode="decimal"><div class="error"></div></div>
          <div class="field"><label>Date</label><input name="date" type="date" required></div>
          <div class="field"><label>Promised payment date</label><input name="pdate" type="date" required></div>
          <div class="span-2"><div class="reste" id="reste"><span>Remaining debt</span><span><span id="resteAmt">–</span> <small>RWF</small></span></div></div>
        </div>
        <div class="lines-note" style="padding:8px 0 0" id="debtNote"></div>
      </div></div>
      <div class="modal-footer">
        <button class="btn small" type="button" data-close>Cancel</button>
        <button class="btn small btn-primary" type="submit" id="debtSave"><span class="h-icon" data-icon="save"></span> Register debt</button>
      </div>
    </form>
  </div>
</div>

<!-- ===== Irembo invoice number (15 Dec 2026) ===== -->
<div class="modal-overlay" id="iremboModal" role="dialog" aria-modal="true" aria-labelledby="iremboTitle" aria-hidden="true">
  <div class="modal">
    <div class="modal-header plain">
      <div class="ava-lg" style="background:var(--info-bg);color:var(--info);width:40px;height:40px"><span class="h-icon" data-icon="globe" style="width:20px;height:20px"></span></div>
      <div class="hd-body"><h2 id="iremboTitle" style="font-size:15px">Irembo invoice number</h2><div class="pat-sub" id="iremboSub"></div></div>
      <button class="close-btn" type="button" data-close aria-label="Close"><span class="h-icon" data-icon="close"></span></button>
    </div>
    <form id="iremboForm" novalidate>
      <div class="modal-body"><div class="modal-content" style="padding:14px 18px">
        <div class="field"><label>Current number</label><input id="iremboOld" readonly></div>
        <div class="field" style="margin-top:10px"><label for="iremboNo">New Irembo invoice number <span class="req">*</span></label>
          <input id="iremboNo" type="text" inputmode="numeric" maxlength="12" autocomplete="off" placeholder="88xxxxxxxxxx">
          <div class="error"></div>
          <div class="ire-hint">12 digits, starting with 88. Saving marks the receipt as paid through Irembo, so it is counted in the Irembo report. Leave it empty and save to remove the number (the receipt is then counted as cash).</div>
        </div>
      </div></div>
      <div class="modal-footer">
        <button class="btn small" type="button" data-close>Cancel</button>
        <button class="btn small btn-primary" type="submit" id="iremboSave"><span class="h-icon" data-icon="save"></span> Save</button>
      </div>
    </form>
  </div>
</div>

<!-- ===== Cancel receipt ===== -->
<div class="modal-overlay" id="cancelModal" role="dialog" aria-modal="true" aria-labelledby="cancelTitle" aria-hidden="true">
  <div class="modal confirm danger">
    <form id="cancelForm" novalidate>
      <div class="modal-content">
        <div class="c-ico"><span class="h-icon" data-icon="trash"></span></div>
        <div>
          <h2 id="cancelTitle">Cancel this receipt?</h2>
          <p id="cancelSub"></p>
          <p>The receipt is marked as cancelled and its lines are moved to the recycle bin. This cannot be undone from here.</p>
          <div class="field"><label for="why">Reason <span class="req">*</span></label><textarea id="why" name="why" rows="3" required placeholder="Why is this receipt being cancelled?"></textarea><div class="error"></div></div>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn small" type="button" data-close>Keep receipt</button>
        <button class="btn small btn-danger" type="submit" id="cancelGo"><span class="h-icon" data-icon="trash"></span> <span id="cancelLbl">Cancel receipt</span></button>
      </div>
    </form>
  </div>
</div>

<script src="../assets/ui/js/icons.js?v=<?= $v ?>"></script>
<script src="../assets/ui/js/rui.js?v=<?= $v ?>"></script>
<script>
(function () {
  'use strict';
  var API = '../app/api/cashier/analysis/invoice_finder_api.php';
  var CAN_EDIT = <?= $ifCanEdit ? 'true' : 'false' ?>;   // 15 Dec 2026: accountant, titulaire, data manager, admin
  var $ = function (id) { return document.getElementById(id); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var ic = function (n) { return Icons.svg(n); };
  var toast = RUI.toast;
  if (window.self !== window.top) document.body.classList.add('framed');

  var nf = new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 });
  var nf2 = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  function money(v) { return nf.format(Math.round((+v || 0) * 100) / 100); }
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function iso(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }   // local, never toISOString()
  function parse(s) { var p = String(s).slice(0, 10).split('-'); return new Date(+p[0], +p[1] - 1, +p[2]); }
  var MON = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  function human(s) { if (!s) return ''; var d = parse(s); return d.getDate() + ' ' + MON[d.getMonth()] + ' ' + d.getFullYear(); }
  function today() { var t = new Date(); t.setHours(0, 0, 0, 0); return t; }
  var NS = 'live:' + 'finder:'; // live Medisoft namespace (page is always served by Medisoft PHP)

  /* ---------- fetch ---------- */
  function request(params, opts) {
    var q = '?' + Object.keys(params).map(function (k) { return k + '=' + encodeURIComponent(params[k]); }).join('&');
    var ctl = 'AbortController' in window ? new AbortController() : null;
    var t = setTimeout(function () { if (ctl) ctl.abort(); }, 30000);
    var init = { credentials: 'same-origin', signal: ctl ? ctl.signal : undefined };
    if (opts && opts.body) { init.method = 'POST'; init.body = opts.body; if (opts.json) init.headers = { 'Content-Type': 'application/json' }; }
    return fetch(API + q, init)
      .then(function (r) { clearTimeout(t); return r.text().then(function (txt) { var j; try { j = JSON.parse(txt); } catch (e) { throw new Error(r.ok ? 'Unexpected response from the server' : 'Server error ' + r.status); } return j; }); },
            function (e) { clearTimeout(t); throw e.name === 'AbortError' ? new Error('The server took too long to answer') : e; });
  }
  function setAlert(html, type) { $('alerts').innerHTML = html ? '<div class="alert-box ' + (type || 'danger') + '">' + ic(type === 'warn' ? 'info' : 'alert') + '<div>' + html + '</div></div>' : ''; }
  function busy(btn, on) { btn.classList.toggle('loading', on); btn.disabled = on; }

  /* =====================================================================
     Receipts printed on a day (server pages of 50)
     ===================================================================== */
  /* The server returns pages of 50 (fixed in ReceiptController). The page shows
     10 at a time: view page v uses server page ceil(v/5) and rows ((v-1)%5)*10 … +10.
     Page numbers run across the whole day, so page 6 is receipts 51–60. */
  var PAGE = 10;
  var day = { date: iso(today()), view: 1, srv: 0, rows: [], total: 0, limit: 50 }, dseq = 0;
  function srvOf(v) { return Math.ceil(v * PAGE / day.limit); }

  function markDay() {
    var t = iso(today()), y = new Date(today()); y.setDate(y.getDate() - 1); y = iso(y);
    document.querySelectorAll('#dayPresets .seg-tab').forEach(function (el) { el.classList.toggle('active', (el.dataset.preset === 'today' && day.date === t) || (el.dataset.preset === 'yesterday' && day.date === y)); });
    $('day').value = day.date;
  }
  function goPage(v) {
    day.view = Math.max(1, v || 1);
    if (day.srv === srvOf(day.view) && day.rows.length) { renderDay(); return; }
    loadDay();
  }
  function loadDay() {
    var my = ++dseq, want = srvOf(day.view); markDay();
    $('dayBody').innerHTML = '<tr><td colspan="7"><div class="skel"></div><div class="skel"></div><div class="skel"></div></td></tr>';
    $('dayFoot').innerHTML = ''; $('dayMeta').textContent = ''; $('dayPager').innerHTML = '';
    request({ action: 'list', date: day.date, page: want }).then(function (res) {
      if (my !== dseq) return;
      if (!res || !Array.isArray(res.data)) throw new Error((res && res.message) || 'Unexpected response');
      day.rows = res.data.map(function (r) {
        var items = String(r.items || '').split(/<br\s*\/?>/i).map(function (s) { return s.replace(/<[^>]*>/g, '').trim(); }).filter(Boolean);
        return { receipt: String(r.receipt_id || ''), name: String(r.names || ''), client: String(r.patient_id || ''), insurance: String(r.insurance || ''), items: items,
                 total: parseFloat(String(r.total || '0').replace(/[^0-9.\-]/g, '')) || 0, date: String(r.receipt_date || ''), user: String(r.user_id || '') };
      });
      day.total = +res.total || 0; day.limit = +res.limit || 50; day.srv = want;
      var pages = Math.max(1, Math.ceil(day.total / PAGE)); if (day.view > pages) day.view = pages;
      $('dayMeta').textContent = day.total ? day.total + ' receipt' + (day.total === 1 ? '' : 's') + ' on ' + human(day.date) : 'none on ' + human(day.date);
      renderDay();
    }).catch(function (e) {
      if (my !== dseq) return;
      day.rows = []; day.total = 0; day.srv = 0;
      $('dayBody').innerHTML = '<tr><td colspan="7"><div class="state error">' + ic('alert') + '<span>Could not load the receipts. ' + esc(e.message) + '</span><button class="btn small" type="button" id="dayRetry">' + ic('refresh') + ' Retry</button></div></td></tr>';
      $('dayRetry').addEventListener('click', loadDay);
    });
  }
  function insBadge(s) {
    var k = s.toLowerCase(), cls = k.indexOf('musa') > -1 ? 'musa' : k.indexOf('rssb') > -1 ? 'rssb' : k.indexOf('prive') > -1 || k.indexOf('priv') > -1 ? 'prive' : 'ins';
    return s ? '<span class="badge ' + cls + '">' + esc(s) + '</span>' : '<span class="muted">—</span>';
  }
  function rowHtml(r, n) {
    return '<tr class="row-open' + (r.receipt === current ? ' current' : '') + '" tabindex="0" data-receipt="' + esc(r.receipt) + '" title="Open receipt ' + esc(r.receipt) + '">' +
      '<td class="idx">' + n + '</td><td class="mono">' + esc(r.receipt) + '</td>' +
      '<td><div>' + esc(r.name || '—') + '</div><div class="muted small">ID ' + esc(r.client) + '</div></td>' +
      '<td>' + insBadge(r.insurance) + '</td>' +
      '<td class="items"><div class="it-list">' + r.items.slice(0, 2).map(esc).join('<br>') + (r.items.length > 2 ? '<span class="it-rest" hidden><br>' + r.items.slice(2).map(esc).join('<br>') + '</span>' : '') + '</div>' +
        (r.items.length > 2 ? '<button class="it-more" type="button" data-more="' + (r.items.length - 2) + '">+ ' + (r.items.length - 2) + ' more</button>' : '') + '</td>' +
      '<td class="num amt">' + nf2.format(r.total) + '</td><td class="small">' + esc(r.user) + '</td></tr>';
  }
  function renderDay() {
    var q = $('filter').value.trim().toLowerCase(), body = $('dayBody');
    if (!day.rows.length) { body.innerHTML = '<tr><td colspan="7"><div class="state">' + ic('inbox') + 'No receipts printed on ' + esc(human(day.date)) + '</div></td></tr>'; $('dayFoot').innerHTML = ''; renderPager(); return; }
    var srvOff = (day.srv - 1) * day.limit, sum, foot;
    if (q) {
      // Filter searches the 50 receipts loaded from the server, without paging
      var list = day.rows.filter(function (r) { return (r.name + ' ' + r.client + ' ' + r.receipt + ' ' + r.user).toLowerCase().indexOf(q) > -1; });
      body.innerHTML = list.length ? list.map(function (r) { return rowHtml(r, srvOff + day.rows.indexOf(r) + 1); }).join('')
        : '<tr><td colspan="7"><div class="state">' + ic('search') + 'No match for “' + esc(q) + '” among receipts ' + (srvOff + 1) + '–' + (srvOff + day.rows.length) + '</div></td></tr>';
      sum = list.reduce(function (s, r) { return s + r.total; }, 0);
      foot = 'Matching “' + esc(q) + '” among receipts ' + (srvOff + 1) + '–' + (srvOff + day.rows.length) + ' (' + list.length + ')';
    } else {
      var start = ((day.view - 1) % (day.limit / PAGE)) * PAGE, slice = day.rows.slice(start, start + PAGE);
      body.innerHTML = slice.map(function (r, k) { return rowHtml(r, srvOff + start + k + 1); }).join('');
      sum = slice.reduce(function (s, r) { return s + r.total; }, 0);
      foot = 'This page · ' + slice.length + ' of ' + day.total + ' receipts';
    }
    $('dayFoot').innerHTML = '<tr><td></td><td colspan="4">' + foot + '</td><td class="num">' + nf2.format(sum) + '</td><td></td></tr>';
    renderPager(!!q);
  }
  function renderPager(hidden) {
    var el = $('dayPager'), pages = Math.max(1, Math.ceil(day.total / PAGE));
    if (hidden || day.total <= PAGE) { el.innerHTML = ''; el.classList.remove('pagination'); el.hidden = true; return; }
    el.hidden = false; el.classList.add('pagination');
    var from = (day.view - 1) * PAGE + 1, to = Math.min(day.total, day.view * PAGE), btns = '', last = 0;
    for (var p = 1; p <= pages; p++) {
      if (pages > 7 && p !== 1 && p !== pages && Math.abs(p - day.view) > 1) continue;
      if (last && p - last > 1) btns += '<span class="gap">…</span>';
      btns += '<button type="button" class="' + (p === day.view ? 'active' : '') + '" data-page="' + p + '"' + (p === day.view ? ' aria-current="page"' : '') + '>' + p + '</button>'; last = p;
    }
    el.innerHTML = '<span>Showing <b>' + from + '–' + to + '</b> of <b>' + day.total + '</b> · ' + PAGE + ' per page</span><div class="pager"><button type="button" data-page="' + (day.view - 1) + '"' + (day.view === 1 ? ' disabled' : '') + ' aria-label="Previous page">‹</button>' + btns + '<button type="button" data-page="' + (day.view + 1) + '"' + (day.view === pages ? ' disabled' : '') + ' aria-label="Next page">›</button></div>';
  }
  $('dayPager').addEventListener('click', function (e) { var b = e.target.closest('button[data-page]'); if (b && !b.disabled) { goPage(+b.dataset.page); $('dayTable').scrollIntoView({ block: 'nearest' }); } });
  $('dayPager').addEventListener('keydown', function (e) { var pages = Math.ceil(day.total / PAGE); if (e.key === 'ArrowLeft' && day.view > 1) goPage(day.view - 1); if (e.key === 'ArrowRight' && day.view < pages) goPage(day.view + 1); });
  $('day').addEventListener('change', function () { if (this.value) { day.date = this.value; $('filter').value = ''; day.view = 1; day.srv = 0; loadDay(); } });
  document.querySelectorAll('#dayPresets .seg-tab').forEach(function (el) {
    var go = function () { var d = today(); if (el.dataset.preset === 'yesterday') d.setDate(d.getDate() - 1); day.date = iso(d); $('filter').value = ''; day.view = 1; day.srv = 0; loadDay(); };
    el.addEventListener('click', go); el.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(); } });
  });
  $('filter').addEventListener('input', renderDay);
  $('dayBody').addEventListener('click', function (e) {
    var m = e.target.closest('[data-more]');
    if (m) { var rest = m.previousElementSibling.querySelector('.it-rest'); rest.hidden = !rest.hidden; m.textContent = rest.hidden ? '+ ' + m.dataset.more + ' more' : 'Show less'; e.stopPropagation(); return; }
    var tr = e.target.closest('tr[data-receipt]'); if (tr) openReceipt(tr.dataset.receipt);
  });
  $('dayBody').addEventListener('keydown', function (e) { if ((e.key === 'Enter' || e.key === ' ') && e.target.matches('tr[data-receipt]')) { e.preventDefault(); openReceipt(e.target.dataset.receipt); } });

  /* =====================================================================
     One receipt
     ===================================================================== */
  var current = null, rec = null, rseq = 0, recent = [];
  try { recent = JSON.parse(localStorage.getItem(NS + 'recent') || '[]'); } catch (e) { recent = []; }
  function remember(id) {
    recent = [id].concat(recent.filter(function (x) { return x !== id; })).slice(0, 6);
    try { localStorage.setItem(NS + 'recent', JSON.stringify(recent)); } catch (e) {}
    drawRecent();
  }
  function drawRecent() {
    var el = $('recent'); el.hidden = !recent.length;
    el.innerHTML = recent.length ? 'Recent: ' + recent.map(function (id) { return '<button type="button" data-open="' + esc(id) + '">' + esc(id) + '</button>'; }).join('') : '';
  }
  $('recent').addEventListener('click', function (e) { var b = e.target.closest('[data-open]'); if (b) openReceipt(b.dataset.open); });
  drawRecent();

  $('findForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var id = $('receiptNo').value.trim().replace(/\D/g, '');
    if (!id) { $('receiptNo').focus(); return; }
    openReceipt(id);
  });

  function openReceipt(id) {
    id = String(id); var my = ++rseq; current = id; rec = null;
    $('receiptNo').value = id;
    document.querySelectorAll('#dayBody tr.current').forEach(function (t) { t.classList.remove('current'); });
    var row = document.querySelector('#dayBody tr[data-receipt="' + CSS.escape(id) + '"]'); if (row) row.classList.add('current');
    $('receiptCard').innerHTML = '<div style="padding:12px"><div class="skel"></div><div class="skel"></div><div class="skel"></div></div>';
    if (window.innerWidth <= 1100) $('findBox').scrollIntoView({ block: 'start', behavior: 'smooth' });
    request({ action: 'find', receipt: id }).then(function (res) {
      if (my !== rseq) return;
      if (!res || res.error || !res.header) { renderNotFound(id, (res && res.error) || 'Receipt not found'); return; }
      var h = res.header, lines = ((res.items && res.items.rows) || []).filter(function (l) { return l.desc !== null && l.desc !== ''; });
      var ire = res.irembo || {};
      rec = { id: id, name: String(h.beneficiary || ''), client: String(h.patient_id || ''), date: String(h.receipt_date || ''),
              irembo: String(ire.invoice || ''), cancelled: +ire.cancelled === 1,
              lines: lines.map(function (l) { return { desc: String(l.desc), qty: +l.qty || 0, unit: +l.unit || 0 }; }) };
      rec.total = rec.lines.reduce(function (s, l) { return s + l.qty * l.unit; }, 0);
      remember(id); renderReceipt();
    }).catch(function (e) {
      if (my !== rseq) return;
      $('receiptCard').innerHTML = '<div class="state error">' + ic('alert') + '<span>Could not load receipt ' + esc(id) + '. ' + esc(e.message) + '</span><button class="btn small" type="button" id="rcRetry">' + ic('refresh') + ' Retry</button></div>';
      $('rcRetry').addEventListener('click', function () { openReceipt(id); });
    });
  }
  function renderNotFound(id, msg) {
    $('receiptCard').innerHTML = '<div class="state rc-empty" style="flex-direction:column">' + ic('search') + '<div><b>Receipt ' + esc(id) + '</b> — ' + esc(msg) + '</div><p>Check the number on the printed receipt. Receipts printed on a given day are listed on the right.</p></div>';
  }
  function renderReceipt() {
    var r = rec, el = $('receiptCard');
    el.innerHTML =
      '<div class="rc-head">' +
        '<div><div class="k">Receipt</div><div class="v big">#' + esc(r.id) + '</div></div>' +
        '<div><div class="k">Date</div><div class="v">' + esc(human(r.date) || '—') + '</div></div>' +
        '<div><div class="k">Patient</div><div class="v" title="' + esc(r.name) + '">' + esc(r.name || '—') + '</div></div>' +
        '<div><div class="k">Patient ID</div><div class="v">' + esc(r.client || '—') + '</div></div>' +
        '<div><div class="k">Irembo invoice</div><div class="v ire' + (r.irembo ? '' : ' none') + '" id="rcIrembo">' + (r.irembo ? esc(r.irembo) : 'none') + '</div></div>' +
        (r.cancelled ? '<div><div class="k">Status</div><div class="v" style="color:var(--danger)">Cancelled</div></div>' : '') +
      '</div>' +
      (r.lines.length
        ? '<div class="tbl-wrap" style="max-height:none"><table class="inc"><thead><tr><th class="nosort">#</th><th class="nosort">Item</th><th class="num nosort">Qty</th><th class="num nosort">Unit</th><th class="num nosort">Total</th></tr></thead><tbody>' +
          r.lines.map(function (l, i) { return '<tr><td class="idx">' + (i + 1) + '</td><td>' + esc(l.desc) + '</td><td class="num">' + nf.format(l.qty) + '</td><td class="num">' + nf2.format(l.unit) + '</td><td class="num amt">' + nf2.format(l.qty * l.unit) + '</td></tr>'; }).join('') +
          '</tbody></table></div><div class="rc-total"><span>Total</span><span class="amt">' + nf2.format(r.total) + ' <small>RWF</small></span></div>'
        : '<div class="state">' + ic('inbox') + 'No lines found on this receipt</div>') +
      '<div class="rc-actions no-print">' +
        '<button class="btn small" type="button" id="btnPrint"><span class="h-icon" data-icon="print"></span> Print copy</button>' +
        (CAN_EDIT
          ? '<button class="btn small" type="button" id="btnDebt"' + (r.total > 0 ? '' : ' disabled') + '><span class="h-icon" data-icon="clock"></span> Register debt</button>' +
            '<button class="btn small" type="button" id="btnIrembo"' + (r.cancelled ? ' disabled title="Cancelled receipt"' : '') + '><span class="h-icon" data-icon="globe"></span> ' + (r.irembo ? 'Update Irembo invoice' : 'Add Irembo invoice') + '</button>' +
            '<span class="spacer"></span>' +
            '<button class="btn small btn-outline-danger" type="button" id="btnCancel"><span class="h-icon" data-icon="trash"></span> Cancel receipt</button>'
          : '<span class="spacer"></span><span class="rc-locked">Debt, Irembo invoice and cancellation: accountant, titulaire, data manager or admin</span>') +
      '</div>';
    Icons.hydrate(el);
    $('btnPrint').addEventListener('click', function () {
      window.open('receipt_copy.php?receipt=' + encodeURIComponent(r.id) + '&client_id=' + encodeURIComponent(r.client) + '&cname=' + encodeURIComponent(r.name), 'receiptPrint', 'width=800,height=700,scrollbars=yes');
    });
    if (CAN_EDIT) {
      $('btnDebt').addEventListener('click', openDebt);
      $('btnIrembo').addEventListener('click', openIrembo);
      $('btnCancel').addEventListener('click', openCancel);
    }
  }

  /* =====================================================================
     Register debt
     ===================================================================== */
  var debtForm = $('debtForm');
  function fv(name) { return debtForm.elements[name]; }
  function openDebt() {
    if (!rec) return;
    var btn = $('btnDebt'); busy(btn, true);
    request({ action: 'getClientInfo', client_id: rec.client }).then(function (info) {
      busy(btn, false);
      info = info || {};
      debtForm.reset();
      fv('receipt').value = rec.id; fv('client_id').value = rec.client;
      fv('nid').value = info.nida || ''; fv('tel').value = info.tel || ''; fv('district').value = info.district || '';
      fv('sec').value = info.sector || ''; fv('cell').value = info.cell || ''; fv('village').value = info.village || '';
      fv('amount').value = Math.round(rec.total * 100) / 100; fv('dispo').value = ''; fv('dispo').max = String(Math.round(rec.total * 100) / 100);
      var t = iso(today()); fv('date').value = t; fv('pdate').value = t; fv('pdate').min = t;
      $('debtSub').textContent = 'Receipt #' + rec.id + ' · ' + (rec.name || 'Patient ' + rec.client) + ' · ' + nf2.format(rec.total) + ' RWF';
      $('debtNote').textContent = (info.nida || info.tel) ? '' : 'No ID or telephone is on file for this patient. Ask for them: the debt record will be hard to follow up without them.';
      updateReste(); clearErr(fv('dispo'));
      RUI.modal.open($('debtModal'), { focus: '[name=dispo]' });
    }).catch(function (e) { busy(btn, false); toast('Could not load the patient details', e.message, { type: 'danger' }); });
  }
  function updateReste() {
    var amt = +fv('amount').value || 0, d = fv('dispo').value === '' ? null : +fv('dispo').value;
    var box = $('reste'), r = d == null ? null : Math.round((amt - d) * 100) / 100;
    $('resteAmt').textContent = r == null ? '–' : nf2.format(Math.max(0, r));
    box.classList.toggle('zero', r != null && r <= 0);
    box.firstElementChild.textContent = r != null && r <= 0 ? 'Nothing left to pay' : 'Remaining debt';
  }
  function err(input, msg) { input.classList.add('invalid'); var e = input.parentNode.querySelector('.error'); if (e) e.textContent = msg; }
  function clearErr(input) { input.classList.remove('invalid'); var e = input.parentNode.querySelector('.error'); if (e) e.textContent = ''; }
  fv('dispo').addEventListener('input', function () { clearErr(this); updateReste(); });
  debtForm.addEventListener('submit', function (e) {
    e.preventDefault();
    var amt = +fv('amount').value || 0, d = fv('dispo').value === '' ? NaN : +fv('dispo').value;
    if (isNaN(d) || d < 0) return err(fv('dispo'), 'Enter the amount the patient pays now (0 if nothing).');
    if (d > amt) return err(fv('dispo'), 'Cannot be more than the total to pay (' + nf2.format(amt) + ').');
    if (!fv('date').value || !fv('pdate').value) return toast('Both dates are required', '', { type: 'warning' });
    var save = $('debtSave'); busy(save, true);
    request({ action: 'registerDebt' }, { body: new FormData(debtForm) }).then(function (res) {
      busy(save, false);
      if (!res || !res.success) throw new Error((res && res.message) || 'The server did not confirm the debt');
      RUI.modal.close($('debtModal'));
      toast('Debt registered', 'Receipt #' + rec.id + ' · remaining ' + nf2.format(Math.max(0, amt - d)) + ' RWF', { type: 'success' });
      openReceipt(rec.id); if (day.date === fv('date').value) loadDay();
    }).catch(function (e) { busy(save, false); toast('Debt not saved', e.message, { type: 'danger' }); });
  });

  /* =====================================================================
     Irembo invoice number (15 Dec 2026)
     ===================================================================== */
  function openIrembo() {
    if (!rec || rec.cancelled) return;
    $('iremboForm').reset(); clearErr($('iremboNo'));
    $('iremboOld').value = rec.irembo || 'none';
    $('iremboNo').value = rec.irembo || '';
    $('iremboSub').textContent = 'Receipt #' + rec.id + ' · ' + (rec.name || 'Patient ' + rec.client) + ' · ' + nf2.format(rec.total) + ' RWF';
    RUI.modal.open($('iremboModal'), { focus: '#iremboNo' });
    setTimeout(function () { try { $('iremboNo').select(); } catch (e) {} }, 60);
  }
  $('iremboNo').addEventListener('input', function () { this.value = this.value.replace(/\D+/g, '').slice(0, 12); clearErr(this); });
  $('iremboForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var v = $('iremboNo').value.replace(/\D+/g, '');
    if (v !== '' && !/^88\d{10}$/.test(v)) return err($('iremboNo'), 'An Irembo invoice number has 12 digits and starts with 88.');
    if (v === (rec.irembo || '')) { RUI.modal.close($('iremboModal')); return; }
    if (v === '' && !confirmRemove()) return;
    var save = $('iremboSave'), id = rec.id; busy(save, true);
    request({ action: 'setIrembo' }, { body: JSON.stringify({ receipt: id, invoice: v }), json: true }).then(function (res) {
      busy(save, false);
      if (!res || !res.success) throw new Error((res && res.message) || 'The server did not confirm the change');
      RUI.modal.close($('iremboModal'));
      toast(v ? 'Irembo invoice saved' : 'Irembo invoice removed', 'Receipt #' + id + (v ? ' · ' + v : ''), { type: 'success' });
      openReceipt(id);
    }).catch(function (e2) { busy(save, false); err($('iremboNo'), e2.message); });
  });
  var removeArmed = false;
  function confirmRemove() {   // a second click on Save confirms removing the number
    if (removeArmed) { removeArmed = false; return true; }
    removeArmed = true; setTimeout(function () { removeArmed = false; }, 6000);
    err($('iremboNo'), 'The number will be removed and the receipt counted as cash. Click Save again to confirm.');
    return false;
  }

  /* =====================================================================
     Cancel receipt
     ===================================================================== */
  function openCancel() {
    if (!rec) return;
    $('cancelForm').reset(); clearErr($('why'));
    $('cancelSub').textContent = 'Receipt #' + rec.id + ' · ' + (rec.name || 'Patient ' + rec.client) + ' · ' + nf2.format(rec.total) + ' RWF';
    $('cancelLbl').textContent = 'Cancel receipt #' + rec.id;
    RUI.modal.open($('cancelModal'), { focus: '#why' });
  }
  $('why').addEventListener('input', function () { clearErr(this); });
  $('cancelForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var why = $('why').value.trim();
    if (why.length < 3) return err($('why'), 'Give a reason — it is kept with the cancelled receipt.');
    var go = $('cancelGo'), id = rec.id; busy(go, true);
    request({ action: 'cancel' }, { body: JSON.stringify({ receipt: id, why: why }), json: true }).then(function (res) {
      busy(go, false);
      if (!res || !res.success) throw new Error((res && res.message) || 'The server did not confirm the cancellation');
      RUI.modal.close($('cancelModal'));
      toast('Receipt #' + id + ' cancelled', why, { type: 'success' });
      openReceipt(id); loadDay();
    }).catch(function (e) { busy(go, false); toast('Receipt not cancelled', e.message, { type: 'danger' }); });
  });

  /* ---------- start ---------- */
  markDay(); loadDay();
  var want = /[?&]receipt=(\d+)/.exec(location.search); if (want) openReceipt(want[1]); else $('receiptNo').focus();
})();
</script>
</body>
</html>
