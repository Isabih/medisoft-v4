<?php
/* =============================================================================
   journal/receipt_history.php — Historic: every receipt of one patient
   -----------------------------------------------------------------------------
   Search a patient (name, code, NID, UPID, card number, phone), see all their receipts with the
   items paid, optionally limited to a date range, and print the list on ONE page
   (the print sheet is scaled down to fit when there are many receipts).
     ../app/api/cashier/analysis/receipt_history_api.php
       ?action=patients&q=            patient search
       ?action=history&client_id=&from=&to=
   Read-only: nothing here changes a receipt. Single receipts are still printed
   from Invoice finder / Souches (receipt_copy.php).
   Opened from journalx.php (Invoices & cash > Historic); ?client_id= opens a patient directly.
   ============================================================================= */
session_start();

if (empty($_SESSION['valid_user'])) {
    header("Location: ../login.php");
    exit;
}
$v = '20261027a';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Historic · Medisoft</title>
<link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon">
<link rel="stylesheet" href="../assets/ui/css/variables.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/base.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/components.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/reports.css?v=<?= $v ?>">
<style>
  .searchbar { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; padding: 10px 12px; border-bottom: 1px solid var(--border); }
  .searchbar .find { flex: 1 1 280px; }
  .searchbar .find input { width: 100%; font-size: 13px; }
  .searchbar .dates { display: flex; align-items: center; gap: 6px; font-size: 12px; color: var(--muted); }
  .searchbar input[type=date] { border: 1px solid var(--border); border-radius: var(--r-sm); padding: 4px 6px; font-size: 12px; background: var(--surface); }

  .pick { border-bottom: 1px solid var(--border); max-height: 280px; overflow: auto; }
  .pick button { display: flex; width: 100%; gap: 12px; align-items: baseline; text-align: left; border: 0; border-bottom: 1px solid var(--border); background: var(--surface); padding: 8px 12px; cursor: pointer; font-size: 12.5px; }
  .pick button:last-child { border-bottom: 0; }
  .pick button:hover, .pick button:focus-visible { background: var(--primary-light); outline: none; }
  .pick .nm { font-weight: 600; flex: 1; }
  .pick .meta { color: var(--muted); font-size: 11.5px; }

  .pt-card { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 6px 14px; padding: 10px 12px; border-bottom: 1px solid var(--border); background: var(--surface-alt); }
  .pt-card .k { font-size: 10.5px; color: var(--muted); text-transform: uppercase; letter-spacing: .4px; font-weight: 600; }
  .pt-card .v { font-weight: 600; font-size: 13px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .pt-card .v.big { font-size: 15px; color: var(--primary); }
  @media (max-width: 800px) { .pt-card { grid-template-columns: 1fr 1fr; } }

  .badge.cash { background: var(--info-bg); color: var(--info); }
  .badge.irembo { background: var(--success-bg); color: var(--success); }
  .badge.dette { background: var(--warning-bg); color: var(--warning); }
  .badge.cleared { background: var(--gray-bg); color: var(--muted); }
  td .inv { display: block; font-family: var(--mono); font-size: 10.5px; color: var(--muted); margin-top: 2px; }
  .fit-note { font-size: 11.5px; color: var(--muted); padding: 6px 12px; }
  table.inc td.items { min-width: 220px; }
  .it-list { font-size: 11.5px; color: var(--muted); line-height: 1.5; }
  .it-list .amt { float: right; margin-left: 12px; font-variant-numeric: tabular-nums; }
  .it-list div { overflow: hidden; }
  .actions { display: flex; gap: 6px; padding: 8px 12px; border-bottom: 1px solid var(--border); align-items: center; }
  .actions .spacer { flex: 1; }

  /* ---- print sheet: built from the data, hidden on screen ---- */
  #sheet { display: none; }
  #sheet { width: 190mm; color: #000; font-size: 11px; }
  #sheet .rh-off { text-align: center; line-height: 1.25; margin-bottom: 6px; font-size: 11px; }
  #sheet .rh-off b { display: block; }
  #sheet .rh-off img { max-height: 54px; display: block; margin: 0 auto 2px; }
  #sheet h1 { font-size: 14px; text-align: center; margin: 6px 0; }
  #sheet .pt { display: grid; grid-template-columns: repeat(4, 1fr); gap: 2px 10px; border: 1px solid #555; padding: 5px 8px; margin-bottom: 6px; }
  #sheet .pt span { font-size: 9px; text-transform: uppercase; color: #444; display: block; }
  #sheet .pt b { font-size: 11px; }
  #sheet table { width: 100%; border-collapse: collapse; }
  #sheet th { border-bottom: 1px solid #000; border-top: 1px solid #000; text-align: left; padding: 3px 5px; font-size: 10px; }
  #sheet td { border-bottom: 1px solid #bbb; padding: 3px 5px; vertical-align: top; font-size: 10px; }
  #sheet td.num, #sheet th.num { text-align: right; white-space: nowrap; }
  #sheet tfoot td { border-top: 1px solid #000; border-bottom: 0; font-weight: 700; }
  #sheet .foot { margin-top: 6px; font-size: 9px; color: #444; display: flex; justify-content: space-between; }
  @media print {
    @page { size: A4 portrait; margin: 10mm; }
    body > *:not(#sheet) { display: none !important; }
    html, body { background: #fff; padding: 0; margin: 0; }
    #sheet { display: block; zoom: var(--fit, 1); }
  }
</style>
</head>
<body>

<div class="standalone-only"><h1>Historic</h1></div>
<div id="alerts"></div>

<section class="box">
  <div class="box-head"><h3>Patient receipts</h3><span class="sub">all receipts of one patient</span></div>
  <form class="searchbar no-print" id="searchForm" autocomplete="off">
    <label class="find"><span class="h-icon" data-icon="search"></span><input id="q" type="search" placeholder="Patient name, code, NID, UPID or phone…" aria-label="Search a patient"></label>
    <div class="dates">
      <label for="from">From</label><input type="date" id="from">
      <label for="to">to</label><input type="date" id="to">
      <button class="btn small" type="button" id="clearDates">All dates</button>
    </div>
  </form>
  <div class="pick no-print" id="pick" hidden></div>

  <div id="result" hidden>
    <div class="pt-card" id="ptCard"></div>
    <div class="actions no-print">
      <span class="muted small" id="summary"></span>
      <span class="spacer"></span>
      <button class="btn btn-primary small" type="button" id="btnPrint"><span class="h-icon" data-icon="print"></span> Print (one page)</button>
    </div>
    <div class="fit-note no-print" id="fitNote" hidden></div>
    <div class="tbl-wrap">
      <table class="inc" id="tbl">
        <thead><tr><th class="nosort">#</th><th class="nosort">Receipt</th><th class="nosort">Date</th><th class="nosort">Items</th><th class="nosort">Cashier</th><th class="nosort">Payment</th><th class="num nosort">Total (RWF)</th></tr></thead>
        <tbody id="tbody"></tbody>
        <tfoot id="tfoot"></tfoot>
      </table>
    </div>
  </div>
  <div id="empty" class="state" style="flex-direction:column"><span class="h-icon" data-icon="search"></span><div>Search for a patient to see all their receipts</div></div>
</section>

<!-- Print sheet (one A4 page) -->
<div id="sheet" aria-hidden="true"></div>

<script src="../assets/ui/js/icons.js?v=<?= $v ?>"></script>
<script>
(function () {
  'use strict';
  var API = '../app/api/cashier/analysis/receipt_history_api.php';
  var $ = function (id) { return document.getElementById(id); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var ic = function (n) { return Icons.svg(n); };
  if (window.self !== window.top) document.body.classList.add('framed');

  var nf = new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 });
  var MON = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  function human(s) { if (!s) return ''; var p = String(s).slice(0, 10).split('-'); return +p[2] + ' ' + MON[+p[1] - 1] + ' ' + p[0]; }
  function qty(n) { return nf.format(n); }
  /* Payment: CASH / IREMBO (from the receipt, as in Souches), plus the debt state when one was registered */
  function payText(r) {
    var t = r.method === 'IREMBO' ? 'Irembo' : 'Cash';
    if (r.debt) t += r.debt.reste > 0 ? ' · Debt, ' + nf.format(r.debt.reste) + ' left' : ' · Debt cleared';
    return t;
  }
  function payBadge(r) {
    var h = '<span class="badge ' + (r.method === 'IREMBO' ? 'irembo' : 'cash') + '">' + (r.method === 'IREMBO' ? 'Irembo' : 'Cash') + '</span>';
    if (r.debt) h += ' <span class="badge ' + (r.debt.reste > 0 ? 'dette' : 'cleared') + '">' + (r.debt.reste > 0 ? 'Debt · ' + nf.format(r.debt.reste) + ' left' : 'Debt cleared') + '</span>';
    if (r.invoice) h += '<div class="inv">' + esc(r.invoice) + '</div>';
    return h;
  }

  var data = null, sseq = 0, hseq = 0, timer = null;

  function request(params) {
    var q = '?' + Object.keys(params).map(function (k) { return k + '=' + encodeURIComponent(params[k]); }).join('&');
    return fetch(API + q, { credentials: 'same-origin' }).then(function (r) {
      return r.text().then(function (txt) {
        var j; try { j = JSON.parse(txt); } catch (e) { throw new Error(r.ok ? 'Unexpected response from the server' : 'Server error ' + r.status); }
        if (!j.ok) throw new Error(j.message || 'Request failed');
        return j;
      });
    });
  }
  function setAlert(msg) { $('alerts').innerHTML = msg ? '<div class="alert-box danger">' + ic('alert') + '<div>' + esc(msg) + '</div></div>' : ''; }

  /* ---------- patient search ---------- */
  $('q').addEventListener('input', function () {
    clearTimeout(timer);
    var q = this.value.trim();
    if (q.length < 2) { $('pick').hidden = true; return; }
    timer = setTimeout(function () { search(q); }, 300);
  });
  $('searchForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var first = $('pick').querySelector('button');
    if (first) first.click(); else if ($('q').value.trim().length >= 2) search($('q').value.trim());
  });
  function search(q) {
    var my = ++sseq;
    request({ action: 'patients', q: q }).then(function (res) {
      if (my !== sseq) return;
      setAlert('');
      var box = $('pick'); box.hidden = false;
      if (!res.data.length) { box.innerHTML = '<div class="state">' + ic('search') + 'No patient matches “' + esc(q) + '”</div>'; return; }
      box.innerHTML = res.data.map(function (p) {
        return '<button type="button" data-id="' + esc(p.patient_id) + '"><span class="nm">' + esc(p.beneficiary || '—') + '</span>' +
          '<span class="meta">ID ' + esc(p.patient_id) + (p.sex ? ' · ' + esc(p.sex) : '') + (p.age != null ? ' · ' + esc(p.age) + ' y' : '') +
          (p.insurance ? ' · ' + esc(p.insurance) : '') + (p.upid ? ' · ' + esc(p.upid) : '') + '</span></button>';
      }).join('');
    }).catch(function (e) { if (my === sseq) { setAlert('Could not search patients. ' + e.message); } });
  }
  $('pick').addEventListener('click', function (e) {
    var b = e.target.closest('button[data-id]'); if (!b) return;
    $('pick').hidden = true;
    load(b.dataset.id);
  });
  ['from', 'to'].forEach(function (id) { $(id).addEventListener('change', function () { if (data) load(data.patient.patient_id); }); });
  $('clearDates').addEventListener('click', function () { $('from').value = ''; $('to').value = ''; if (data) load(data.patient.patient_id); });

  /* ---------- history ---------- */
  function load(id) {
    var my = ++hseq, p = { action: 'history', client_id: id };
    if ($('from').value) p.from = $('from').value;
    if ($('to').value) p.to = $('to').value;
    $('empty').hidden = true; $('result').hidden = false;
    $('tbody').innerHTML = '<tr><td colspan="7"><div class="skel"></div><div class="skel"></div><div class="skel"></div></td></tr>';
    $('tfoot').innerHTML = ''; $('summary').textContent = '';
    request(p).then(function (res) {
      if (my !== hseq) return;
      setAlert(''); data = res; render(); try { history.replaceState(null, '', '?client_id=' + encodeURIComponent(id)); } catch (e) {}
    }).catch(function (e) {
      if (my !== hseq) return;
      $('result').hidden = true; $('empty').hidden = false; setAlert('Could not load the receipts. ' + e.message);
    });
  }

  function period() {
    if (data.from && data.to) return human(data.from) + ' – ' + human(data.to);
    if (data.from) return 'from ' + human(data.from);
    if (data.to) return 'until ' + human(data.to);
    return 'all dates';
  }
  function render() {
    var p = data.patient;
    $('ptCard').innerHTML =
      '<div><div class="k">Patient</div><div class="v big">' + esc(p.beneficiary || '—') + '</div></div>' +
      '<div><div class="k">ID / UPID</div><div class="v">' + esc(p.patient_id) + (p.upid ? ' · ' + esc(p.upid) : '') + '</div></div>' +
      '<div><div class="k">Insurance</div><div class="v">' + esc(p.insurance || '—') + '</div></div>' +
      '<div><div class="k">NID / Tel</div><div class="v">' + esc([p.nida, p.tel].filter(Boolean).join(' · ') || '—') + '</div></div>';
    $('summary').textContent = data.count + ' receipt' + (data.count === 1 ? '' : 's') + ' · ' + period() + ' · ' + nf.format(data.total) + ' RWF';

    if (!data.count) {
      $('tbody').innerHTML = '<tr><td colspan="7"><div class="state">' + ic('inbox') + 'No receipts for this patient (' + esc(period()) + ')</div></td></tr>';
      $('tfoot').innerHTML = ''; $('btnPrint').disabled = true;
    } else {
      $('btnPrint').disabled = false;
      $('tbody').innerHTML = data.receipts.map(function (r, i) {
        return '<tr><td class="idx">' + (i + 1) + '</td><td class="mono">' + esc(r.receipt) + '</td><td>' + esc(human(r.date)) + '</td>' +
          '<td class="items"><div class="it-list">' + r.items.map(function (it) {
            return '<div><span class="amt">' + nf.format(it.line) + '</span>' + esc(it.name) + ' (' + qty(it.qty) + ' × ' + nf.format(it.unit) + ')</div>';
          }).join('') + '</div></td><td class="small">' + esc(r.cashier) + '</td><td>' + payBadge(r) + '</td><td class="num amt">' + nf.format(r.total) + '</td></tr>';
      }).join('');
      $('tfoot').innerHTML = '<tr><td></td><td colspan="5">Total · ' + data.count + ' receipt' + (data.count === 1 ? '' : 's') + '</td><td class="num">' + nf.format(data.total) + '</td></tr>';
    }
    buildSheet(); fit();
  }

  /* ---------- print sheet ---------- */
  function buildSheet() {
    var p = data.patient, a = data.address || {};
    var district = a.district ? String(a.district).trim().toUpperCase() + ' DISTRICT' : '', hc = String(a.hc || '').trim().toUpperCase();
    var now = new Date();
    $('sheet').innerHTML =
      '<div class="rh-off"><b>REPUBLIC OF RWANDA</b><img src="../img/header.JPG" alt=""><b>MINISTRY OF HEALTH</b><b>' + esc(district) + '</b><b>' + esc(hc) + '</b></div>' +
      '<h1>RECEIPT HISTORY — ' + esc(p.beneficiary || '') + '</h1>' +
      '<div class="pt"><div><span>Patient</span><b>' + esc(p.beneficiary || '—') + '</b></div><div><span>ID / UPID</span><b>' + esc(p.patient_id) + (p.upid ? ' · ' + esc(p.upid) : '') + '</b></div>' +
      '<div><span>Insurance</span><b>' + esc(p.insurance || '—') + '</b></div><div><span>Period</span><b>' + esc(period()) + '</b></div></div>' +
      '<table><thead><tr><th>Receipt</th><th>Date</th><th>Items</th><th>Payment</th><th class="num">Total (RWF)</th></tr></thead><tbody>' +
      data.receipts.map(function (r) {
        return '<tr><td>' + esc(r.receipt) + '</td><td>' + esc(human(r.date)) + '</td><td>' + r.items.map(function (it) {
          return esc(it.name) + ' (' + qty(it.qty) + '×' + nf.format(it.unit) + ')=' + nf.format(it.line);
        }).join('; ') + '</td><td>' + esc(payText(r)) + '</td><td class="num">' + nf.format(r.total) + '</td></tr>';
      }).join('') +
      '</tbody><tfoot><tr><td colspan="4">TOTAL · ' + data.count + ' receipt' + (data.count === 1 ? '' : 's') + '</td><td class="num">' + nf.format(data.total) + '</td></tr></tfoot></table>' +
      '<div class="foot"><span>Printed ' + esc(now.getDate() + ' ' + MON[now.getMonth()] + ' ' + now.getFullYear()) + '</span><span>Medisoft</span></div>';
    var im = $('sheet').querySelector('img');   // the header image changes the sheet height once it loads
    if (im && !im.complete) { im.addEventListener('load', fit); im.addEventListener('error', fit); }
  }
  /* Measure the sheet at its printed width, then scale it so it fits one A4 page (190 × 277 mm). */
  function fit() {
    var s = $('sheet'), mm = 96 / 25.4, maxH = 266 * mm;
    s.style.cssText = 'display:block;position:absolute;visibility:hidden;left:0;top:0;width:190mm;font-size:11px';
    var h = s.scrollHeight; s.style.cssText = '';
    var f = h > maxH ? Math.max(0.3, maxH / h) : 1;
    document.documentElement.style.setProperty('--fit', f.toFixed(3));
    var note = $('fitNote');
    if (f < 1) { note.hidden = false; note.textContent = 'Many receipts: the printout is reduced to ' + Math.round(f * 100) + '% so it fits one page. Narrow the dates to print larger.'; }
    else note.hidden = true;
  }
  $('btnPrint').addEventListener('click', function () { if (data && data.count) { buildSheet(); fit(); window.print(); } });
  window.addEventListener('beforeprint', function () { if (data) { buildSheet(); fit(); } });

  var pre = new URLSearchParams(location.search).get('client_id');
  if (pre && /^\d+$/.test(pre)) load(pre);
})();
</script>
</body>
</html>
